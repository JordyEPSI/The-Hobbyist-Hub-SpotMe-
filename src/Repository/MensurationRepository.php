<?php

namespace App\Repository;

use App\Entity\Mensuration;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Mensuration>
 */
class MensurationRepository extends ServiceEntityRepository
{
    // Indique à Doctrine que ce repository gère l'entité Mensuration
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Mensuration::class);
    }
}
