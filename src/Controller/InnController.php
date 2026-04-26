<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\OpenApi\OrganizationResponse;
use App\Message\LookupInnMessage;
use App\Service\InnLookupService;
use App\Service\RealtimePublisher;
use App\Validator\Constraints\Inn;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/inn', name: 'api_inn_')]
#[OA\Tag(name: 'INN')]
class InnController
{
    public function __construct(
        private readonly InnLookupService $lookupService,
        private readonly MessageBusInterface $bus,
        private readonly ValidatorInterface $validator,
        private readonly RateLimiterFactory $innLookupLimiter,
    ) {
    }

    #[Route('/{inn}', name: 'lookup', requirements: ['inn' => '\d{10}|\d{12}'], methods: ['GET'])]
    #[OA\Get(
        summary: 'Получить данные организации по ИНН',
        responses: [new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(ref: new Model(type: OrganizationResponse::class)))],
    )]
    public function lookup(string $inn, Request $request): JsonResponse
    {
        $this->guard($inn, $request);

        return new JsonResponse(['data' => $this->lookupService->lookup($inn)->toArray()]);
    }

    #[Route('/{inn}/refresh', name: 'refresh', requirements: ['inn' => '\d{10}|\d{12}'], methods: ['POST'])]
    #[OA\Post(summary: 'Асинхронное обновление через очередь')]
    public function refresh(string $inn, Request $request): JsonResponse
    {
        $this->guard($inn, $request);

        $this->bus->dispatch(new LookupInnMessage($inn));

        return new JsonResponse([
            'data' => [
                'inn' => $inn,
                'status' => 'queued',
                'topic' => RealtimePublisher::topic($inn),
            ],
        ], Response::HTTP_ACCEPTED);
    }

    private function guard(string $inn, Request $request): void
    {
        $errors = $this->validator->validate($inn, new Inn());
        if (count($errors) > 0) {
            throw new ValidationFailedException($inn, $errors);
        }

        $limit = $this->innLookupLimiter->create($request->getClientIp() ?? 'anon')->consume();
        if (!$limit->isAccepted()) {
            throw new TooManyRequestsHttpException($limit->getRetryAfter()->getTimestamp() - time());
        }
    }
}
