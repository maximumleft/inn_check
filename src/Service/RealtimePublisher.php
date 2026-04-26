<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\OrganizationView;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;

class RealtimePublisher
{
    public function __construct(
        private readonly HubInterface $hub,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function publishLookup(OrganizationView $view): void
    {
        try {
            $this->hub->publish(new Update(
                self::topic($view->inn),
                json_encode([
                    'event' => 'lookup.completed',
                    'data' => $view->toArray(),
                ], \JSON_THROW_ON_ERROR),
            ));
        } catch (\Throwable $e) {
            $this->logger->warning('Mercure publish failed', ['inn' => $view->inn, 'exception' => $e]);
        }
    }

    public function publishError(string $inn, string $message): void
    {
        try {
            $this->hub->publish(new Update(
                self::topic($inn),
                json_encode([
                    'event' => 'lookup.failed',
                    'inn' => $inn,
                    'message' => $message,
                ], \JSON_THROW_ON_ERROR),
            ));
        } catch (\Throwable $e) {
            $this->logger->warning('Mercure publish failed', ['inn' => $inn, 'exception' => $e]);
        }
    }

    public static function topic(string $inn): string
    {
        return sprintf('inn/%s', $inn);
    }
}
