<?php

declare(strict_types=1);

namespace App\Validator\Constraints;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

class InnValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof Inn) {
            throw new UnexpectedTypeException($constraint, Inn::class);
        }

        if (null === $value || '' === $value) {
            return;
        }

        if (!\is_string($value)) {
            throw new UnexpectedValueException($value, 'string');
        }

        if (!preg_match('/^\d{10}$|^\d{12}$/', $value)) {
            $this->context->buildViolation($constraint->invalidFormatMessage)->addViolation();

            return;
        }

        if (!self::checksumOk($value)) {
            $this->context->buildViolation($constraint->invalidChecksumMessage)->addViolation();
        }
    }

    public static function checksumOk(string $inn): bool
    {
        return strlen($inn) === 10
            ? self::digit($inn, [2, 4, 10, 3, 5, 9, 4, 6, 8, 0]) === (int) $inn[9]
            : self::digit($inn, [7, 2, 4, 10, 3, 5, 9, 4, 6, 8, 0, 0]) === (int) $inn[10]
                && self::digit($inn, [3, 7, 2, 4, 10, 3, 5, 9, 4, 6, 8, 0]) === (int) $inn[11];
    }

    private static function digit(string $inn, array $coefficients): int
    {
        $sum = 0;
        foreach ($coefficients as $i => $coef) {
            $sum += $coef * (int) $inn[$i];
        }

        return ($sum % 11) % 10;
    }
}
