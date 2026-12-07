<?php

namespace App\Tests\Controller\Admin;

use App\Entity\Utilisateur;
use App\Tests\FabriqueDeDonnees;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class UtilisateurAdminTest extends WebTestCase
{
    use FabriqueDeDonnees;

    private KernelBrowser $client;

    // Avant chaque test : prépare le client et une base vide
    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->viderLaBase();
    }

    // Remplit et envoie le formulaire de création de compte du back-office
    private function creerCompte(string $pseudo, string $role): void
    {
        $this->client->request('GET', '/admin/utilisateurs/nouveau');
        $this->client->submitForm('Créer le compte', [
            'creation_compte[pseudo]' => $pseudo,
            'creation_compte[email]' => $pseudo.'@exemple.fr',
            'creation_compte[motDePasseClair][first]' => 'motdepasse123',
            'creation_compte[motDePasseClair][second]' => 'motdepasse123',
            'creation_compte[role]' => $role,
        ]);
    }

    // Vérifie qu'un admin peut créer un compte membre
    public function testUnAdminCreeUnMembre(): void
    {
        $this->client->loginUser($this->creerUtilisateur('admin', true));

        $this->creerCompte('lucas', 'membre');

        self::assertResponseRedirects('/admin/utilisateurs');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.flash-succes', 'Compte de lucas créé.');

        $membre = $this->em->getRepository(Utilisateur::class)->findOneBy(['pseudo' => 'lucas']);
        self::assertSame(['ROLE_USER'], $membre->getRoles());
        self::assertNotSame('motdepasse123', $membre->getPassword());
    }

    // Vérifie qu'un admin peut créer un autre administrateur
    public function testUnAdminCreeUnAutreAdmin(): void
    {
        $this->client->loginUser($this->creerUtilisateur('admin', true));

        $this->creerCompte('chef', 'admin');

        $nouveau = $this->em->getRepository(Utilisateur::class)->findOneBy(['pseudo' => 'chef']);
        self::assertTrue($nouveau->isAdmin());
    }

    // Vérifie qu'on ne peut pas créer deux comptes avec le même pseudo
    public function testPseudoDejaPrisRefuse(): void
    {
        $this->client->loginUser($this->creerUtilisateur('admin', true));

        $this->creerCompte('admin', 'membre');

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Ce pseudo est déjà pris.');
    }

    // Vérifie qu'un simple membre n'a pas accès à la création de comptes
    public function testUnMembreNePeutPasCreerDeCompte(): void
    {
        $this->client->loginUser($this->creerUtilisateur('membre'));

        $this->client->request('GET', '/admin/utilisateurs/nouveau');

        self::assertResponseStatusCodeSame(403);
    }
}
