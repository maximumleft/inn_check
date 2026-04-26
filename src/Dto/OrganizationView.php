<?php

declare(strict_types=1);

namespace App\Dto;

use App\Entity\Organization;

final readonly class OrganizationView
{
    public function __construct(
        public string $inn,
        public string $name,
        public bool $active,
        public ?string $okved,
    ) {
    }

    public static function fromEntity(Organization $organization): self
    {
        return new self(
            inn: $organization->getInn(),
            name: $organization->getName(),
            active: $organization->isActive(),
            okved: $organization->getOkved(),
        );
    }

    public function toArray(): array
    {
        return [
            'inn' => $this->inn,
            'name' => $this->name,
            'active' => $this->active,
            'okved' => $this->okved,
        ];
    }
}
