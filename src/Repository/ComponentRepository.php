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
    public function getComponentPaginated(int $page, int $limit, ?string $type = null, ?string $search = null): array
    {
        $qb = $this->createQueryBuilder('c')
            ->andWhere('c.deletedAt IS NULL')
            ->orderBy('c.createdAt', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

        if ($type !== null && $type !== '') {
            $qb->andWhere('c.type = :type')
               ->setParameter('type', $type);
        }

        if ($search !== null && trim($search) !== '') {
            $qb->leftJoin('c.author', 'u')
               ->leftJoin('c.tags', 't')
               ->andWhere('c.name LIKE :search OR c.description LIKE :search OR u.username LIKE :search OR t.name LIKE :search')
               ->setParameter('search', '%' . trim($search) . '%')
               ->distinct();
        }

        $components = $qb->getQuery()->getResult();

        foreach ($components as $component) {
            $component->getLatestVersion();
        }

        return $components;
    }

    public function countComponents(?string $type = null, ?string $search = null): int
    {
        $qb = $this->createQueryBuilder('c')
            ->select('COUNT(DISTINCT c.id)')
            ->andWhere('c.deletedAt IS NULL');

        if ($type !== null && $type !== '') {
            $qb->andWhere('c.type = :type')
               ->setParameter('type', $type);
        }

        if ($search !== null && trim($search) !== '') {
            $qb->leftJoin('c.author', 'u')
               ->leftJoin('c.tags', 't')
               ->andWhere('c.name LIKE :search OR c.description LIKE :search OR u.username LIKE :search OR t.name LIKE :search')
               ->setParameter('search', '%' . trim($search) . '%');
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @return list<Component>
     */
    public function getComponentPaginatedByUser(int $page, int $limit, int $userId): array
    {
        $query = $this->createQueryBuilder('c')
            ->andWhere('IDENTITY(c.author) = :userId')
            ->andWhere('c.deletedAt IS NULL')
            ->setParameter('userId', $userId)
            ->orderBy('c.createdAt', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery();

        return $query->getResult();
    }

    public function countComponentsByUser(int $userId): int
    {
        return (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->andWhere('IDENTITY(c.author) = :userId')
            ->andWhere('c.deletedAt IS NULL')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findBySlug(string $slug): ?Component
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.slug = :slug')
            ->andWhere('c.deletedAt IS NULL')
            ->setParameter('slug', $slug)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findBySlugForUser(string $slug, int $userId): ?Component
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.slug = :slug')
            ->andWhere('IDENTITY(c.author) = :userId')
            ->andWhere('c.deletedAt IS NULL')
            ->setParameter('slug', $slug)
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function slugExists(string $slug, ?int $excludedId = null): bool
    {
        $query = $this->createQueryBuilder('c')
            ->select('1')
            ->andWhere('c.slug = :slug')
            ->setParameter('slug', $slug)
            ->setMaxResults(1);

        if ($excludedId !== null) {
            $query
                ->andWhere('c.id != :excludedId')
                ->setParameter('excludedId', $excludedId);
        }

        return $query->getQuery()->getOneOrNullResult() !== null;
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
