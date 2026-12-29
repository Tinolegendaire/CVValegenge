<?php

declare(strict_types=1);

namespace App\Modules\DocumentExport\Presentation\Controller;

use App\Modules\Billing\Application\Service\SubscriptionQuotaService;
use App\Modules\DocumentExport\Application\Service\ResumeToRenderModelMapper;
use App\Modules\DocumentExport\Infrastructure\Exporter\MpdfExporter;
use App\Modules\DocumentExport\Infrastructure\Exporter\PhpWordExporter;
use App\Modules\DocumentExport\Infrastructure\Verifier\AtsPostExportVerifier;
use App\Modules\Identity\Domain\Entity\User;
use App\Modules\Resume\Infrastructure\Repository\ResumeRepository;
use App\Modules\Resume\Presentation\Security\ResumeVoter;
use App\Modules\Shared\Domain\Exception\DomainException;
use App\Modules\Shared\Domain\Service\AuditLoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Uid\Uuid;

#[Route('/api/v1/exports')]
final class ExportController extends AbstractController
{
    public function __construct(
        private readonly ResumeRepository $resumeRepository,
        private readonly ResumeToRenderModelMapper $mapper,
        private readonly PhpWordExporter $phpWordExporter,
        private readonly MpdfExporter $mpdfExporter,
        private readonly AtsPostExportVerifier $verifier,
        private readonly SubscriptionQuotaService $subscriptionQuotaService,
        private readonly RateLimiterFactoryInterface $documentExportLimiter,
        private readonly AuditLoggerInterface $auditLogger,
    ) {
    }

    #[Route('', name: 'api_v1_exports_generate', methods: ['POST'])]
    public function generate(#[CurrentUser] User $user, Request $request): Response
    {
        $limiter = $this->documentExportLimiter->create($user->getId()->toRfc4122());
        if (!$limiter->consume(1)->isAccepted()) {
            throw new DomainException('Limite de fréquence d\'export atteinte.', 'RATE_LIMIT_EXCEEDED', 429);
        }

        $data = json_decode($request->getContent(), true);
        $resumeId = is_array($data) && is_string($data['resumeId'] ?? null) ? $data['resumeId'] : '';
        $format = is_array($data) && is_string($data['format'] ?? null) ? strtolower($data['format']) : '';

        if (!Uuid::isValid($resumeId) || !in_array($format, ['pdf', 'docx'], true)) {
            throw new DomainException('Paramètres d\'export invalides.', 'INVALID_EXPORT_PARAMS', 400);
        }

        $resume = $this->resumeRepository->find(Uuid::fromString($resumeId));
        if ($resume === null) {
            throw new DomainException('CV introuvable.', 'RESUME_NOT_FOUND', 404);
        }

        $this->denyAccessUnlessGranted(ResumeVoter::EXPORT, $resume);
        $this->subscriptionQuotaService->consumeQuota($user, 'EXPORTS', true);

        $model = $this->mapper->map($resume);

        try {
            if ($format === 'docx') {
                $binary = $this->phpWordExporter->generateDocxBinary($model);
                $verification = $this->verifier->verifyDocx($binary, $model);
                $mime = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
            } else {
                $binary = $this->mpdfExporter->generatePdfBinary($model);
                $verification = $this->verifier->verifyPdf($binary, $model);
                $mime = 'application/pdf';
            }
        } catch (\Throwable $e) {
            $this->subscriptionQuotaService->releaseQuota($user, 'EXPORTS', true);
            throw $e;
        }

        if (!$verification['ok']) {
            $this->subscriptionQuotaService->releaseQuota($user, 'EXPORTS', true);
            $this->auditLogger->log(
                action: 'EXPORT_VERIFICATION_FAILED',
                resourceType: 'Resume',
                resourceId: $resume->getId()->toRfc4122(),
                actorUserId: $user->getId(),
                metadata: ['format' => $format, 'issues_count' => count($verification['issues'])],
                severity: 'WARNING'
            );

            throw new DomainException(
                'Contrôle post-export ATS échoué : ' . implode(' ', $verification['issues']),
                'EXPORT_ATS_CHECK_FAILED',
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $safeSlug = preg_replace('/[^a-zA-Z0-9_-]+/', '-', iconv('UTF-8', 'ASCII//TRANSLIT', $resume->getTitle()) ?: 'cv') ?? 'cv';
        $safeSlug = trim($safeSlug, '-') ?: 'cv-ats';
        $filename = sprintf('%s-ats.%s', mb_substr($safeSlug, 0, 60), $format);

        return new Response($binary, Response::HTTP_OK, [
            'Content-Type' => $mime,
            'Content-Disposition' => sprintf('attachment; filename="%s"', $filename),
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Premium ATS reading simulator: generates real PDF text extraction and reports structure audit + explicit limitations.
     */
    #[Route('/ats-simulator/{resumeId}', name: 'api_v1_exports_ats_simulator', methods: ['GET'])]
    public function simulateAtsReading(#[CurrentUser] User $user, string $resumeId): JsonResponse
    {
        $this->subscriptionQuotaService->assertFeatureAccess($user, 'ats_simulator');

        if (!Uuid::isValid($resumeId)) {
            throw new DomainException('Identifiant CV invalide.', 'INVALID_UUID', 400);
        }

        $resume = $this->resumeRepository->find(Uuid::fromString($resumeId));
        if ($resume === null) {
            throw new DomainException('CV introuvable.', 'RESUME_NOT_FOUND', 404);
        }

        $this->denyAccessUnlessGranted(ResumeVoter::VIEW, $resume);

        $model = $this->mapper->map($resume);
        $pdfBinary = $this->mpdfExporter->generatePdfBinary($model);
        $pdfAudit = $this->verifier->verifyPdf($pdfBinary, $model);

        $structuralWarnings = $pdfAudit['issues'];
        if ($resume->getPersonalInformation()?->getPhotoFile() !== null) {
            $structuralWarnings[] = 'Votre CV contient une photo : elle est affichée dans l\'aperçu visuel mais automatiquement exclue des exports DOCX/PDF ATS.';
        }
        if ($resume->getExperiences()->isEmpty()) {
            $structuralWarnings[] = 'Aucune expérience professionnelle renseignée.';
        }

        return new JsonResponse([
            'resumeId' => $resume->getId()->toRfc4122(),
            'extractedPlainText' => $pdfAudit['extractedText'],
            'technicalChecksPassed' => $pdfAudit['ok'],
            'structuralIssues' => $structuralWarnings,
            'disclaimer' => 'Ce simulateur vérifie l\'extractibilité technique du texte et l\'ordre de lecture à partir du moteur PDF interne. Chaque logiciel ATS du marché (Workday, Taleo, Greenhouse, Lever) utilise ses propres règles propriétaires : aucune compatibilité universelle ne peut être garantie.',
        ]);
    }
}
