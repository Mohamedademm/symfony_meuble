<?php

namespace App\Repository;

use App\Entity\Category;
use App\Entity\Meuble;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Meuble> */
class MeubleRepository extends ServiceEntityRepository
{
    public const PER_PAGE = 9;

    private const SORTS = [
        'nom' => ['m.nomM', 'ASC'],
        'prix_asc' => ['m.prix', 'ASC'],
        'prix_desc' => ['m.prix', 'DESC'],
        'recent' => ['m.sinceAt', 'DESC'],
    ];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Meuble::class);
    }

    /**
     * Recherche paginée : nom (contient), catégorie, tri en liste blanche.
     *
     * @return array{items: list<Meuble>, total: int, pages: int, page: int}
     */
    public function search(?string $q, ?Category $category, string $sort, int $page): array
    {
        $page = max(1, $page);
        [$field, $dir] = self::SORTS[$sort] ?? self::SORTS['nom'];

        $qb = $this->createQueryBuilder('m')->addSelect('c')->join('m.category', 'c');

        if ($q !== null && trim($q) !== '') {
            $like = '%' . addcslashes(mb_strtolower(trim($q)), '%_\\') . '%';
            $qb->andWhere('LOWER(m.nomM) LIKE :q')->setParameter('q', $like);
        }
        if ($category !== null) {
            $qb->andWhere('m.category = :cat')->setParameter('cat', $category);
        }

        $qb->orderBy($field, $dir)->addOrderBy('m.id', 'ASC')
            ->setFirstResult(($page - 1) * self::PER_PAGE)
            ->setMaxResults(self::PER_PAGE);

        $paginator = new Paginator($qb);
        $total = count($paginator);

        return [
            'items' => iterator_to_array($paginator, false),
            'total' => $total,
            'pages' => max(1, (int) ceil($total / self::PER_PAGE)),
            'page' => $page,
        ];
    }

    /** @return array{count: int, avg: float|null} */
    public function stats(): array
    {
        $row = $this->createQueryBuilder('m')
            ->select('COUNT(m.id) AS cnt', 'AVG(m.prix) AS moy')
            ->getQuery()->getSingleResult();

        return ['count' => (int) $row['cnt'], 'avg' => $row['moy'] !== null ? (float) $row['moy'] : null];
    }
}
