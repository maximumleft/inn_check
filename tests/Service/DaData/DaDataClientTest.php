<?php

declare(strict_types=1);

namespace App\Tests\Service\DaData;

use App\Exception\DaDataRequestException;
use App\Exception\InnNotFoundException;
use App\Service\DaData\DaDataClient;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class DaDataClientTest extends TestCase
{
    public function testReturnsPartyOnSuccess(): void
    {
        $client = $this->buildClient([
            new MockResponse(json_encode([
                'suggestions' => [[
                    'data' => [
                        'inn' => '7707083893',
                        'type' => 'LEGAL',
                        'state' => ['status' => 'ACTIVE'],
                        'okved' => '64.19',
                        'name' => ['short_with_opf' => 'ПАО СБЕРБАНК'],
                    ],
                ]],
            ])),
        ]);

        $party = $client->findPartyByInn('7707083893');

        $this->assertSame('ПАО СБЕРБАНК', $party->name);
        $this->assertTrue($party->active);
    }

    public function testThrowsWhenSuggestionsEmpty(): void
    {
        $client = $this->buildClient([new MockResponse(json_encode(['suggestions' => []]))]);

        $this->expectException(InnNotFoundException::class);
        $client->findPartyByInn('1234567890');
    }

    public function testThrowsOnHttpError(): void
    {
        $client = $this->buildClient([new MockResponse('', ['http_code' => 500])]);

        $this->expectException(DaDataRequestException::class);
        $client->findPartyByInn('7707083893');
    }

    public function testFailsFastWithoutToken(): void
    {
        $client = new DaDataClient(new MockHttpClient(), new NullLogger(), 'https://example', '');

        $this->expectException(DaDataRequestException::class);
        $client->findPartyByInn('7707083893');
    }

    /**
     * @param list<MockResponse> $responses
     */
    private function buildClient(array $responses): DaDataClient
    {
        return new DaDataClient(
            new MockHttpClient($responses),
            new NullLogger(),
            'https://suggestions.dadata.ru/suggestions/api/4_1/rs/findById/party',
            'test-token',
        );
    }
}
