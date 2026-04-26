<?php

declare(strict_types=1);

namespace App\Exception;

class InnNotFoundException extends \RuntimeException
{
    public function __construct(string $inn)
    {
        parent::__construct(sprintf('Organization with INN "%s" not found in DaData.', $inn));
    }
}
