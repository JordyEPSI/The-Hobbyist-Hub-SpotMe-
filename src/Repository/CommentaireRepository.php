<?php

namespace App\Repository;

use App\Entity\Commentaire;
use App\Entity\Programme;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Commentaire>
 */
class CommentaireRepository extends ServiceEntityRepository
{
    // Indique à Doctrine que ce repository gère l'entité Commentaire
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Commentaire::class);
    }

    // Commentaires non masqués d'un programme, avec leur auteur (évite une requête par pseudo)
    public function findVisiblesPour(Programme $programme): array
    {
        return $this->createQueryBuilder('c')
            ->addSelect('u')
            ->join('c.utilisateur', 'u')
            ->where('c.programme = :programme')
            ->andWhere('c.estMasque = false')
            ->setParameter('programme', $programme)
            ->orderBy('c.dateCreation', 'DESC')
            ->getQuery()
            ->getResult();
    }

    // Tous les commentaires avec leur auteur et leur programme, en une seule requête (page de modération)
    public function findTousAvecDetails(): array
    {
        return $this->createQueryBuilder('c')
            ->addSelect('u', 'p')
            ->join('c.utilisateur', 'u')
            ->join('c.programme', 'p')
            ->orderBy('c.dateCreation', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
