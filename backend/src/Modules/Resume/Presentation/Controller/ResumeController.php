<?php

declare(strict_types=1);

namespace App\Modules\Resume\Presentation\Controller;

use App\Modules\Billing\Application\Service\SubscriptionQuotaService;
use App\Modules\Identity\Domain\Entity\User;
use App\Modules\Resume\Application\Service\ResumeSerializer;
use App\Modules\Resume\Application\Service\ResumeTranslationService;
use App\Modules\Resume\Domain\Entity\Certification;
use App\Modules\Resume\Domain\Entity\Education;
use App\Modules\Resume\Domain\Entity\Experience;
use App\Modules\Resume\Domain\Entity\Language;
use App\Modules\Resume\Domain\Entity\PersonalInformation;
use App\Modules\Resume\Domain\Entity\Project;
use App\Modules\Resume\Domain\Entity\Resume;
use App\Modules\Resume\Domain\Entity\ResumeSection;
use App\Modules\Resume\Domain\Entity\ResumeVersion;
use App\Modules\Resume\Domain\Entity\Skill;
use App\Modules\Resume\Domain\Enum\SectionType;
use App\Modules\Resume\Infrastructure\Repository\ResumeRepository;
use App\Modules\Resume\Infrastructure\Storage\SecurePhotoUploadService;
use App\Modules\Resume\Presentation\Security\ResumeVoter;
use App\Modules\Shared\Domain\Exception\DomainException;
use App\Modules\Template\Infrastructure\Repository\ResumeTemplateRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Uid\Uuid;

