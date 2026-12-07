<?php

namespace App\Repository;

use App\Entity\Noter;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Noter>
 */
class NoterRepository extends ServiceEntityRepository
{
    // Indique à Doctrine que ce repository gère l'entité Noter
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Noter::class);
    }
}
