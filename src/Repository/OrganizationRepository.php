<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Organization;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Organization>
 */
class OrganizationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Organization::class);
    }

    public function findByInn(string $inn): ?Organization
    {
        return $this->findOneBy(['inn' => $inn]);
    }

    public function save(Organization $organization, bool $flush = true): void
    {
        $this->getEntityManager()->persist($organization);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @return iterable<Organization>
     */
    public function streamStale(\DateTimeImmutable $threshold): iterable
    {
        return $this->createQueryBuilder('o')
            ->where('o.lookedUpAt < :threshold')
            ->setParameter('threshold', $threshold)
            ->orderBy('o.lookedUpAt', 'ASC')
            ->getQuery()
            ->toIterable();
    }
}
