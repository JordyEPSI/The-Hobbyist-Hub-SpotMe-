<?php

namespace App\Repository;

use App\Entity\JourProgramme;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<JourProgramme>
 */
class JourProgrammeRepository extends ServiceEntityRepository
{
    // Indique à Doctrine que ce repository gère l'entité JourProgramme
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, JourProgramme::class);
    }
}
