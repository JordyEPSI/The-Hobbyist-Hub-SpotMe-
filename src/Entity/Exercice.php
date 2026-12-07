<?php

namespace App\Entity;

use App\Repository\ExerciceRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ExerciceRepository::class)]
#[UniqueEntity(fields: ['slug'], message: 'Un exercice porte déjà ce nom.')]
#[UniqueEntity(fields: ['idWger'], message: 'Cet exercice wger est déjà importé.')]
class Exercice
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $nom = null;

    // Calculé à partir du nom par CatalogueExercices, après la validation
    #[ORM\Column(length: 120, unique: true)]
    #[Assert\Length(max: 120)]
    private ?string $slug = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    // Adresse https, ou image déjà copiée sur le serveur (/images/exercices/...)
    #[Assert\Regex(pattern: '#^(https://|/images/exercices/)[^\s"<>]+$#', message: 'Donne une adresse qui commence par https://')]
    private ?string $image = null;

    #[ORM\Column(length: 30, nullable: true)]
    #[Assert\Length(max: 30)]
    private ?string $difficulte = null;

    #[ORM\Column(nullable: true, unique: true)]
    #[Assert\Positive]
    private ?int $idWger = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateCreation = null;

    // UTILISER (1,1) : un exercice utilise un seul matériel
    #[ORM\ManyToOne(inversedBy: 'exercices')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Choisis un matériel.')]
    private ?Materiel $materiel = null;

    /**
     * @var Collection<int, Cibler>
     */
    #[ORM\OneToMany(targetEntity: Cibler::class, mappedBy: 'exercice', orphanRemoval: true)]
    private Collection $ciblers;

    /**
     * @var Collection<int, ExerciceProgramme>
     */
    #[ORM\OneToMany(targetEntity: ExerciceProgramme::class, mappedBy: 'exercice', fetch: 'EXTRA_LAZY')]
    private Collection $exerciceProgrammes;

    /**
     * @var Collection<int, Serie>
     */
    #[ORM\OneToMany(targetEntity: Serie::class, mappedBy: 'exercice', fetch: 'EXTRA_LAZY')]
    private Collection $series;

    // Prépare les listes vides des relations et date la création
    public function __construct()
    {
        $this->ciblers = new ArrayCollection();
        $this->exerciceProgrammes = new ArrayCollection();
        $this->series = new ArrayCollection();
        $this->dateCreation = new \DateTimeImmutable();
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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): static
    {
        $this->image = $image;

        return $this;
    }

    public function getDifficulte(): ?string
    {
        return $this->difficulte;
    }

    public function setDifficulte(?string $difficulte): static
    {
        $this->difficulte = $difficulte;

        return $this;
    }

    // Retourne le libellé de la difficulté (Débutant...), ou la valeur brute si elle est inconnue
    public function getDifficulteLibelle(): ?string
    {
        $libelle = array_search($this->difficulte, Programme::NIVEAUX, true);
        if ($libelle === false) {
            return $this->difficulte;
        }

        return $libelle;
    }

    public function getIdWger(): ?int
    {
        return $this->idWger;
    }

    public function setIdWger(?int $idWger): static
    {
        $this->idWger = $idWger;

        return $this;
    }

    public function getDateCreation(): ?\DateTimeImmutable
    {
        return $this->dateCreation;
    }

    public function setDateCreation(\DateTimeImmutable $dateCreation): static
    {
        $this->dateCreation = $dateCreation;

        return $this;
    }

    public function getMateriel(): ?Materiel
    {
        return $this->materiel;
    }

    public function setMateriel(?Materiel $materiel): static
    {
        $this->materiel = $materiel;

        return $this;
    }

    /**
     * @return Collection<int, Cibler>
     */
    public function getCiblers(): Collection
    {
        return $this->ciblers;
    }

    // Ajoute l'élément et le relie de l'autre côté de la relation
    public function addCibler(Cibler $cibler): static
    {
        if (!$this->ciblers->contains($cibler)) {
            $this->ciblers->add($cibler);
            $cibler->setExercice($this);
        }

        return $this;
    }

    // Retire l'élément et supprime le lien de l'autre côté
    public function removeCibler(Cibler $cibler): static
    {
        if ($this->ciblers->removeElement($cibler)) {
            if ($cibler->getExercice() === $this) {
                $cibler->setExercice(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, ExerciceProgramme>
     */
    public function getExerciceProgrammes(): Collection
    {
        return $this->exerciceProgrammes;
    }

    // Ajoute l'élément et le relie de l'autre côté de la relation
    public function addExerciceProgramme(ExerciceProgramme $exerciceProgramme): static
    {
        if (!$this->exerciceProgrammes->contains($exerciceProgramme)) {
            $this->exerciceProgrammes->add($exerciceProgramme);
            $exerciceProgramme->setExercice($this);
        }

        return $this;
    }

    // Retire l'élément et supprime le lien de l'autre côté
    public function removeExerciceProgramme(ExerciceProgramme $exerciceProgramme): static
    {
        if ($this->exerciceProgrammes->removeElement($exerciceProgramme)) {
            if ($exerciceProgramme->getExercice() === $this) {
                $exerciceProgramme->setExercice(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Serie>
     */
    public function getSeries(): Collection
    {
        return $this->series;
    }

    // Ajoute l'élément et le relie de l'autre côté de la relation
    public function addSeries(Serie $series): static
    {
        if (!$this->series->contains($series)) {
            $this->series->add($series);
            $series->setExercice($this);
        }

        return $this;
    }

    // Retire l'élément et supprime le lien de l'autre côté
    public function removeSeries(Serie $series): static
    {
        if ($this->series->removeElement($series)) {
            if ($series->getExercice() === $this) {
                $series->setExercice(null);
            }
        }

        return $this;
    }

    // Vérifie si l'exercice sert dans une séance ou un programme (count() fait un simple COUNT en base)
    public function estUtilise(): bool
    {
        return count($this->series) > 0 || count($this->exerciceProgrammes) > 0;
    }

    // Retourne les groupes musculaires principaux de l'exercice
    public function getMusclesPrincipaux(): array
    {
        return $this->muscles(true);
    }

    // Retourne les groupes musculaires secondaires de l'exercice
    public function getMusclesSecondaires(): array
    {
        return $this->muscles(false);
    }

    // Retourne les groupes musculaires principaux ou secondaires
    private function muscles(bool $principal): array
    {
        $groupes = [];
        foreach ($this->ciblers as $cibler) {
            if ($cibler->isEstPrincipal() === $principal) {
                $groupes[] = $cibler->getGroupeMusculaire();
            }
        }

        return $groupes;
    }

    // Texte affiché quand l'objet est utilisé comme une chaîne (listes déroulantes, back-office)
    public function __toString(): string
    {
        return $this->nom ?? '';
    }
}
