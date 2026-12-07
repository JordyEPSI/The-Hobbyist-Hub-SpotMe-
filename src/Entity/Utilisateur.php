<?php

namespace App\Entity;

use App\Repository\UtilisateurRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UtilisateurRepository::class)]
#[UniqueEntity(fields: ['email'], message: 'Un compte existe déjà avec cet email.')]
#[UniqueEntity(fields: ['pseudo'], message: 'Ce pseudo est déjà pris.')]
class Utilisateur implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    private ?string $email = null;

    /** @var list<string> */
    #[ORM\Column]
    private array $roles = [];

    /** Mot de passe haché (jamais en clair). */
    #[ORM\Column]
    private ?string $motDePasse = null;

    #[ORM\Column(length: 50, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Length(min: 3, max: 50)]
    #[Assert\Regex(pattern: '/^[a-zA-Z0-9_-]+$/', message: 'Lettres, chiffres, tirets et underscores uniquement.')]
    private ?string $pseudo = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $avatar = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 1000)]
    private ?string $bio = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateInscription = null;

    // Un nouveau compte est daté de maintenant
    public function __construct()
    {
        $this->dateInscription = new \DateTimeImmutable();
    }

    // Getters et setters
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    // Enregistre l'email en minuscules et sans espaces autour
    public function setEmail(string $email): static
    {
        $this->email = mb_strtolower(trim($email));

        return $this;
    }

    // Retourne l'identifiant de connexion (l'email)
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    // Retourne les rôles du compte : tout le monde a au moins ROLE_USER
    /** @return list<string> */
    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';

        return array_values(array_unique($roles));
    }

    // Modifie la liste des rôles
    /** @param list<string> $roles */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    // Donne ou retire le rôle administrateur
    public function setAdmin(bool $admin): static
    {
        if ($admin) {
            $this->roles = ['ROLE_ADMIN'];
        } else {
            $this->roles = [];
        }

        return $this;
    }

    // Vérifie si le compte a le rôle administrateur
    public function isAdmin(): bool
    {
        return in_array('ROLE_ADMIN', $this->roles, true);
    }

    // Retourne le mot de passe haché (utilisé par Symfony à la connexion)
    public function getPassword(): ?string
    {
        return $this->motDePasse;
    }

    // Enregistre le mot de passe déjà haché (jamais en clair)
    public function setMotDePasse(string $motDePasseHache): static
    {
        $this->motDePasse = $motDePasseHache;

        return $this;
    }

    public function getPseudo(): ?string
    {
        return $this->pseudo;
    }

    // Enregistre le pseudo sans espaces autour
    public function setPseudo(string $pseudo): static
    {
        $this->pseudo = trim($pseudo);

        return $this;
    }

    public function getAvatar(): ?string
    {
        return $this->avatar;
    }

    public function setAvatar(?string $avatar): static
    {
        $this->avatar = $avatar;

        return $this;
    }

    public function getBio(): ?string
    {
        return $this->bio;
    }

    public function setBio(?string $bio): static
    {
        $this->bio = $bio;

        return $this;
    }

    public function getDateInscription(): ?\DateTimeImmutable
    {
        return $this->dateInscription;
    }

    /** Ne stocke pas le hash complet en session : seul un condensé sert à détecter un changement de mot de passe. */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0".self::class."\0motDePasse"] = hash('crc32c', (string) $this->motDePasse);

        return $data;
    }
}
