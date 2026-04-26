<?php

declare(strict_types=1);

namespace App\Service\DaData;

final readonly class DaDataParty
{
    public function __construct(
        public string $inn,
        public string $name,
        public bool $active,
        public ?string $okved,
        public array $raw,
    ) {
    }

    public static function fromSuggestion(array $suggestion): self
    {
        $data = $suggestion['data'] ?? [];

        $type = $data['type'] ?? null;
        $name = match ($type) {
            'INDIVIDUAL' => self::buildIndividualName($data),
            default => self::buildLegalName($data),
        };

        $status = $data['state']['status'] ?? null;

        return new self(
            inn: (string) ($data['inn'] ?? ''),
            name: $name,
            active: $status === 'ACTIVE',
            okved: isset($data['okved']) ? (string) $data['okved'] : null,
            raw: $suggestion,
        );
    }

    private static function buildLegalName(array $data): string
    {
        $shortWithOpf = $data['name']['short_with_opf'] ?? null;
        if ($shortWithOpf) {
            return (string) $shortWithOpf;
        }

        $opf = $data['opf']['short'] ?? '';
        $short = $data['name']['short'] ?? $data['name']['full'] ?? '';

        return trim(sprintf('%s %s', $opf, $short));
    }

    private static function buildIndividualName(array $data): string
    {
        $opf = $data['opf']['short'] ?? 'ИП';
        $fio = $data['name']['full'] ?? $data['fio']['source'] ?? '';

        return trim(sprintf('%s %s', $opf, $fio));
    }
}
