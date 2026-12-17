<?php

declare(strict_types=1);

namespace App\Modules\Template\Presentation\Controller;

use App\Modules\Billing\Application\Service\SubscriptionQuotaService;
use App\Modules\Identity\Domain\Entity\User;
use App\Modules\Template\Domain\Entity\ResumeTemplate;
use App\Modules\Template\Infrastructure\Repository\ResumeTemplateRepository;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/v1/templates')]
final class TemplateController extends AbstractController
{
    public function __construct(
        private readonly ResumeTemplateRepository $templateRepository,
        private readonly SubscriptionQuotaService $subscriptionQuotaService,
        private readonly CacheItemPoolInterface $cacheTemplates,
    ) {
    }

    #[Route('/public', name: 'api_v1_templates_public', methods: ['GET'])]
    public function listPublic(): JsonResponse
    {
        $item = $this->cacheTemplates->getItem('public_templates_v1');
        if ($item->isHit()) {
            /** @var list<array<string, mixed>> $cached */
            $cached = $item->get();

            return new JsonResponse(['items' => $cached]);
        }

        $templates = $this->templateRepository->findAllActive();
        $data = array_map(static fn (ResumeTemplate $t): array => [
            'id' => $t->getId()->toRfc4122(),
            'code' => $t->getCode(),
            'name' => $t->getName(),
            'description' => $t->getDescription(),
            'requiredTier' => $t->getRequiredTier()->value,
            'allowedColors' => $t->getAllowedColors(),
            'allowedFonts' => $t->getAllowedFonts(),
            'layoutConfig' => $t->getLayoutConfig(),
        ], $templates);

        $item->set($data);
        $item->expiresAfter(1800);
        $this->cacheTemplates->save($item);

        return new JsonResponse(['items' => $data]);
    }

    #[Route('', name: 'api_v1_templates_authenticated', methods: ['GET'])]
    public function listForUser(#[CurrentUser] User $user): JsonResponse
    {
        $plan = $this->subscriptionQuotaService->getActivePlan($user);
        $templates = $this->templateRepository->findAllActive();

        return new JsonResponse([
            'currentTier' => $plan->getCode()->value,
            'items' => array_map(static fn (ResumeTemplate $t): array => [
                'id' => $t->getId()->toRfc4122(),
                'code' => $t->getCode(),
                'name' => $t->getName(),
                'description' => $t->getDescription(),
                'requiredTier' => $t->getRequiredTier()->value,
                'isAccessible' => $plan->getCode()->allows($t->getRequiredTier()),
                'allowedColors' => $t->getAllowedColors(),
                'allowedFonts' => $t->getAllowedFonts(),
                'layoutConfig' => $t->getLayoutConfig(),
            ], $templates),
        ]);
    }
}
