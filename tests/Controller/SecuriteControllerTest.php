<?php

namespace App\Tests\Controller;

use App\Entity\JourProgramme;
use App\Entity\Mensuration;
use App\Entity\Programme;
use App\Entity\Seance;
use App\Entity\Utilisateur;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class SecuriteControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    // Avant chaque test : prépare le client et supprime tous les comptes
    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        // Base de test vide au début de chaque test
        $this->em->createQuery('DELETE FROM '.Utilisateur::class)->execute();
    }

    // Crée un compte avec un mot de passe haché
    private function creerUtilisateur(string $email, string $pseudo, bool $admin = false): Utilisateur
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $utilisateur = (new Utilisateur())->setEmail($email)->setPseudo($pseudo);
        $utilisateur->setMotDePasse($hasher->hashPassword($utilisateur, 'motdepasse123'));
        if ($admin) {
            $utilisateur->setRoles(['ROLE_ADMIN']);
        }

        $this->em->persist($utilisateur);
        $this->em->flush();

        return $utilisateur;
    }

    // Vérifie que la page de connexion s'affiche
    public function testPageConnexionAccessible(): void
    {
        $this->client->request('GET', '/connexion');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Connexion');
    }

    // Vérifie que l'inscription crée un compte avec un mot de passe haché
    public function testInscriptionCreeUnCompteAvecMotDePasseHache(): void
    {
        $this->client->request('GET', '/inscription');
        $this->client->submitForm("S'inscrire", [
            'inscription[pseudo]' => 'jordy_lift',
            'inscription[email]' => 'Jordy@Exemple.fr',
            'inscription[motDePasseClair][first]' => 'motdepasse123',
            'inscription[motDePasseClair][second]' => 'motdepasse123',
        ]);

        self::assertResponseRedirects('/connexion');

        $utilisateur = static::getContainer()->get(UtilisateurRepository::class)->findOneBy(['pseudo' => 'jordy_lift']);
        self::assertNotNull($utilisateur);
        self::assertSame('jordy@exemple.fr', $utilisateur->getEmail(), 'L\'email est enregistré en minuscules');
        self::assertNotSame('motdepasse123', $utilisateur->getPassword(), 'Le mot de passe ne doit pas être stocké en clair');
        self::assertSame(['ROLE_USER'], $utilisateur->getRoles());
    }

    // Vérifie qu'on ne peut pas s'inscrire avec un email déjà utilisé
    public function testInscriptionRefuseUnEmailDejaUtilise(): void
    {
        $this->creerUtilisateur('deja@exemple.fr', 'deja');

        $this->client->request('GET', '/inscription');
        $this->client->submitForm("S'inscrire", [
            'inscription[pseudo]' => 'nouveau',
            'inscription[email]' => 'deja@exemple.fr',
            'inscription[motDePasseClair][first]' => 'motdepasse123',
            'inscription[motDePasseClair][second]' => 'motdepasse123',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Un compte existe déjà avec cet email.');
    }

    // Vérifie que les deux mots de passe doivent être identiques
    public function testInscriptionRefuseDesMotsDePasseDifferents(): void
    {
        $this->client->request('GET', '/inscription');
        $this->client->submitForm("S'inscrire", [
            'inscription[pseudo]' => 'nouveau',
            'inscription[email]' => 'nouveau@exemple.fr',
            'inscription[motDePasseClair][first]' => 'motdepasse123',
            'inscription[motDePasseClair][second]' => 'autrechose123',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Les deux mots de passe ne correspondent pas.');
    }

    // Vérifie qu'on peut se connecter avec le formulaire
    public function testConnexionAvecLeFormulaire(): void
    {
        $this->creerUtilisateur('membre@exemple.fr', 'membre');

        $this->client->request('GET', '/connexion');
        $this->client->submitForm('Se connecter', [
            'email' => 'membre@exemple.fr',
            'mot_de_passe' => 'motdepasse123',
        ]);

        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.nav-pseudo', 'membre');
    }

    // Vérifie qu'un mauvais mot de passe est refusé
    public function testConnexionRefuseUnMauvaisMotDePasse(): void
    {
        $this->creerUtilisateur('membre@exemple.fr', 'membre');

        $this->client->request('GET', '/connexion');
        $this->client->submitForm('Se connecter', [
            'email' => 'membre@exemple.fr',
            'mot_de_passe' => 'mauvais',
        ]);

        self::assertResponseRedirects('/connexion');
        $this->client->followRedirect();
        self::assertSelectorExists('.flash-erreur');
    }

    // Vérifie qu'un visiteur qui ouvre le back-office est renvoyé vers la connexion
    public function testAdminRedirigeUnVisiteurVersLaConnexion(): void
    {
        $this->client->request('GET', '/admin');

        self::assertResponseRedirects('/connexion');
    }

    // Vérifie qu'un simple membre n'a pas accès au back-office
    public function testAdminInterditAUnMembre(): void
    {
        $this->client->loginUser($this->creerUtilisateur('membre@exemple.fr', 'membre'));
        $this->client->request('GET', '/admin');

        self::assertResponseStatusCodeSame(403);
    }

    // Vérifie qu'un administrateur accède au back-office
    public function testAdminAccessibleAUnAdministrateur(): void
    {
        $this->client->loginUser($this->creerUtilisateur('admin@exemple.fr', 'admin', true));

        $this->client->request('GET', '/admin');
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/admin/utilisateurs');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('table', 'admin@exemple.fr');
    }

    // Vérifie qu'un admin peut donner le rôle administrateur à un membre
    public function testAdminPeutPromouvoirUnMembre(): void
    {
        $this->client->loginUser($this->creerUtilisateur('admin@exemple.fr', 'admin', true));
        $membre = $this->creerUtilisateur('membre@exemple.fr', 'membre');

        $this->client->request('GET', '/admin/utilisateurs');
        $this->client->submitForm('Passer admin');

        self::assertResponseRedirects('/admin/utilisateurs');
        $this->em->clear();
        self::assertTrue($this->em->find(Utilisateur::class, $membre->getId())->isAdmin());
    }

    // Vérifie que le message d'erreur de connexion est en français
    public function testMessageDErreurDeConnexionEnFrancais(): void
    {
        $this->creerUtilisateur('membre@exemple.fr', 'membre');

        $this->client->request('GET', '/connexion');
        $this->client->submitForm('Se connecter', ['email' => 'membre@exemple.fr', 'mot_de_passe' => 'mauvais']);
        $this->client->followRedirect();

        self::assertSelectorTextContains('.flash-erreur', 'Identifiants invalides.');
    }

    // Vérifie que le bouton de déconnexion fonctionne
    public function testDeconnexionAvecLeBouton(): void
    {
        $this->client->loginUser($this->creerUtilisateur('membre@exemple.fr', 'membre'));

        $this->client->request('GET', '/');
        $this->client->submitForm('Déconnexion');

        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.nav', 'Connexion');
    }

    // Vérifie qu'un simple lien ne suffit pas pour déconnecter (protection CSRF)
    public function testDeconnexionRefuseeParUnSimpleLien(): void
    {
        $this->client->loginUser($this->creerUtilisateur('membre@exemple.fr', 'membre'));
        $this->client->request('GET', '/deconnexion');

        self::assertResponseStatusCodeSame(405);
    }

    // Vérifie qu'un admin peut supprimer un membre qui a des programmes et des séances
    public function testAdminPeutSupprimerUnMembreQuiADesDonnees(): void
    {
        $this->client->loginUser($this->creerUtilisateur('admin@exemple.fr', 'admin', true));
        $membre = $this->creerUtilisateur('membre@exemple.fr', 'membre');

        $programme = (new Programme())->setTitre('PPL')->setSlug('ppl')->setEstPublic(true)
            ->setDateCreation(new \DateTimeImmutable())->setUtilisateur($membre);
        $jour = (new JourProgramme())->setNom('Push')->setPosition(0)->setProgramme($programme);
        $seance = (new Seance())->setDateSeance(new \DateTimeImmutable())->setUtilisateur($membre)->setJourProgramme($jour);
        $mensuration = (new Mensuration())->setDateMesure(new \DateTimeImmutable())->setPoidsKg('80')->setUtilisateur($membre);
        foreach ([$programme, $jour, $seance, $mensuration] as $entite) {
            $this->em->persist($entite);
        }
        $this->em->flush();
        $idProgramme = $programme->getId();

        $this->client->request('GET', '/admin/utilisateurs');
        $this->client->submitForm('Supprimer');

        self::assertResponseRedirects('/admin/utilisateurs');
        $this->em->clear();
        self::assertNull($this->em->find(Utilisateur::class, $membre->getId()));
        self::assertNull($this->em->find(Programme::class, $idProgramme), 'Les programmes du membre sont supprimés avec lui');
    }

    // Vérifie qu'une action admin est refusée sans jeton CSRF
    public function testActionAdminRefuseeSansJetonCsrf(): void
    {
        $this->client->loginUser($this->creerUtilisateur('admin@exemple.fr', 'admin', true));
        $membre = $this->creerUtilisateur('membre@exemple.fr', 'membre');

        $this->client->request('POST', '/admin/utilisateurs/'.$membre->getId().'/supprimer', ['_token' => 'faux']);

        $this->em->clear();
        self::assertNotNull($this->em->find(Utilisateur::class, $membre->getId()), 'Le compte ne doit pas être supprimé');
    }
}