#[Route('/api/v1/resumes')]
final class ResumeController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ResumeRepository $resumeRepository,
        private readonly ResumeTemplateRepository $templateRepository,
        private readonly ResumeSerializer $resumeSerializer,
        private readonly ResumeTranslationService $resumeTranslationService,
        private readonly SubscriptionQuotaService $subscriptionQuotaService,
        private readonly SecurePhotoUploadService $photoUploadService,
        private readonly RateLimiterFactoryInterface $avatarUploadLimiter,
    ) {
    }

    #[Route('', name: 'api_v1_resumes_list', methods: ['GET'])]
    public function list(#[CurrentUser] User $user): JsonResponse
    {
        $resumes = $this->resumeRepository->findAllByUser($user);

        return new JsonResponse([
            'items' => array_map(fn (Resume $r): array => [
                'id' => $r->getId()->toRfc4122(),
                'title' => $r->getTitle(),
                'targetRole' => $r->getTargetRole(),
                'locale' => $r->getLocale(),
                'templateCode' => $r->getTemplate()->getCode(),
                'templateName' => $r->getTemplate()->getName(),
                'currentVersion' => $r->getCurrentVersion(),
                'updatedAt' => $r->getUpdatedAt()->format(\DateTimeInterface::ATOM),
            ], $resumes),
        ]);
    }

    #[Route('', name: 'api_v1_resumes_create', methods: ['POST'])]
    public function create(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        $plan = $this->subscriptionQuotaService->getActivePlan($user);
        $currentCount = $this->resumeRepository->countByUser($user);
        $maxResumes = $plan->getQuotaLimit('RESUMES');

        if ($currentCount >= $maxResumes) {
            throw new DomainException(
                sprintf('Nombre maximum de CV atteint pour votre forfait (%d).', $maxResumes),
                'QUOTA_EXCEEDED',
                Response::HTTP_FORBIDDEN
            );
        }

        $data = $this->decodeJson($request);
        $title = is_string($data['title'] ?? null) && trim($data['title']) !== '' ? trim($data['title']) : 'Nouveau CV ATS';
        $locale = is_string($data['locale'] ?? null) && in_array($data['locale'], ['fr', 'en'], true) ? $data['locale'] : 'fr';
        $templateCode = is_string($data['templateCode'] ?? null) ? $data['templateCode'] : 'ats-modern-clean';

        $template = $this->templateRepository->findByCode($templateCode);
        if ($template === null || !$template->isActive()) {
            throw new DomainException('Modèle de CV introuvable.', 'TEMPLATE_NOT_FOUND', 404);
        }

        $this->subscriptionQuotaService->assertTierAccess($user, $template->getRequiredTier());

        $resume = new Resume($user, $template, $title, $locale);
        if (is_string($data['targetRole'] ?? null)) {
            $resume->setTargetRole($data['targetRole']);
        }

        $pi = new PersonalInformation($resume);
        $profile = $user->getProfile();
        $pi->update(
            trim(($profile?->getFirstName() ?? '') . ' ' . ($profile?->getLastName() ?? '')),
            $resume->getTargetRole() ?? '',
            $user->getEmail(),
            '',
            '',
            '',
            null,
            null,
            ''
        );
        $resume->setPersonalInformation($pi);

        $defaultSections = [
            SectionType::SUMMARY,
            SectionType::EXPERIENCE,
            SectionType::EDUCATION,
            SectionType::SKILL,
            SectionType::LANGUAGE,
        ];
        foreach ($defaultSections as $pos => $type) {
            $resume->addSection(new ResumeSection($resume, $type, $type->standardAtsHeading($locale), $pos));
        }

        $this->entityManager->persist($resume);
        $this->resumeSerializer->createSnapshot($resume, 'Création initiale');
        $this->entityManager->flush();

        return new JsonResponse($this->resumeSerializer->toArray($resume), Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'api_v1_resumes_get', methods: ['GET'])]
    public function show(string $id): JsonResponse
    {
        $resume = $this->findResumeOrFail($id);
        $this->denyAccessUnlessGranted(ResumeVoter::VIEW, $resume);

        return new JsonResponse($this->resumeSerializer->toArray($resume));
    }

    #[Route('/{id}', name: 'api_v1_resumes_update', methods: ['PATCH', 'PUT'])]
    public function update(#[CurrentUser] User $user, string $id, Request $request): JsonResponse
    {
        $resume = $this->findResumeOrFail($id);
        $this->denyAccessUnlessGranted(ResumeVoter::EDIT, $resume);

        $data = $this->decodeJson($request);

        if (is_string($data['title'] ?? null) && trim($data['title']) !== '') {
            $resume->rename($data['title']);
        }
        if (array_key_exists('targetRole', $data)) {
            $resume->setTargetRole(is_string($data['targetRole']) ? $data['targetRole'] : null);
        }
        if (is_string($data['locale'] ?? null)) {
            $resume->setLocale($data['locale']);
        }
        if (is_string($data['templateCode'] ?? null)) {
            $template = $this->templateRepository->findByCode($data['templateCode']);
            if ($template === null || !$template->isActive()) {
                throw new DomainException('Modèle introuvable.', 'TEMPLATE_NOT_FOUND', 404);
            }
            $this->subscriptionQuotaService->assertTierAccess($user, $template->getRequiredTier());
            $resume->setTemplate($template);
        }
        if (is_string($data['accentColor'] ?? null)) {
            $resume->setAccentColor($data['accentColor']);
        }
        if (is_string($data['fontFamily'] ?? null)) {
            $resume->setFontFamily($data['fontFamily']);
        }
        if (is_int($data['fontSizePt'] ?? null)) {
            $resume->setFontSizePt($data['fontSizePt']);
        }

        if (is_array($data['personalInformation'] ?? null)) {
            $piData = $data['personalInformation'];
            $pi = $resume->getPersonalInformation() ?? new PersonalInformation($resume);
            $pi->update(
                (string) ($piData['fullName'] ?? $pi->getFullName()),
                (string) ($piData['professionalTitle'] ?? $pi->getProfessionalTitle()),
                (string) ($piData['email'] ?? $pi->getEmail()),
                (string) ($piData['phone'] ?? $pi->getPhone()),
                (string) ($piData['city'] ?? $pi->getCity()),
                (string) ($piData['country'] ?? $pi->getCountry()),
                is_string($piData['linkedinUrl'] ?? null) ? $piData['linkedinUrl'] : null,
                is_string($piData['portfolioUrl'] ?? null) ? $piData['portfolioUrl'] : null,
                (string) ($piData['summary'] ?? $pi->getSummary()),
            );
            $resume->setPersonalInformation($pi);
        }

        $this->entityManager->flush();

        return new JsonResponse($this->resumeSerializer->toArray($resume));
    }

    #[Route('/{id}/sections', name: 'api_v1_resumes_sections_sync', methods: ['PUT'])]
    public function syncSections(string $id, Request $request): JsonResponse
    {
        $resume = $this->findResumeOrFail($id);
        $this->denyAccessUnlessGranted(ResumeVoter::EDIT, $resume);

        $data = $this->decodeJson($request);
        $items = is_array($data['sections'] ?? null) ? $data['sections'] : [];

        $resume->getSections()->clear();
        $this->entityManager->flush();

        foreach ($items as $pos => $item) {
            if (!is_array($item)) {
                continue;
            }
            $type = SectionType::tryFrom((string) ($item['type'] ?? ''));
            if ($type === null) {
                continue;
            }
            $title = is_string($item['title'] ?? null) && trim($item['title']) !== ''
                ? trim($item['title'])
                : $type->standardAtsHeading($resume->getLocale());

            $section = new ResumeSection($resume, $type, $title, (int) $pos);
            $section->setVisible((bool) ($item['isVisible'] ?? true));
            if (is_array($item['customItems'] ?? null)) {
                $section->setCustomItems(array_values(array_map('strval', $item['customItems'])));
            }
            $resume->addSection($section);
        }

        $this->entityManager->flush();

        return new JsonResponse($this->resumeSerializer->toArray($resume));
    }

    #[Route('/{id}/experiences', name: 'api_v1_resumes_experiences_sync', methods: ['PUT'])]
    public function syncExperiences(string $id, Request $request): JsonResponse
    {
        $resume = $this->findResumeOrFail($id);
        $this->denyAccessUnlessGranted(ResumeVoter::EDIT, $resume);

        $data = $this->decodeJson($request);
        $items = is_array($data['items'] ?? null) ? $data['items'] : [];

        $resume->getExperiences()->clear();
        $this->entityManager->flush();

        foreach ($items as $pos => $item) {
            if (!is_array($item) || !is_string($item['startDate'] ?? null) || $item['startDate'] === '') {
                continue;
            }
            $isCurrent = (bool) ($item['isCurrent'] ?? false);
            $endDate = !$isCurrent && is_string($item['endDate'] ?? null) && $item['endDate'] !== ''
                ? new \DateTimeImmutable($item['endDate'])
                : null;

            $resume->addExperience(new Experience(
                $resume,
                (string) ($item['jobTitle'] ?? ''),
                (string) ($item['companyName'] ?? ''),
                new \DateTimeImmutable($item['startDate']),
                $endDate,
                $isCurrent,
                (string) ($item['location'] ?? ''),
                (string) ($item['description'] ?? ''),
                is_array($item['achievements'] ?? null) ? array_values(array_map('strval', $item['achievements'])) : [],
                (int) $pos
            ));
        }

        $this->entityManager->flush();

        return new JsonResponse($this->resumeSerializer->toArray($resume));
    }

    #[Route('/{id}/educations', name: 'api_v1_resumes_educations_sync', methods: ['PUT'])]
    public function syncEducations(string $id, Request $request): JsonResponse
    {
        $resume = $this->findResumeOrFail($id);
        $this->denyAccessUnlessGranted(ResumeVoter::EDIT, $resume);

        $data = $this->decodeJson($request);
        $items = is_array($data['items'] ?? null) ? $data['items'] : [];

        $resume->getEducations()->clear();
        $this->entityManager->flush();

        foreach ($items as $pos => $item) {
            if (!is_array($item) || !is_string($item['startDate'] ?? null) || $item['startDate'] === '') {
                continue;
            }
            $isCurrent = (bool) ($item['isCurrent'] ?? false);
            $endDate = !$isCurrent && is_string($item['endDate'] ?? null) && $item['endDate'] !== ''
                ? new \DateTimeImmutable($item['endDate'])
                : null;

            $resume->addEducation(new Education(
                $resume,
                (string) ($item['degree'] ?? ''),
                (string) ($item['institution'] ?? ''),
                new \DateTimeImmutable($item['startDate']),
                $endDate,
                $isCurrent,
                (string) ($item['fieldOfStudy'] ?? ''),
                (string) ($item['description'] ?? ''),
                (int) $pos
            ));
        }

        $this->entityManager->flush();

        return new JsonResponse($this->resumeSerializer->toArray($resume));
    }

    #[Route('/{id}/skills', name: 'api_v1_resumes_skills_sync', methods: ['PUT'])]
    public function syncSkills(string $id, Request $request): JsonResponse
    {
        $resume = $this->findResumeOrFail($id);
        $this->denyAccessUnlessGranted(ResumeVoter::EDIT, $resume);

        $data = $this->decodeJson($request);
        $items = is_array($data['items'] ?? null) ? $data['items'] : [];

        $resume->getSkills()->clear();
        $this->entityManager->flush();

        foreach ($items as $pos => $item) {
            if (!is_array($item) || trim((string) ($item['name'] ?? '')) === '') {
                continue;
            }
            $resume->addSkill(new Skill(
                $resume,
                (string) $item['name'],
                (string) ($item['category'] ?? 'Technique'),
                (string) ($item['level'] ?? 'Intermédiaire'),
                (int) $pos
            ));
        }

        $this->entityManager->flush();

        return new JsonResponse($this->resumeSerializer->toArray($resume));
    }

    #[Route('/{id}/credentials', name: 'api_v1_resumes_credentials_sync', methods: ['PUT'])]
    public function syncCredentials(string $id, Request $request): JsonResponse
    {
        $resume = $this->findResumeOrFail($id);
        $this->denyAccessUnlessGranted(ResumeVoter::EDIT, $resume);

        $data = $this->decodeJson($request);

        if (is_array($data['certifications'] ?? null)) {
            $resume->getCertifications()->clear();
            $this->entityManager->flush();
            foreach ($data['certifications'] as $pos => $c) {
                if (!is_array($c) || trim((string) ($c['name'] ?? '')) === '') {
                    continue;
                }
                $resume->addCertification(new Certification(
                    $resume,
                    (string) $c['name'],
                    (string) ($c['issuer'] ?? ''),
                    is_string($c['issuedAt'] ?? null) && $c['issuedAt'] !== '' ? new \DateTimeImmutable($c['issuedAt']) : null,
                    is_string($c['expiresAt'] ?? null) && $c['expiresAt'] !== '' ? new \DateTimeImmutable($c['expiresAt']) : null,
                    is_string($c['credentialId'] ?? null) ? $c['credentialId'] : null,
                    (int) $pos
                ));
            }
        }

        if (is_array($data['languages'] ?? null)) {
            $resume->getLanguages()->clear();
            $this->entityManager->flush();
            foreach ($data['languages'] as $pos => $l) {
                if (!is_array($l) || trim((string) ($l['name'] ?? '')) === '') {
                    continue;
                }
                $resume->addLanguage(new Language(
                    $resume,
                    (string) $l['name'],
                    (string) ($l['proficiency'] ?? 'B2'),
                    (int) $pos
                ));
            }
        }

        if (is_array($data['projects'] ?? null)) {
            $resume->getProjects()->clear();
            $this->entityManager->flush();
            foreach ($data['projects'] as $pos => $p) {
                if (!is_array($p) || trim((string) ($p['name'] ?? '')) === '') {
                    continue;
                }
                $resume->addProject(new Project(
                    $resume,
                    (string) $p['name'],
                    (string) ($p['role'] ?? ''),
                    is_string($p['url'] ?? null) ? $p['url'] : null,
                    is_string($p['startDate'] ?? null) && $p['startDate'] !== '' ? new \DateTimeImmutable($p['startDate']) : null,
                    is_string($p['endDate'] ?? null) && $p['endDate'] !== '' ? new \DateTimeImmutable($p['endDate']) : null,
                    (string) ($p['description'] ?? ''),
                    (int) $pos
                ));
            }
        }

        $this->entityManager->flush();

        return new JsonResponse($this->resumeSerializer->toArray($resume));
    }

    #[Route('/{id}/duplicate', name: 'api_v1_resumes_duplicate', methods: ['POST'])]
    public function duplicate(#[CurrentUser] User $user, string $id): JsonResponse
    {
        $source = $this->findResumeOrFail($id);
        $this->denyAccessUnlessGranted(ResumeVoter::VIEW, $source);

        $plan = $this->subscriptionQuotaService->getActivePlan($user);
        if ($this->resumeRepository->countByUser($user) >= $plan->getQuotaLimit('RESUMES')) {
            throw new DomainException('Limite de CV atteinte pour votre forfait.', 'QUOTA_EXCEEDED', Response::HTTP_FORBIDDEN);
        }

        $copy = new Resume($user, $source->getTemplate(), $source->getTitle() . ' (Copie)', $source->getLocale());
        $copy->setTargetRole($source->getTargetRole());
        $copy->setAccentColor($source->getAccentColor());
        $copy->setFontFamily($source->getFontFamily());
        $copy->setFontSizePt($source->getFontSizePt());

        $srcPi = $source->getPersonalInformation();
        if ($srcPi !== null) {
            $pi = new PersonalInformation($copy);
            $pi->update(
                $srcPi->getFullName(),
                $srcPi->getProfessionalTitle(),
                $srcPi->getEmail(),
                $srcPi->getPhone(),
                $srcPi->getCity(),
                $srcPi->getCountry(),
                $srcPi->getLinkedinUrl(),
                $srcPi->getPortfolioUrl(),
                $srcPi->getSummary()
            );
            $copy->setPersonalInformation($pi);
        }

        foreach ($source->getSections() as $s) {
            $ns = new ResumeSection($copy, $s->getType(), $s->getTitle(), $s->getPosition());
            $ns->setVisible($s->isVisible());
            $ns->setCustomItems($s->getCustomItems());
            $copy->addSection($ns);
        }
        foreach ($source->getExperiences() as $e) {
            $copy->addExperience(new Experience($copy, $e->getJobTitle(), $e->getCompanyName(), $e->getStartDate(), $e->getEndDate(), $e->isCurrent(), $e->getLocation(), $e->getDescription(), $e->getAchievements(), $e->getPosition()));
        }
        foreach ($source->getEducations() as $ed) {
            $copy->addEducation(new Education($copy, $ed->getDegree(), $ed->getInstitution(), $ed->getStartDate(), $ed->getEndDate(), $ed->isCurrent(), $ed->getFieldOfStudy(), $ed->getDescription(), $ed->getPosition()));
        }
        foreach ($source->getSkills() as $sk) {
            $copy->addSkill(new Skill($copy, $sk->getName(), $sk->getCategory(), $sk->getLevel(), $sk->getPosition()));
        }
        foreach ($source->getCertifications() as $cert) {
            $copy->addCertification(new Certification($copy, $cert->getName(), $cert->getIssuer(), $cert->getIssuedAt(), $cert->getExpiresAt(), $cert->getCredentialId(), $cert->getPosition()));
        }
        foreach ($source->getLanguages() as $lang) {
            $copy->addLanguage(new Language($copy, $lang->getName(), $lang->getProficiency(), $lang->getPosition()));
        }
        foreach ($source->getProjects() as $proj) {
            $copy->addProject(new Project($copy, $proj->getName(), $proj->getRole(), $proj->getUrl(), $proj->getStartDate(), $proj->getEndDate(), $proj->getDescription(), $proj->getPosition()));
        }

        $this->entityManager->persist($copy);
        $this->resumeSerializer->createSnapshot($copy, 'Duplication');
        $this->entityManager->flush();

        return new JsonResponse($this->resumeSerializer->toArray($copy), Response::HTTP_CREATED);
    }

    #[Route('/{id}/translate', name: 'api_v1_resumes_translate', methods: ['POST'])]
    public function translate(#[CurrentUser] User $user, string $id, Request $request): JsonResponse
    {
        $source = $this->findResumeOrFail($id);
        $this->denyAccessUnlessGranted(ResumeVoter::VIEW, $source);

        $data = $this->decodeJson($request);
        $targetLocale = is_string($data['targetLocale'] ?? null) ? strtolower(trim($data['targetLocale'])) : 'en';

        $result = $this->resumeTranslationService->translateToLocale($user, $source, $targetLocale);
        $payload = $this->resumeSerializer->toArray($result['resume']);
        $payload['translationMode'] = $result['translationMode'];
        $payload['notice'] = $result['notice'];

        return new JsonResponse($payload, Response::HTTP_CREATED);
    }

    #[Route('/{id}/versions', name: 'api_v1_resumes_versions_list', methods: ['GET'])]
    public function listVersions(string $id): JsonResponse
    {
        $resume = $this->findResumeOrFail($id);
        $this->denyAccessUnlessGranted(ResumeVoter::VIEW, $resume);

        return new JsonResponse([
            'items' => array_map(static fn (ResumeVersion $v): array => [
                'id' => $v->getId()->toRfc4122(),
                'versionNumber' => $v->getVersionNumber(),
                'label' => $v->getLabel(),
                'createdAt' => $v->getCreatedAt()->format(\DateTimeInterface::ATOM),
            ], $resume->getVersions()->toArray()),
        ]);
    }

    #[Route('/{id}/versions', name: 'api_v1_resumes_versions_create', methods: ['POST'])]
    public function createVersion(string $id, Request $request): JsonResponse
    {
        $resume = $this->findResumeOrFail($id);
        $this->denyAccessUnlessGranted(ResumeVoter::EDIT, $resume);

        $data = $this->decodeJson($request);
        $label = is_string($data['label'] ?? null) && trim($data['label']) !== ''
            ? trim($data['label'])
            : sprintf('Version %d', $resume->getCurrentVersion() + 1);

        $version = $this->resumeSerializer->createSnapshot($resume, $label);
        $this->entityManager->flush();

        return new JsonResponse([
            'id' => $version->getId()->toRfc4122(),
            'versionNumber' => $version->getVersionNumber(),
            'label' => $version->getLabel(),
            'createdAt' => $version->getCreatedAt()->format(\DateTimeInterface::ATOM),
        ], Response::HTTP_CREATED);
    }

    #[Route('/{id}/versions/{versionId}/restore', name: 'api_v1_resumes_versions_restore', methods: ['POST'])]
    public function restoreVersion(string $id, string $versionId): JsonResponse
    {
        $resume = $this->findResumeOrFail($id);
        $this->denyAccessUnlessGranted(ResumeVoter::EDIT, $resume);

        if (!Uuid::isValid($versionId)) {
            throw new DomainException('Identifiant de version invalide.', 'INVALID_UUID', 400);
        }

        $version = $this->entityManager->find(ResumeVersion::class, Uuid::fromString($versionId));
        if ($version === null || !$version->getResume()->getId()->equals($resume->getId())) {
            throw new DomainException('Version introuvable.', 'VERSION_NOT_FOUND', 404);
        }

        $this->resumeSerializer->restoreFromSnapshot($resume, $version);
        $this->entityManager->flush();

        return new JsonResponse($this->resumeSerializer->toArray($resume));
    }

    #[Route('/{id}/photo', name: 'api_v1_resumes_photo_upload', methods: ['POST'])]
    public function uploadPhoto(#[CurrentUser] User $user, string $id, Request $request): JsonResponse
    {
        $resume = $this->findResumeOrFail($id);
        $this->denyAccessUnlessGranted(ResumeVoter::EDIT, $resume);

        $limiter = $this->avatarUploadLimiter->create($user->getId()->toRfc4122());
        if (!$limiter->consume(1)->isAccepted()) {
            throw new DomainException('Trop de téléversements. Veuillez patienter.', 'RATE_LIMIT_EXCEEDED', 429);
        }

        $file = $request->files->get('photo');
        if (!$file instanceof UploadedFile) {
            throw new DomainException('Aucun fichier fourni.', 'MISSING_FILE', 400);
        }

        $pi = $resume->getPersonalInformation() ?? new PersonalInformation($resume);
        $oldPhoto = $pi->getPhotoFile();

        $stored = $this->photoUploadService->storeSafePhoto($user, $file);
        $pi->setPhotoFile($stored);
        $resume->setPersonalInformation($pi);

        if ($oldPhoto !== null) {
            $this->photoUploadService->deleteFile($oldPhoto);
        }

        $resume->touch();
        $this->entityManager->flush();

        return new JsonResponse([
            'hasPhoto' => true,
            'photoUrl' => sprintf('/api/v1/resumes/%s/photo', $resume->getId()->toRfc4122()),
        ]);
    }

    #[Route('/{id}/photo', name: 'api_v1_resumes_photo_get', methods: ['GET'])]
    public function getPhoto(string $id): Response
    {
        $resume = $this->findResumeOrFail($id);
        $this->denyAccessUnlessGranted(ResumeVoter::VIEW, $resume);

        $photo = $resume->getPersonalInformation()?->getPhotoFile();
        if ($photo === null) {
            throw new DomainException('Aucune photo associée à ce CV.', 'PHOTO_NOT_FOUND', 404);
        }

        $bytes = $this->photoUploadService->readBytes($photo);

        return new Response($bytes, Response::HTTP_OK, [
            'Content-Type' => $photo->getMimeType(),
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    #[Route('/{id}/photo', name: 'api_v1_resumes_photo_delete', methods: ['DELETE'])]
    public function deletePhoto(string $id): JsonResponse
    {
        $resume = $this->findResumeOrFail($id);
        $this->denyAccessUnlessGranted(ResumeVoter::EDIT, $resume);

        $pi = $resume->getPersonalInformation();
        $photo = $pi?->getPhotoFile();
        if ($pi !== null && $photo !== null) {
            $pi->setPhotoFile(null);
            $this->photoUploadService->deleteFile($photo);
            $resume->touch();
            $this->entityManager->flush();
        }

        return new JsonResponse(['hasPhoto' => false]);
    }

    #[Route('/{id}', name: 'api_v1_resumes_delete', methods: ['DELETE'])]
    public function delete(string $id): JsonResponse
    {
        $resume = $this->findResumeOrFail($id);
        $this->denyAccessUnlessGranted(ResumeVoter::DELETE, $resume);

        $photo = $resume->getPersonalInformation()?->getPhotoFile();
        if ($photo !== null) {
            $this->photoUploadService->deleteFile($photo);
        }

        $this->entityManager->remove($resume);
        $this->entityManager->flush();

        return new JsonResponse(['message' => 'CV supprimé.']);
    }

    private function findResumeOrFail(string $id): Resume
    {
        if (!Uuid::isValid($id)) {
            throw new DomainException('Identifiant CV invalide.', 'INVALID_UUID', 400);
        }

        $resume = $this->resumeRepository->find(Uuid::fromString($id));
        if ($resume === null) {
            throw new DomainException('CV introuvable.', 'RESUME_NOT_FOUND', 404);
        }

        return $resume;
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJson(Request $request): array
    {
        $decoded = json_decode($request->getContent(), true);

        return is_array($decoded) ? $decoded : [];
    }
}
