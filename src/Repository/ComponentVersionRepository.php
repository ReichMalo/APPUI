<?php

namespace App\Repository;

use App\Entity\ComponentVersion;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ComponentVersion>
 */
class ComponentVersionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ComponentVersion::class);
    }

    public function versionExistsForComponent(
        ComponentVersion $version
    ): bool {
        $query = $this->createQueryBuilder('v')
            ->select('1')
            ->andWhere('v.component = :component')
            ->andWhere('v.version = :version')
            ->setParameter('component', $version->getComponent())
            ->setParameter('version', $version->getVersion())
            ->setMaxResults(1);

        if ($version->getId() !== null) {
            $query
                ->andWhere('v.id != :id')
                ->setParameter('id', $version->getId());
        }

        return $query->getQuery()->getOneOrNullResult() !== null;
    }

//    /**
//     * @return ComponentVersion[] Returns an array of ComponentVersion objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('c')
//            ->andWhere('c.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('c.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?ComponentVersion
//    {
//        return $this->createQueryBuilder('c')
//            ->andWhere('c.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
