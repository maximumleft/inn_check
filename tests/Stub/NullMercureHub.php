<?php

declare(strict_types=1);

namespace App\Tests\Stub;

use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Jwt\TokenFactoryInterface;
use Symfony\Component\Mercure\Jwt\TokenProviderInterface;
use Symfony\Component\Mercure\Update;

class NullMercureHub implements HubInterface
{
    /**
     * @var list<Update>
     */
    private array $published = [];

    public function getUrl(): string
    {
        return 'http://test/.well-known/mercure';
    }

    public function getPublicUrl(): string
    {
        return $this->getUrl();
    }

    public function getProvider(): TokenProviderInterface
    {
        throw new \LogicException('Not implemented in tests.');
    }

    public function getFactory(): ?TokenFactoryInterface
    {
        return null;
    }

    public function publish(Update $update): string
    {
        $this->published[] = $update;

        return 'test-id';
    }

    /**
     * @return list<Update>
     */
    public function getPublished(): array
    {
        return $this->published;
    }
}
