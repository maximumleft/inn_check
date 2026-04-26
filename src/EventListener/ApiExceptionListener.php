<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Exception\DaDataRequestException;
use App\Exception\InnNotFoundException;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\Validator\Exception\ValidationFailedException;

#[AsEventListener(event: ExceptionEvent::class, priority: 100)]
class ApiExceptionListener
{
    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $request = $event->getRequest();
        if (!str_starts_with($request->getPathInfo(), '/api/')) {
            return;
        }

        $exception = $event->getThrowable();
        [$status, $message] = $this->resolve($exception);

        if ($status >= 500) {
            $this->logger->error('API exception', ['exception' => $exception]);
        }

        $event->setResponse(new JsonResponse([
            'error' => [
                'message' => $message,
                'status' => $status,
            ],
        ], $status));
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function resolve(\Throwable $exception): array
    {
        if ($exception instanceof InnNotFoundException) {
            return [Response::HTTP_NOT_FOUND, $exception->getMessage()];
        }

        if ($exception instanceof DaDataRequestException) {
            return [Response::HTTP_BAD_GATEWAY, 'Сервис DaData временно недоступен.'];
        }

        if ($exception instanceof ValidationFailedException) {
            $first = $exception->getViolations()->get(0);

            return [Response::HTTP_BAD_REQUEST, $first->getMessage()];
        }

        if ($exception instanceof TooManyRequestsHttpException) {
            return [Response::HTTP_TOO_MANY_REQUESTS, 'Слишком много запросов. Попробуйте позже.'];
        }

        if ($exception instanceof HttpExceptionInterface) {
            return [$exception->getStatusCode(), $exception->getMessage()];
        }

        return [Response::HTTP_INTERNAL_SERVER_ERROR, 'Внутренняя ошибка сервера.'];
    }
}
