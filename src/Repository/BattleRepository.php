<?php

namespace App\Repository;

use App\Entity\Battle;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Battle>
 */
class BattleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Battle::class);
    }

    /** Trouve une battle par son code d'invitation (insensible à la casse). */
    public function findByCode(string $code): ?Battle
    {
        return $this->createQueryBuilder('b')
            ->andWhere('LOWER(b.code) = LOWER(:code)')
            ->setParameter('code', $code)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /** Toutes les battles ouvertes et publiques (status = waiting, isPublic = true), triées par date décroissante. */
    public function findOpen(): array
    {
        return $this->createQueryBuilder('b')
            ->andWhere('b.status = :status')
            ->andWhere('b.isPublic = :isPublic')
            ->setParameter('status', 'waiting')
            ->setParameter('isPublic', true)
            ->orderBy('b.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /** Trouve une battle en cours (non terminée) à laquelle l'utilisateur participe. */
    public function findActiveBattleForUser(\App\Entity\User $user): ?Battle
    {
        return $this->createQueryBuilder('b')
            ->innerJoin('b.participants', 'p')
            ->andWhere('p.user = :user')
            ->andWhere('b.status != :finished')
            ->setParameter('user', $user)
            ->setParameter('finished', 'finished')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
