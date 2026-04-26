<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\PushSubscription;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PushSubscription>
 */
class PushSubscriptionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PushSubscription::class);
    }

    public function save(PushSubscription $subscription): void
    {
        $em = $this->getEntityManager();
        $em->persist($subscription);
        $em->flush();
    }

    public function removeByEndpoint(string $endpoint): void
    {
        $this->createQueryBuilder('s')
            ->delete()
            ->where('s.endpointHash = :hash')
            ->setParameter('hash', hash('sha256', $endpoint))
            ->getQuery()
            ->execute();
    }

    public function findByEndpointHash(string $hash): ?PushSubscription
    {
        return $this->findOneBy(['endpointHash' => $hash]);
    }

    /**
     * @return PushSubscription[]
     */
    public function findAllActive(): array
    {
        return $this->findAll();
    }
}
