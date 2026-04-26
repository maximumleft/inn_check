<?php

declare(strict_types=1);

namespace App\Controller;

use Doctrine\DBAL\Connection;
use OpenApi\Attributes as OA;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/health', name: 'api_health')]
#[OA\Tag(name: 'Health')]
class HealthController
{
    public function __construct(
        private readonly Connection $connection,
        private readonly CacheItemPoolInterface $dadataCache,
        private readonly HubInterface $hub,
    ) {
    }

    #[OA\Get(summary: 'Проверка зависимостей')]
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->safe(fn () => $this->connection->executeQuery('SELECT 1')->fetchOne() == 1),
            'cache' => $this->safe(fn () => $this->dadataCache->getItem('health.ping') !== null),
            'mercure' => $this->safe(fn () => $this->hub->getUrl() !== ''),
        ];

        $ok = !\in_array(false, $checks, true);

        return new JsonResponse(
            ['data' => ['status' => $ok ? 'ok' : 'degraded', 'checks' => $checks]],
            $ok ? 200 : 503,
        );
    }

    private function safe(\Closure $check): bool
    {
        try {
            return (bool) $check();
        } catch (\Throwable) {
            return false;
        }
    }
}
