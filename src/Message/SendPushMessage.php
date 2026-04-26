<?php

declare(strict_types=1);

namespace App\Message;

final readonly class SendPushMessage
{
    public function __construct(
        public string $title,
        public string $body,
        public ?string $url = null,
    ) {
    }
}
