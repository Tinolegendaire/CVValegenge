<?php

declare(strict_types=1);

namespace App\Modules\AiAssistant\Presentation\Controller;

use App\Modules\AiAssistant\Application\Service\AiAssistantService;
use App\Modules\AiAssistant\Domain\Entity\AIProposal;
use App\Modules\Billing\Application\Service\SubscriptionQuotaService;
use App\Modules\Identity\Domain\Entity\User;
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

#[Route('/api/v1/ai')]
final class AiAssistantController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ResumeRepository $resumeRepository,
        private readonly AiAssistantService $aiAssistantService,
        private readonly SubscriptionQuotaService $subscriptionQuotaService,
        private readonly RateLimiterFactoryInterface $aiGenerationLimiter,
    ) {
    }

    #[Route('/proposals/generate', name: 'api_v1_ai_generate', methods: ['POST'])]
    public function generate(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        $limiter = $this->aiGenerationLimiter->create($user->getId()->toRfc4122());
        if (!$limiter->consume(1)->isAccepted()) {
            throw new DomainException('Limite de requêtes IA atteinte.', 'RATE_LIMIT_EXCEEDED', 429);
        }

        $data = json_decode($request->getContent(), true);
        $resumeId = is_array($data) && is_string($data['resumeId'] ?? null) ? $data['resumeId'] : '';
        $mode = is_array($data) && is_string($data['mode'] ?? null) ? $data['mode'] : 'GUIDED_IMPROVEMENT';
        $questionnaire = is_array($data) && is_array($data['questionnaire'] ?? null) ? $data['questionnaire'] : [];
        $jobOfferText = is_array($data) && is_string($data['jobOfferText'] ?? null) ? $data['jobOfferText'] : null;

        if (!Uuid::isValid($resumeId)) {
            throw new DomainException('Identifiant de CV invalide.', 'INVALID_UUID', 400);
        }

        $resume = $this->resumeRepository->find(Uuid::fromString($resumeId));
        if ($resume === null) {
            throw new DomainException('CV introuvable.', 'RESUME_NOT_FOUND', 404);
        }

        $this->denyAccessUnlessGranted(ResumeVoter::EDIT, $resume);
        $this->subscriptionQuotaService->consumeQuota($user, 'AI_REQUESTS', true);

        try {
            $proposals = $this->aiAssistantService->generateProposals($user, $resume, $mode, $questionnaire, $jobOfferText);
        } catch (\Throwable $e) {
            $this->subscriptionQuotaService->releaseQuota($user, 'AI_REQUESTS', true);
            throw $e;
        }

        return new JsonResponse([
            'items' => array_map(fn (AIProposal $p): array => $this->serializeProposal($p), $proposals),
        ], Response::HTTP_CREATED);
    }

    #[Route('/resumes/{resumeId}/proposals', name: 'api_v1_ai_list_proposals', methods: ['GET'])]
    public function listByResume(string $resumeId): JsonResponse
    {
        if (!Uuid::isValid($resumeId)) {
            throw new DomainException('Identifiant de CV invalide.', 'INVALID_UUID', 400);
        }

        $resume = $this->resumeRepository->find(Uuid::fromString($resumeId));
        if ($resume === null) {
            throw new DomainException('CV introuvable.', 'RESUME_NOT_FOUND', 404);
        }

        $this->denyAccessUnlessGranted(ResumeVoter::VIEW, $resume);

        $proposals = $this->entityManager->getRepository(AIProposal::class)->findBy(
            ['resume' => $resume],
            ['id' => 'DESC'],
            30
        );

        return new JsonResponse([
            'items' => array_map(fn (AIProposal $p): array => $this->serializeProposal($p), $proposals),
        ]);
    }

    #[Route('/proposals/{proposalId}/resolve', name: 'api_v1_ai_resolve_proposal', methods: ['PATCH'])]
    public function resolve(string $proposalId, Request $request): JsonResponse
    {
        if (!Uuid::isValid($proposalId)) {
            throw new DomainException('Identifiant de proposition invalide.', 'INVALID_UUID', 400);
        }

        $proposal = $this->entityManager->find(AIProposal::class, Uuid::fromString($proposalId));
        if ($proposal === null) {
            throw new DomainException('Proposition introuvable.', 'PROPOSAL_NOT_FOUND', 404);
        }

        $this->denyAccessUnlessGranted(ResumeVoter::EDIT, $proposal->getResume());

        $data = json_decode($request->getContent(), true);
        $action = is_array($data) && is_string($data['action'] ?? null) ? $data['action'] : '';
        $modifiedText = is_array($data) && is_string($data['modifiedText'] ?? null) ? $data['modifiedText'] : null;

        $resolved = $this->aiAssistantService->resolveProposal($proposal, $action, $modifiedText);

        return new JsonResponse($this->serializeProposal($resolved));
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeProposal(AIProposal $p): array
    {
        return [
            'id' => $p->getId()->toRfc4122(),
            'resumeId' => $p->getResume()->getId()->toRfc4122(),
            'targetSection' => $p->getTargetSection(),
            'targetEntityId' => $p->getTargetEntityId()?->toRfc4122(),
            'originalContent' => $p->getOriginalContent(),
            'proposedContent' => $p->getProposedContent(),
            'rationale' => $p->getRationale(),
            'userModifiedContent' => $p->getUserModifiedContent(),
            'status' => $p->getStatus()->value,
        ];
    }
}
