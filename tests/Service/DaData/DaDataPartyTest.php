<?php

declare(strict_types=1);

namespace App\Tests\Service\DaData;

use App\Service\DaData\DaDataParty;
use PHPUnit\Framework\TestCase;

class DaDataPartyTest extends TestCase
{
    public function testParsesLegalEntity(): void
    {
        $party = DaDataParty::fromSuggestion([
            'data' => [
                'inn' => '7707083893',
                'type' => 'LEGAL',
                'state' => ['status' => 'ACTIVE'],
                'okved' => '64.19',
                'name' => ['short_with_opf' => 'ПАО СБЕРБАНК'],
            ],
        ]);

        $this->assertSame('7707083893', $party->inn);
        $this->assertSame('ПАО СБЕРБАНК', $party->name);
        $this->assertTrue($party->active);
        $this->assertSame('64.19', $party->okved);
    }

    public function testParsesIndividualEntrepreneur(): void
    {
        $party = DaDataParty::fromSuggestion([
            'data' => [
                'inn' => '500100732259',
                'type' => 'INDIVIDUAL',
                'state' => ['status' => 'ACTIVE'],
                'opf' => ['short' => 'ИП'],
                'name' => ['full' => 'Иванов Иван Иванович'],
            ],
        ]);

        $this->assertSame('ИП Иванов Иван Иванович', $party->name);
        $this->assertTrue($party->active);
        $this->assertNull($party->okved);
    }

    public function testTreatsLiquidatedAsInactive(): void
    {
        $party = DaDataParty::fromSuggestion([
            'data' => [
                'inn' => '7707083893',
                'type' => 'LEGAL',
                'state' => ['status' => 'LIQUIDATED'],
                'name' => ['short_with_opf' => 'ООО РОГА И КОПЫТА'],
            ],
        ]);

        $this->assertFalse($party->active);
    }

    public function testFallsBackToOpfPlusShortName(): void
    {
        $party = DaDataParty::fromSuggestion([
            'data' => [
                'inn' => '0000000000',
                'type' => 'LEGAL',
                'state' => ['status' => 'ACTIVE'],
                'opf' => ['short' => 'ООО'],
                'name' => ['short' => 'Тестовая'],
            ],
        ]);

        $this->assertSame('ООО Тестовая', $party->name);
    }
}
