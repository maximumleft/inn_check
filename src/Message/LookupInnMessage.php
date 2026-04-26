<?php

declare(strict_types=1);

namespace App\Message;

final readonly class LookupInnMessage
{
    public function __construct(
        public string $inn,
    ) {
    }
}
