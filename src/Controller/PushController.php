<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\PushSubscription;
use App\Repository\PushSubscriptionRepository;
use App\Service\WebPush\WebPushSender;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/push', name: 'api_push_')]
#[OA\Tag(name: 'Push')]
class PushController
{
    public function __construct(
        private readonly PushSubscriptionRepository $repository,
        private readonly WebPushSender $sender,
    ) {
    }

    #[Route('/key', name: 'key', methods: ['GET'])]
    #[OA\Get(summary: 'Публичный VAPID-ключ')]
    public function key(): JsonResponse
    {
        return new JsonResponse(['data' => ['publicKey' => $this->sender->getPublicKey()]]);
    }

    #[Route('/subscribe', name: 'subscribe', methods: ['POST'])]
    #[OA\Post(summary: 'Зарегистрировать подписку браузера')]
    public function subscribe(Request $request): JsonResponse
    {
        $payload = $this->decode($request);

        $endpoint = $payload['endpoint'] ?? null;
        $p256dh = $payload['keys']['p256dh'] ?? null;
        $auth = $payload['keys']['auth'] ?? null;

        if (!\is_string($endpoint) || !\is_string($p256dh) || !\is_string($auth)) {
            throw new BadRequestHttpException('Некорректное тело подписки.');
        }

        $hash = hash('sha256', $endpoint);
        if ($this->repository->findByEndpointHash($hash) !== null) {
            return new JsonResponse(['data' => ['status' => 'already_subscribed']]);
        }

        $this->repository->save(new PushSubscription($endpoint, $p256dh, $auth));

        return new JsonResponse(['data' => ['status' => 'subscribed']], Response::HTTP_CREATED);
    }

    #[Route('/unsubscribe', name: 'unsubscribe', methods: ['POST'])]
    #[OA\Post(summary: 'Отменить подписку')]
    public function unsubscribe(Request $request): JsonResponse
    {
        $payload = $this->decode($request);
        $endpoint = $payload['endpoint'] ?? null;

        if (!\is_string($endpoint)) {
            throw new BadRequestHttpException('endpoint обязателен.');
        }

        $this->repository->removeByEndpoint($endpoint);

        return new JsonResponse(['data' => ['status' => 'unsubscribed']]);
    }

    private function decode(Request $request): array
    {
        try {
            $decoded = json_decode($request->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new BadRequestHttpException('Невалидный JSON.');
        }

        if (!\is_array($decoded)) {
            throw new BadRequestHttpException('Ожидается JSON-объект.');
        }

        return $decoded;
    }
}
