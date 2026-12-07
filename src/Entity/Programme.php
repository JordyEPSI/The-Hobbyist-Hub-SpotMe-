<?php

namespace App\Entity;

use App\Repository\ProgrammeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ProgrammeRepository::class)]
#[UniqueEntity(fields: ['slug'], message: 'Un programme porte déjà ce nom.')]
class Programme
{
    // Libellé affiché => valeur enregistrée (aussi utilisé pour la difficulté d'un exercice)
    public const NIVEAUX = [
        'Débutant' => 'debutant',
        'Intermédiaire' => 'intermediaire',
        'Avancé' => 'avance',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $titre = null;

    // Calculé à partir du titre par GestionProgrammes, après la validation
    #[ORM\Column(length: 120, unique: true)]
    #[Assert\Length(max: 120)]
    private ?string $slug = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 5000)]
    private ?string $description = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\Length(max: 50)]
    private ?string $objectif = null;

    #[ORM\Column(length: 30, nullable: true)]
    #[Assert\Length(max: 30)]
    private ?string $niveau = null;

    #[ORM\Column]
    #[Assert\NotNull]
    private ?bool $estPublic = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateCreation = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $dateModification = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Utilisateur $utilisateur = null;

    /**
     * @var Collection<int, Utilisateur>
     */
    #[ORM\ManyToMany(targetEntity: Utilisateur::class)]
    #[ORM\JoinTable(name: 'favori')]
    private Collection $favorisUtilisateurs;

    /**
     * @var Collection<int, JourProgramme>
     */
    #[ORM\OneToMany(targetEntity: JourProgramme::class, mappedBy: 'programme', orphanRemoval: true)]
    private Collection $jourProgrammes;

    /**
     * @var Collection<int, Noter>
     */
    #[ORM\OneToMany(targetEntity: Noter::class, mappedBy: 'programme', orphanRemoval: true)]
    private Collection $notes;

    /**
     * @var Collection<int, Commentaire>
     */
    #[ORM\OneToMany(targetEntity: Commentaire::class, mappedBy: 'programme', orphanRemoval: true)]
    #[ORM\OrderBy(['dateCreation' => 'DESC'])]
    private Collection $commentaires;

    // Un nouveau programme est public par défaut et daté de maintenant
    public function __construct()
    {
        $this->favorisUtilisateurs = new ArrayCollection();
        $this->jourProgrammes = new ArrayCollection();
        $this->notes = new ArrayCollection();
        $this->commentaires = new ArrayCollection();
        $this->estPublic = true;
        $this->dateCreation = new \DateTimeImmutable();
    }

    // Getters et setters
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): static
    {
        $this->titre = $titre;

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

    public function getObjectif(): ?string
    {
        return $this->objectif;
    }

    public function setObjectif(?string $objectif): static
    {
        $this->objectif = $objectif;

        return $this;
    }

    public function getNiveau(): ?string
    {
        return $this->niveau;
    }

    public function setNiveau(?string $niveau): static
    {
        $this->niveau = $niveau;

        return $this;
    }

    // Retourne le libellé du niveau (Débutant...), ou la valeur brute si elle est inconnue
    public function getNiveauLibelle(): ?string
    {
        $libelle = array_search($this->niveau, self::NIVEAUX, true);
        if ($libelle === false) {
            return $this->niveau;
        }

        return $libelle;
    }

    public function isEstPublic(): ?bool
    {
        return $this->estPublic;
    }

    public function setEstPublic(bool $estPublic): static
    {
        $this->estPublic = $estPublic;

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

    public function getDateModification(): ?\DateTime
    {
        return $this->dateModification;
    }

    public function setDateModification(?\DateTime $dateModification): static
    {
        $this->dateModification = $dateModification;

        return $this;
    }

    public function getUtilisateur(): ?Utilisateur
    {
        return $this->utilisateur;
    }

    public function setUtilisateur(?Utilisateur $utilisateur): static
    {
        $this->utilisateur = $utilisateur;

        return $this;
    }

    /**
     * @return Collection<int, Utilisateur>
     */
    public function getFavorisUtilisateurs(): Collection
    {
        return $this->favorisUtilisateurs;
    }

    // Ajoute l'élément et le relie de l'autre côté de la relation
    public function addFavorisUtilisateur(Utilisateur $favorisUtilisateur): static
    {
        if (!$this->favorisUtilisateurs->contains($favorisUtilisateur)) {
            $this->favorisUtilisateurs->add($favorisUtilisateur);
        }

        return $this;
    }

    // Retire l'élément et supprime le lien de l'autre côté
    public function removeFavorisUtilisateur(Utilisateur $favorisUtilisateur): static
    {
        $this->favorisUtilisateurs->removeElement($favorisUtilisateur);

        return $this;
    }

    /**
     * @return Collection<int, JourProgramme>
     */
    public function getJourProgrammes(): Collection
    {
        return $this->jourProgrammes;
    }

    // Ajoute l'élément et le relie de l'autre côté de la relation
    public function addJourProgramme(JourProgramme $jourProgramme): static
    {
        if (!$this->jourProgrammes->contains($jourProgramme)) {
            $this->jourProgrammes->add($jourProgramme);
            $jourProgramme->setProgramme($this);
        }

        return $this;
    }

    // Retire l'élément et supprime le lien de l'autre côté
    public function removeJourProgramme(JourProgramme $jourProgramme): static
    {
        if ($this->jourProgrammes->removeElement($jourProgramme)) {
            if ($jourProgramme->getProgramme() === $this) {
                $jourProgramme->setProgramme(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Noter>
     */
    public function getNotes(): Collection
    {
        return $this->notes;
    }

    // Ajoute l'élément et le relie de l'autre côté de la relation
    public function addNote(Noter $note): static
    {
        if (!$this->notes->contains($note)) {
            $this->notes->add($note);
            $note->setProgramme($this);
        }

        return $this;
    }

    // Retire l'élément et supprime le lien de l'autre côté
    public function removeNote(Noter $note): static
    {
        if ($this->notes->removeElement($note)) {
            if ($note->getProgramme() === $this) {
                $note->setProgramme(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Commentaire>
     */
    public function getCommentaires(): Collection
    {
        return $this->commentaires;
    }

    // Ajoute l'élément et le relie de l'autre côté de la relation
    public function addCommentaire(Commentaire $commentaire): static
    {
        if (!$this->commentaires->contains($commentaire)) {
            $this->commentaires->add($commentaire);
            $commentaire->setProgramme($this);
        }

        return $this;
    }

    // Retire l'élément et supprime le lien de l'autre côté
    public function removeCommentaire(Commentaire $commentaire): static
    {
        if ($this->commentaires->removeElement($commentaire)) {
            if ($commentaire->getProgramme() === $this) {
                $commentaire->setProgramme(null);
            }
        }

        return $this;
    }

    // Moyenne des notes sur 5, arrondie à 0,1 (null si aucune note)
    public function getNoteMoyenne(): ?float
    {
        if ($this->notes->isEmpty()) {
            return null;
        }

        $total = 0;
        foreach ($this->notes as $note) {
            $total += $note->getNote();
        }

        return round($total / count($this->notes), 1);
    }

    // Texte affiché quand l'objet est utilisé comme une chaîne (listes déroulantes, back-office)
    public function __toString(): string
    {
        return $this->titre ?? '';
    }
}
