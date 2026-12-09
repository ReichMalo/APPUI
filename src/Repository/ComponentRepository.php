<?php

namespace App\Repository;

use App\Entity\Component;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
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

        $this->applyCatalogueFilters($qb, $type, $search, true);

        /** @var list<Component> $components */
        $components = $qb->getQuery()->getResult();

        $this->warmUpVersions($components);

        return $components;
    }

    public function countComponents(?string $type = null, ?string $search = null): int
    {
        $qb = $this->createQueryBuilder('c')
            ->select('COUNT(DISTINCT c.id)')
            ->andWhere('c.deletedAt IS NULL');

        $this->applyCatalogueFilters($qb, $type, $search, false);

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @return list<Component>
     */
    public function getComponentPaginatedByUser(int $page, int $limit, int $userId): array
    {
        /** @var list<Component> $components */
        $components = $this->createQueryBuilder('c')
            ->andWhere('IDENTITY(c.author) = :userId')
            ->andWhere('c.deletedAt IS NULL')
            ->setParameter('userId', $userId)
            ->orderBy('c.createdAt', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        $this->warmUpVersions($components);

        return $components;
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

    public function findBySlug(string $slug, ?User $viewer = null): ?Component
    {
        $qb = $this->createQueryBuilder('c')
            ->leftJoin('c.versions', 'v')
            ->addSelect('v')
            ->leftJoin('c.author', 'u')
            ->addSelect('u')
            ->andWhere('c.slug = :slug')
            ->setParameter('slug', $slug);

        $this->applyPublicVisibilityFilter($qb, $viewer);

        return $qb->getQuery()->getOneOrNullResult();
    }

    public function findBySlugForUser(string $slug, int $userId): ?Component
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.versions', 'v')
            ->addSelect('v')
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

    private function applyPublicVisibilityFilter(QueryBuilder $qb, ?User $viewer = null): void
    {
        $qb->andWhere('c.deletedAt IS NULL');

        if ($viewer instanceof User) {
            $qb->andWhere('c.status = :status OR c.author = :viewer')
               ->setParameter('viewer', $viewer);
        } else {
            $qb->andWhere('c.status = :status');
        }

        $qb->setParameter('status', 'published');
    }

    private function applyCatalogueFilters(QueryBuilder $qb, ?string $type, ?string $search, bool $distinct): void
    {
        $this->applyPublicVisibilityFilter($qb);

        if ($type !== null && $type !== '') {
            $qb->andWhere('c.type = :type')
               ->setParameter('type', $type);
        }

        if ($search !== null && trim($search) !== '') {
            $qb->leftJoin('c.author', 'u')
               ->leftJoin('c.tags', 't')
               ->andWhere('c.name LIKE :search OR c.description LIKE :search OR u.username LIKE :search OR t.name LIKE :search')
               ->setParameter('search', '%' . trim($search) . '%');

            if ($distinct) {
                $qb->distinct();
            }
        }
    }

    /**
     * Pré-charge les versions et auteurs des composants paginés en une seule requête DQL (évite le N+1).
     *
     * @param list<Component> $components
     */
    private function warmUpVersions(array $components): void
    {
        if ($components === []) {
            return;
        }

        $this->createQueryBuilder('c')
            ->select('PARTIAL c.{id}', 'v', 'u')
            ->leftJoin('c.versions', 'v')
            ->leftJoin('c.author', 'u')
            ->andWhere('c IN (:components)')
            ->setParameter('components', $components)
            ->getQuery()
            ->getResult();
    }
}
