<?php

namespace App\Repository;

use App\Entity\Cibler;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Cibler>
 */
class CiblerRepository extends ServiceEntityRepository
{
    // Indique à Doctrine que ce repository gère l'entité Cibler
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Cibler::class);
    }
}
