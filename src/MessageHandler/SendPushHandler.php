<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\SendPushMessage;
use App\Service\WebPush\WebPushSender;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class SendPushHandler
{
    public function __construct(private readonly WebPushSender $sender)
    {
    }

    public function __invoke(SendPushMessage $message): void
    {
        $this->sender->broadcast($message->title, $message->body, $message->url);
    }
}
