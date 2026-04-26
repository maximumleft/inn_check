<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Exception\DaDataRequestException;
use App\Exception\InnNotFoundException;
use App\Message\LookupInnMessage;
use App\Message\SendPushMessage;
use App\Service\InnLookupService;
use App\Service\RealtimePublisher;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsMessageHandler]
class LookupInnHandler
{
    public function __construct(
        private readonly InnLookupService $lookupService,
        private readonly RealtimePublisher $realtime,
        private readonly MessageBusInterface $bus,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(LookupInnMessage $message): void
    {
        try {
            $view = $this->lookupService->refresh($message->inn);
        } catch (InnNotFoundException $e) {
            $this->realtime->publishError($message->inn, $e->getMessage());

            return;
        } catch (DaDataRequestException $e) {
            $this->logger->error('Async DaData lookup failed', ['inn' => $message->inn, 'exception' => $e]);
            $this->realtime->publishError($message->inn, 'Сервис DaData временно недоступен.');

            throw $e;
        }

        $this->bus->dispatch(new SendPushMessage(
            title: 'ИНН проверен',
            body: sprintf('%s — %s', $view->name, $view->active ? 'действующая' : 'не действует'),
            url: '/?inn='.$view->inn,
        ));
    }
}
