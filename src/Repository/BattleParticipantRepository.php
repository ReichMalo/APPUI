<?php

namespace App\Repository;

use App\Entity\Battle;
use App\Entity\BattleParticipant;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BattleParticipant>
 */
class BattleParticipantRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BattleParticipant::class);
    }

    /** Vérifie si un utilisateur participe déjà à cette battle. */
    public function isParticipating(Battle $battle, User $user): bool
    {
        return (bool) $this->createQueryBuilder('p')
            ->select('1')
            ->andWhere('p.battle = :battle')
            ->andWhere('p.user = :user')
            ->setParameter('battle', $battle)
            ->setParameter('user', $user)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /** Retourne l'entité BattleParticipant d'un utilisateur dans une battle, ou null. */
    public function findOneForUserInBattle(Battle $battle, User $user): ?BattleParticipant
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.battle = :battle')
            ->andWhere('p.user = :user')
            ->setParameter('battle', $battle)
            ->setParameter('user', $user)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

}
