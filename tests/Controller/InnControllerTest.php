<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Message\LookupInnMessage;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

class InnControllerTest extends WebTestCase
{
    protected function setUp(): void
    {
        $kernel = self::bootKernel();
        $em = $kernel->getContainer()->get('doctrine')->getManager();
        \assert($em instanceof EntityManagerInterface);
        $tool = new SchemaTool($em);
        $metadata = $em->getMetadataFactory()->getAllMetadata();
        $tool->dropSchema($metadata);
        $tool->createSchema($metadata);
        self::ensureKernelShutdown();
    }

    public function testReturnsCachedDataForKnownInn(): void
    {
        $client = static::createClient();
        $this->mockDaData($client, [[
            'data' => [
                'inn' => '7707083893',
                'type' => 'LEGAL',
                'state' => ['status' => 'ACTIVE'],
                'okved' => '64.19',
                'name' => ['short_with_opf' => 'ПАО СБЕРБАНК'],
            ],
        ]]);

        $client->request('GET', '/api/inn/7707083893');

        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame('ПАО СБЕРБАНК', $payload['data']['name']);
        self::assertTrue($payload['data']['active']);
        self::assertSame('64.19', $payload['data']['okved']);
    }

    public function testReturns400OnInvalidChecksum(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/inn/7707083894');

        self::assertResponseStatusCodeSame(400);
    }

    public function testReturns404WhenInnNotFound(): void
    {
        $client = static::createClient();
        $this->mockDaData($client, []);

        $client->request('GET', '/api/inn/7707083893');

        self::assertResponseStatusCodeSame(404);
    }

    public function testReturns502OnUpstreamFailure(): void
    {
        $client = static::createClient();
        static::getContainer()->set('test.http_client', new MockHttpClient([
            new MockResponse('', ['http_code' => 500]),
        ]));

        $client->request('GET', '/api/inn/7707083893');

        self::assertResponseStatusCodeSame(502);
    }

    public function testRefreshDispatchesAsyncMessage(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/inn/7707083893/refresh');

        self::assertResponseStatusCodeSame(202);

        $transport = static::getContainer()->get('messenger.transport.async');
        self::assertInstanceOf(InMemoryTransport::class, $transport);
        $envelopes = $transport->getSent();
        self::assertCount(1, $envelopes);
        self::assertInstanceOf(LookupInnMessage::class, $envelopes[0]->getMessage());
    }

    /**
     * @param list<array<string, mixed>> $suggestions
     */
    private function mockDaData(KernelBrowser $client, array $suggestions): void
    {
        $body = json_encode(['suggestions' => $suggestions], \JSON_THROW_ON_ERROR);

        static::getContainer()->set('test.http_client', new MockHttpClient([new MockResponse($body)]));
    }
}
