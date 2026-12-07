<?php

namespace App\Repository;

use App\Entity\ExerciceProgramme;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ExerciceProgramme>
 */
class ExerciceProgrammeRepository extends ServiceEntityRepository
{
    // Indique à Doctrine que ce repository gère l'entité ExerciceProgramme
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ExerciceProgramme::class);
    }
}
