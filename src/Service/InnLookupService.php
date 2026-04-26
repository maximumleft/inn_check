<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\OrganizationView;
use App\Entity\Organization;
use App\Repository\OrganizationRepository;
use App\Service\DaData\DaDataClient;
use App\Service\DaData\DaDataParty;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

class InnLookupService
{
    public function __construct(
        private readonly DaDataClient $daDataClient,
        private readonly OrganizationRepository $organizations,
        private readonly RealtimePublisher $realtime,
        private readonly CacheInterface $dadataCache,
        private readonly int $cacheTtl,
    ) {
    }

    public function lookup(string $inn): OrganizationView
    {
        return $this->dadataCache->get(self::cacheKey($inn), function (ItemInterface $item) use ($inn): OrganizationView {
            $item->expiresAfter($this->cacheTtl);

            $existing = $this->organizations->findByInn($inn);
            if ($existing !== null) {
                return OrganizationView::fromEntity($existing);
            }

            return $this->fetchAndStore($inn);
        });
    }

    public function refresh(string $inn): OrganizationView
    {
        $view = $this->fetchAndStore($inn);
        $this->dadataCache->delete(self::cacheKey($inn));
        $this->realtime->publishLookup($view);

        return $view;
    }

    private function fetchAndStore(string $inn): OrganizationView
    {
        $party = $this->daDataClient->findPartyByInn($inn);

        $organization = $this->organizations->findByInn($party->inn) ?? new Organization($party->inn);
        $this->apply($organization, $party);
        $this->organizations->save($organization);

        return OrganizationView::fromEntity($organization);
    }

    private function apply(Organization $organization, DaDataParty $party): void
    {
        $organization
            ->setName($party->name)
            ->setActive($party->active)
            ->setOkved($party->okved)
            ->setRawData($party->raw)
            ->markLookedUp();
    }

    public static function cacheKey(string $inn): string
    {
        return 'dadata.party.'.$inn;
    }
}
