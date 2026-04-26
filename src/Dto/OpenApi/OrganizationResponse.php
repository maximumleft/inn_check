<?php

declare(strict_types=1);

namespace App\Dto\OpenApi;

use OpenApi\Attributes as OA;

final class OrganizationResponse
{
    #[OA\Property(type: 'string', example: '7707083893')]
    public string $inn;

    #[OA\Property(type: 'string', example: 'ПАО СБЕРБАНК')]
    public string $name;

    #[OA\Property(type: 'boolean', example: true)]
    public bool $active;

    #[OA\Property(type: 'string', nullable: true, example: '64.19')]
    public ?string $okved;
}
