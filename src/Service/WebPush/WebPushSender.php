<?php

declare(strict_types=1);

namespace App\Service\WebPush;

use App\Entity\PushSubscription as Subscriber;
use App\Repository\PushSubscriptionRepository;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Psr\Log\LoggerInterface;

class WebPushSender
{
    public function __construct(
        private readonly PushSubscriptionRepository $repository,
        private readonly LoggerInterface $logger,
        private readonly string $publicKey,
        private readonly string $privateKey,
        private readonly string $subject,
    ) {
    }

    public function isConfigured(): bool
    {
        return $this->publicKey !== '' && $this->privateKey !== '';
    }

    public function broadcast(string $title, string $body, ?string $url = null): void
    {
        if (!$this->isConfigured()) {
            return;
        }

        $subscribers = $this->repository->findAllActive();
        if ($subscribers === []) {
            return;
        }

        $webPush = $this->buildClient();
        $payload = json_encode(array_filter([
            'title' => $title,
            'body' => $body,
            'url' => $url,
        ]), \JSON_THROW_ON_ERROR);

        foreach ($subscribers as $subscriber) {
            $webPush->queueNotification(self::toLibrarySubscription($subscriber), $payload);
        }

        foreach ($webPush->flush() as $report) {
            if ($report->isSuccess()) {
                continue;
            }

            $endpoint = $report->getEndpoint();
            if ($report->isSubscriptionExpired()) {
                $this->repository->removeByEndpoint($endpoint);
                continue;
            }

            $this->logger->warning('Web push delivery failed', [
                'endpoint' => $endpoint,
                'reason' => $report->getReason(),
            ]);
        }
    }

    public function getPublicKey(): string
    {
        return $this->publicKey;
    }

    private function buildClient(): WebPush
    {
        return new WebPush([
            'VAPID' => [
                'subject' => $this->subject,
                'publicKey' => $this->publicKey,
                'privateKey' => $this->privateKey,
            ],
        ]);
    }

    private static function toLibrarySubscription(Subscriber $subscriber): Subscription
    {
        return Subscription::create([
            'endpoint' => $subscriber->getEndpoint(),
            'keys' => [
                'p256dh' => $subscriber->getP256dh(),
                'auth' => $subscriber->getAuth(),
            ],
        ]);
    }
}
