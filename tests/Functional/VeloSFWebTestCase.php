<?php

namespace App\Tests\Functional;

use App\Entity\Utilisateur;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Outils communs aux tests fonctionnels (base velosf_test chargée avec les fixtures).
 */
abstract class VeloSFWebTestCase extends WebTestCase
{
    protected const MOT_DE_PASSE = 'velosf2026';

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    protected function utilisateur(string $email): Utilisateur
    {
        $utilisateur = static::getContainer()->get(UtilisateurRepository::class)->trouverParEmail($email);
        self::assertNotNull($utilisateur, "Compte de fixture absent : $email");

        return $utilisateur;
    }

    /** Connexion directe (sans passer par le formulaire). */
    protected function connecter(string $email): Utilisateur
    {
        $utilisateur = $this->utilisateur($email);
        $this->client->loginUser($utilisateur);

        return $utilisateur;
    }

    /** Connexion en remplissant le vrai formulaire /login. */
    protected function soumettreConnexion(string $email, string $motDePasse): void
    {
        $crawler = $this->client->request('GET', '/login');
        $formulaire = $crawler->selectButton('Se connecter')->form([
            'email' => $email,
            'password' => $motDePasse,
        ]);
        $this->client->submit($formulaire);
    }

    protected function em(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }
}
