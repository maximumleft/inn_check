<?php

declare(strict_types=1);

namespace App\Tests\Validator\Constraints;

use App\Validator\Constraints\Inn;
use App\Validator\Constraints\InnValidator;
use Symfony\Component\Validator\Test\ConstraintValidatorTestCase;

class InnValidatorTest extends ConstraintValidatorTestCase
{
    protected function createValidator(): InnValidator
    {
        return new InnValidator();
    }

    /**
     * @dataProvider validInns
     */
    public function testAcceptsValidInn(string $inn): void
    {
        $this->validator->validate($inn, new Inn());
        $this->assertNoViolation();
    }

    public static function validInns(): iterable
    {
        yield 'legal entity' => ['7707083893'];
        yield 'individual entrepreneur' => ['500100732259'];
        yield 'mts' => ['7704217370'];
    }

    /**
     * @dataProvider invalidFormats
     */
    public function testRejectsInvalidFormat(string $inn): void
    {
        $this->validator->validate($inn, new Inn());

        $this->buildViolation('ИНН должен содержать 10 или 12 цифр.')->assertRaised();
    }

    public static function invalidFormats(): iterable
    {
        yield 'too short' => ['1234'];
        yield 'with letters' => ['77070838AB'];
        yield 'eleven digits' => ['12345678901'];
    }

    public function testRejectsBadChecksum(): void
    {
        $this->validator->validate('7707083894', new Inn());

        $this->buildViolation('Невалидная контрольная сумма ИНН.')->assertRaised();
    }

    public function testIgnoresEmpty(): void
    {
        $this->validator->validate(null, new Inn());
        $this->validator->validate('', new Inn());
        $this->assertNoViolation();
    }
}
