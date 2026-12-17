<?php

declare(strict_types=1);

namespace App\Modules\CareerTracking\Presentation\Controller;

use App\Modules\Billing\Application\Service\SubscriptionQuotaService;
use App\Modules\CareerTracking\Domain\Entity\Application;
use App\Modules\CareerTracking\Domain\Entity\Company;
use App\Modules\CareerTracking\Domain\Enum\ApplicationStatus;
use App\Modules\CareerTracking\Infrastructure\Repository\ApplicationRepository;
use App\Modules\CareerTracking\Presentation\Security\ApplicationVoter;
use App\Modules\Identity\Domain\Entity\User;
use App\Modules\Resume\Infrastructure\Repository\ResumeRepository;
use App\Modules\Resume\Presentation\Security\ResumeVoter;
use App\Modules\Shared\Domain\Exception\DomainException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Uid\Uuid;

#[Route('/api/v1/applications')]
final class ApplicationController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ApplicationRepository $applicationRepository,
        private readonly ResumeRepository $resumeRepository,
        private readonly SubscriptionQuotaService $subscriptionQuotaService,
    ) {
    }

    #[Route('', name: 'api_v1_applications_list', methods: ['GET'])]
    public function list(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        $this->subscriptionQuotaService->assertFeatureAccess($user, 'application_tracking');

        $statusFilter = $request->query->get('status');
        $apps = $this->applicationRepository->findAllByUser($user, is_string($statusFilter) ? $statusFilter : null);

        return new JsonResponse([
            'items' => array_map(fn (Application $a): array => $this->serialize($a), $apps),
        ]);
    }

    #[Route('', name: 'api_v1_applications_create', methods: ['POST'])]
    public function create(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        $this->subscriptionQuotaService->assertFeatureAccess($user, 'application_tracking');

        $data = json_decode($request->getContent(), true);
        $companyName = is_array($data) && is_string($data['companyName'] ?? null) ? trim($data['companyName']) : '';
        $jobTitle = is_array($data) && is_string($data['jobTitle'] ?? null) ? trim($data['jobTitle']) : '';

        if ($companyName === '' || $jobTitle === '') {
            throw new DomainException('Le nom de l\'entreprise et le titre du poste sont requis.', 'INVALID_APPLICATION', 400);
        }

        $companyRepo = $this->entityManager->getRepository(Company::class);
        $company = $companyRepo->findOneBy(['user' => $user, 'name' => $companyName]);
        if (!$company instanceof Company) {
            $company = new Company(
                $user,
                $companyName,
                is_string($data['companyWebsite'] ?? null) ? $data['companyWebsite'] : null,
                is_string($data['industry'] ?? null) ? $data['industry'] : null
            );
            $this->entityManager->persist($company);
        }

        $resume = null;
        if (is_string($data['resumeId'] ?? null) && Uuid::isValid($data['resumeId'])) {
            $resume = $this->resumeRepository->find(Uuid::fromString($data['resumeId']));
            if ($resume !== null) {
                $this->denyAccessUnlessGranted(ResumeVoter::VIEW, $resume);
            }
        }

        $status = ApplicationStatus::tryFrom((string) ($data['status'] ?? 'APPLIED')) ?? ApplicationStatus::APPLIED;
        $appliedAt = is_string($data['appliedAt'] ?? null) && $data['appliedAt'] !== '' ? new \DateTimeImmutable($data['appliedAt']) : null;
        $interviewAt = is_string($data['interviewAt'] ?? null) && $data['interviewAt'] !== '' ? new \DateTimeImmutable($data['interviewAt']) : null;
        $notes = is_string($data['notes'] ?? null) ? $data['notes'] : '';

        $application = new Application($user, $company, $jobTitle, $resume, null, $status, $appliedAt, $interviewAt, $notes);
        $this->entityManager->persist($application);
        $this->entityManager->flush();

        return new JsonResponse($this->serialize($application), Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'api_v1_applications_update', methods: ['PATCH'])]
    public function update(#[CurrentUser] User $user, string $id, Request $request): JsonResponse
    {
        $this->subscriptionQuotaService->assertFeatureAccess($user, 'application_tracking');

        if (!Uuid::isValid($id)) {
            throw new DomainException('Identifiant invalide.', 'INVALID_UUID', 400);
        }

        $application = $this->applicationRepository->find(Uuid::fromString($id));
        if ($application === null) {
            throw new DomainException('Candidature introuvable.', 'APPLICATION_NOT_FOUND', 404);
        }

        $this->denyAccessUnlessGranted(ApplicationVoter::MANAGE, $application);

        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            throw new DomainException('Corps JSON invalide.', 'INVALID_JSON', 400);
        }

        $status = is_string($data['status'] ?? null)
            ? (ApplicationStatus::tryFrom($data['status']) ?? $application->getStatus())
            : $application->getStatus();

        $application->updateDetails(
            is_string($data['jobTitle'] ?? null) && trim($data['jobTitle']) !== '' ? $data['jobTitle'] : $application->getJobTitle(),
            $status,
            is_string($data['appliedAt'] ?? null) && $data['appliedAt'] !== '' ? new \DateTimeImmutable($data['appliedAt']) : $application->getAppliedAt(),
            is_string($data['interviewAt'] ?? null) && $data['interviewAt'] !== '' ? new \DateTimeImmutable($data['interviewAt']) : $application->getInterviewAt(),
            is_string($data['notes'] ?? null) ? $data['notes'] : $application->getNotes()
        );

        $this->entityManager->flush();

        return new JsonResponse($this->serialize($application));
    }

    #[Route('/{id}', name: 'api_v1_applications_delete', methods: ['DELETE'])]
    public function delete(#[CurrentUser] User $user, string $id): JsonResponse
    {
        $this->subscriptionQuotaService->assertFeatureAccess($user, 'application_tracking');

        if (!Uuid::isValid($id)) {
            throw new DomainException('Identifiant invalide.', 'INVALID_UUID', 400);
        }

        $application = $this->applicationRepository->find(Uuid::fromString($id));
        if ($application === null) {
            throw new DomainException('Candidature introuvable.', 'APPLICATION_NOT_FOUND', 404);
        }

        $this->denyAccessUnlessGranted(ApplicationVoter::MANAGE, $application);

        $this->entityManager->remove($application);
        $this->entityManager->flush();

        return new JsonResponse(['message' => 'Candidature supprimée.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(Application $a): array
    {
        return [
            'id' => $a->getId()->toRfc4122(),
            'companyName' => $a->getCompany()->getName(),
            'companyWebsite' => $a->getCompany()->getWebsite(),
            'resumeId' => $a->getResume()?->getId()->toRfc4122(),
            'resumeTitle' => $a->getResume()?->getTitle(),
            'jobTitle' => $a->getJobTitle(),
            'status' => $a->getStatus()->value,
            'appliedAt' => $a->getAppliedAt()?->format('Y-m-d'),
            'interviewAt' => $a->getInterviewAt()?->format(\DateTimeInterface::ATOM),
            'notes' => $a->getNotes(),
            'history' => $a->getHistory(),
        ];
    }
}
