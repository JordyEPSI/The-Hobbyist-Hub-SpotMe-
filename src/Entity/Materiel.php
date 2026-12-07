<?php

namespace App\Entity;

use App\Repository\MaterielRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: MaterielRepository::class)]
#[UniqueEntity(fields: ['slug'], message: 'Ce matériel existe déjà.')]
class Materiel
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 50)]
    private ?string $nom = null;

    #[ORM\Column(length: 60, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 60)]
    private ?string $slug = null;

    /**
     * @var Collection<int, Exercice>
     */
    #[ORM\OneToMany(targetEntity: Exercice::class, mappedBy: 'materiel')]
    private Collection $exercices;

    // Prépare les listes vides des relations
    public function __construct()
    {
        $this->exercices = new ArrayCollection();
    }

    // Getters et setters
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    /**
     * @return Collection<int, Exercice>
     */
    public function getExercices(): Collection
    {
        return $this->exercices;
    }

    // Ajoute l'élément et le relie de l'autre côté de la relation
    public function addExercice(Exercice $exercice): static
    {
        if (!$this->exercices->contains($exercice)) {
            $this->exercices->add($exercice);
            $exercice->setMateriel($this);
        }

        return $this;
    }

    // Retire l'élément et supprime le lien de l'autre côté
    public function removeExercice(Exercice $exercice): static
    {
        if ($this->exercices->removeElement($exercice) && $exercice->getMateriel() === $this) {
            $exercice->setMateriel(null);
        }

        return $this;
    }

    // Texte affiché quand l'objet est utilisé comme une chaîne (listes déroulantes, back-office)
    public function __toString(): string
    {
        return $this->nom ?? '';
    }
}
