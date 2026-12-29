<?php

declare(strict_types=1);

namespace App\Modules\JobAnalysis\Presentation\Controller;

use App\Modules\Billing\Application\Service\SubscriptionQuotaService;
use App\Modules\Identity\Domain\Entity\User;
use App\Modules\JobAnalysis\Application\Service\JobAnalysisService;
use App\Modules\JobAnalysis\Domain\Entity\JobAnalysis;
use App\Modules\Resume\Infrastructure\Repository\ResumeRepository;
use App\Modules\Resume\Presentation\Security\ResumeVoter;
use App\Modules\Shared\Domain\Exception\DomainException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Uid\Uuid;

#[Route('/api/v1/analyses')]
final class JobAnalysisController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ResumeRepository $resumeRepository,
        private readonly JobAnalysisService $analysisService,
        private readonly SubscriptionQuotaService $subscriptionQuotaService,
        private readonly RateLimiterFactoryInterface $aiAnalysisLimiter,
    ) {
    }

    #[Route('', name: 'api_v1_analyses_list', methods: ['GET'])]
    public function list(#[CurrentUser] User $user): JsonResponse
    {
        $analyses = $this->entityManager->getRepository(JobAnalysis::class)->findBy(
            ['user' => $user],
            ['createdAt' => 'DESC'],
            30
        );

        return new JsonResponse([
            'items' => array_map(fn (JobAnalysis $a): array => $this->serialize($a), $analyses),
        ]);
    }

    #[Route('', name: 'api_v1_analyses_create', methods: ['POST'])]
    public function create(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        $limiter = $this->aiAnalysisLimiter->create($user->getId()->toRfc4122());
        if (!$limiter->consume(1)->isAccepted()) {
            throw new DomainException('Trop d\'analyses en un temps court.', 'RATE_LIMIT_EXCEEDED', 429);
        }

        $data = json_decode($request->getContent(), true);
        $resumeId = is_array($data) && is_string($data['resumeId'] ?? null) ? $data['resumeId'] : '';
        $offerText = is_array($data) && is_string($data['jobOfferText'] ?? null) ? trim($data['jobOfferText']) : '';
        $title = is_array($data) && is_string($data['jobTitle'] ?? null) ? $data['jobTitle'] : null;
        $company = is_array($data) && is_string($data['companyName'] ?? null) ? $data['companyName'] : '';

        if (!Uuid::isValid($resumeId) || mb_strlen($offerText) < 40) {
            throw new DomainException('Fournissez un CV valide et un texte d\'offre d\'au moins 40 caractères.', 'INVALID_ANALYSIS_INPUT', 400);
        }

        $resume = $this->resumeRepository->find(Uuid::fromString($resumeId));
        if ($resume === null) {
            throw new DomainException('CV introuvable.', 'RESUME_NOT_FOUND', 404);
        }

        $this->denyAccessUnlessGranted(ResumeVoter::VIEW, $resume);
        $this->subscriptionQuotaService->consumeQuota($user, 'ANALYSES', true);

        try {
            $analysis = $this->analysisService->analyze($user, $resume, $offerText, $title, $company);
        } catch (\Throwable $e) {
            $this->subscriptionQuotaService->releaseQuota($user, 'ANALYSES', true);
            throw $e;
        }

        return new JsonResponse($this->serialize($analysis), Response::HTTP_CREATED);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(JobAnalysis $a): array
    {
        return [
            'id' => $a->getId()->toRfc4122(),
            'resumeId' => $a->getResume()->getId()->toRfc4122(),
            'resumeTitle' => $a->getResume()->getTitle(),
            'extractedJobTitle' => $a->getExtractedJobTitle(),
            'companyName' => $a->getJobOffer()->getCompanyName(),
            'coverageScore' => $a->getCoverageScore(),
            'requiredSkills' => $a->getRequiredSkills(),
            'preferredSkills' => $a->getPreferredSkills(),
            'matchedKeywords' => $a->getMatchedKeywords(),
            'missingKeywords' => $a->getMissingKeywords(),
            'partialKeywords' => $a->getPartialKeywords(),
            'recommendations' => $a->getRecommendations(),
            'scoreExplanation' => $a->getScoreExplanation(),
            'createdAt' => $a->getCreatedAt()->format(\DateTimeInterface::ATOM),
        ];
    }
}
