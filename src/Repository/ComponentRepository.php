<?php

namespace App\Repository;

use App\Entity\Component;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Component>
 */
class ComponentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Component::class);
    }

    /**
     * @return list<Component>
     */
    public function getComponentPaginated(int $page, int $limit): array
    {
        $query = $this->createQueryBuilder('c')
            ->orderBy('c.createdAt', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery();

        $components = $query->getResult();

        foreach ($components as $component) {
            $component->getLatestVersion();
        }

        return $components;
    }


    /**
     * @return list<Component>
     */
    public function getComponentPaginatedByUser(int $page, int $limit, int $userId): array
    {
        $query = $this->createQueryBuilder('c')
            ->andWhere('IDENTITY(c.author) = :userId')
            ->setParameter('userId', $userId)
            ->orderBy('c.createdAt', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery();

        return $query->getResult();
    }

    public function findBySlug(string $slug): ?Component
    {
        return $this->findOneBy(['slug' => $slug]);
    }

    public function findBySlugForUser(string $slug, int $userId): ?Component
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.slug = :slug')
            ->andWhere('IDENTITY(c.author) = :userId')
            ->setParameter('slug', $slug)
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getOneOrNullResult();
    }

//    /**
//     * @return Component[] Returns an array of Component objects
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

//    public function findOneBySomeField($value): ?Component
//    {
//        return $this->createQueryBuilder('c')
//            ->andWhere('c.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
