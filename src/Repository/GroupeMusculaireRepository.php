<?php

namespace App\Repository;

use App\Entity\GroupeMusculaire;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<GroupeMusculaire>
 */
class GroupeMusculaireRepository extends ServiceEntityRepository
{
    // Indique à Doctrine que ce repository gère l'entité GroupeMusculaire
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GroupeMusculaire::class);
    }
}
