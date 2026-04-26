<?php

declare(strict_types=1);

namespace App\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
class Inn extends Constraint
{
    public string $invalidFormatMessage = 'ИНН должен содержать 10 или 12 цифр.';
    public string $invalidChecksumMessage = 'Невалидная контрольная сумма ИНН.';
}
