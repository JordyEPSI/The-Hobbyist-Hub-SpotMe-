<?php

namespace App\Repository;

use App\Entity\Programme;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Programme>
 */
class ProgrammeRepository extends ServiceEntityRepository
{
    // Indique à Doctrine que ce repository gère l'entité Programme
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Programme::class);
    }

    // Programmes publics, du plus récent au plus ancien
    public function findPublics(): array
    {
        return $this->createQueryBuilder('p')
            ->addSelect('u', 'j', 'n')
            ->join('p.utilisateur', 'u')
            ->leftJoin('p.jourProgrammes', 'j')
            ->leftJoin('p.notes', 'n')
            ->where('p.estPublic = true')
            ->orderBy('p.dateCreation', 'DESC')
            ->getQuery()
            ->getResult();
    }

    // Programmes d'un membre avec leurs jours, du plus récent au plus ancien
    public function findDeUtilisateur(Utilisateur $utilisateur): array
    {
        return $this->createQueryBuilder('p')
            ->addSelect('j')
            ->leftJoin('p.jourProgrammes', 'j')
            ->where('p.utilisateur = :utilisateur')
            ->setParameter('utilisateur', $utilisateur)
            ->orderBy('p.dateCreation', 'DESC')
            ->getQuery()
            ->getResult();
    }

    // Tous les programmes avec leur auteur, du plus récent au plus ancien (page de modération)
    public function findTousAvecAuteur(): array
    {
        return $this->createQueryBuilder('p')
            ->addSelect('u')
            ->join('p.utilisateur', 'u')
            ->orderBy('p.dateCreation', 'DESC')
            ->getQuery()
            ->getResult();
    }

    // Un programme avec ses jours et ses exercices dans l'ordre
    public function findUnAvecDetails(string $slug): ?Programme
    {
        return $this->createQueryBuilder('p')
            ->addSelect('u', 'j', 'ep', 'e')
            ->join('p.utilisateur', 'u')
            ->leftJoin('p.jourProgrammes', 'j')
            ->leftJoin('j.exerciceProgrammes', 'ep')
            ->leftJoin('ep.exercice', 'e')
            ->where('p.slug = :slug')
            ->setParameter('slug', $slug)
            ->orderBy('j.position', 'ASC')
            ->addOrderBy('ep.position', 'ASC')
            ->getQuery()
            ->getOneOrNullResult();
    }
}
