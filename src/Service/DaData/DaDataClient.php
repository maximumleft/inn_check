<?php

declare(strict_types=1);

namespace App\Service\DaData;

use App\Exception\DaDataRequestException;
use App\Exception\InnNotFoundException;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class DaDataClient
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
        private readonly string $apiUrl,
        private readonly string $token,
    ) {
    }

    public function findPartyByInn(string $inn): DaDataParty
    {
        if ($this->token === '') {
            throw new DaDataRequestException('DaData token is not configured.');
        }

        try {
            $response = $this->httpClient->request('POST', $this->apiUrl, [
                'headers' => [
                    'Authorization' => 'Token '.$this->token,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ],
                'json' => ['query' => $inn, 'count' => 1],
                'timeout' => 10,
            ]);

            $status = $response->getStatusCode();
            if ($status !== 200) {
                throw new DaDataRequestException(sprintf('DaData responded with HTTP %d.', $status));
            }

            $payload = $response->toArray(false);
        } catch (TransportException $e) {
            $this->logger->error('DaData transport error', ['inn' => $inn, 'exception' => $e]);

            throw new DaDataRequestException('DaData service is unavailable.', previous: $e);
        } catch (ExceptionInterface $e) {
            $this->logger->error('DaData request failed', ['inn' => $inn, 'exception' => $e]);

            throw new DaDataRequestException('DaData request failed.', previous: $e);
        }

        $suggestions = $payload['suggestions'] ?? [];
        if (!isset($suggestions[0])) {
            throw new InnNotFoundException($inn);
        }

        return DaDataParty::fromSuggestion($suggestions[0]);
    }
}
