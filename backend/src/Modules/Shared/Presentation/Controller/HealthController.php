<?php

declare(strict_types=1);

namespace App\Modules\Shared\Presentation\Controller;

use Doctrine\DBAL\Connection;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HealthController extends AbstractController
{
    public function __construct(
        private readonly Connection $connection,
        private readonly CacheItemPoolInterface $cachePool,
    ) {
    }

    #[Route('/api/v1/health', name: 'api_v1_health', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        $dbStatus = 'ok';
        $cacheStatus = 'ok';

        try {
            $this->connection->executeQuery('SELECT 1')->fetchOne();
        } catch (\Throwable) {
            $dbStatus = 'error';
        }

        try {
            $item = $this->cachePool->getItem('health_ping');
            $item->set('pong');
            $item->expiresAfter(10);
            $this->cachePool->save($item);
        } catch (\Throwable) {
            $cacheStatus = 'error';
        }

        $allOk = $dbStatus === 'ok' && $cacheStatus === 'ok';

        return new JsonResponse(
            [
                'status' => $allOk ? 'ok' : 'degraded',
                'services' => [
                    'database' => $dbStatus,
                    'cache' => $cacheStatus,
                ],
                'timestamp' => (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM),
            ],
            $allOk ? Response::HTTP_OK : Response::HTTP_SERVICE_UNAVAILABLE
        );
    }
}
