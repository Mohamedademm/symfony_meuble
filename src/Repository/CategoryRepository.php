<?php

namespace App\Repository;

use App\Entity\Category;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class CategoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Category::class);
    }

    public function findAllWithCount(): array
    {
        return $this->createQueryBuilder('c')
            ->select('c AS category', 'COUNT(m.id) AS total')
            ->leftJoin('c.meubles', 'm')
            ->groupBy('c.id')
            ->orderBy('c.nomCategory', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
