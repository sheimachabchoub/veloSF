<?php

namespace App\Tests\Functional;

use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * VS-06 · Consulter et modifier mon profil.
 */
class ProfilTest extends VeloSFWebTestCase
{
    private function soumettreProfil(array $valeurs): void
    {
        $crawler = $this->client->request('GET', '/profil');
        $this->client->submit($crawler->selectButton('Enregistrer')->form($valeurs));
    }

    public function testProfilReserveAuxUtilisateursConnectes(): void
    {
        $this->client->request('GET', '/profil');

        self::assertResponseRedirects('/login');
    }

    public function testChaqueRolePeutOuvrirSonProfil(): void
    {
        foreach (['responsable@velosf.tn', 'technicien@velosf.tn', 'specialiste@velosf.tn', 'abonne@velosf.tn'] as $email) {
            $this->connecter($email);
            $this->client->request('GET', '/profil');
            self::assertResponseIsSuccessful();
            self::assertSelectorTextContains('.profil-email', $email);
        }
    }

    public function testModifierSesInformationsEtGarderLeMotDePasse(): void
    {
        $avant = $this->connecter('abonne@velosf.tn')->getMotDePasse();

        $this->soumettreProfil([
            'profil[identite]' => 'Sarra Ben Ali',
            'profil[telephone]' => '+216 98 765 432',
            'profil[adresse]' => 'Route de Gremda km 3, Sfax',
            'profil[nouveauMotDePasse][first]' => '',
            'profil[nouveauMotDePasse][second]' => '',
        ]);

        self::assertResponseRedirects('/profil');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alerte--succes', 'Votre profil a été mis à jour.');
        // Visible après rechargement.
        self::assertInputValueSame('profil[identite]', 'Sarra Ben Ali');
        self::assertInputValueSame('profil[adresse]', 'Route de Gremda km 3, Sfax');

        $this->em()->clear();
        $apres = $this->utilisateur('abonne@velosf.tn');
        self::assertSame('+216 98 765 432', $apres->getTelephone());
        self::assertSame($avant, $apres->getMotDePasse(), 'Champ vide = mot de passe inchangé');
    }

    public function testChangerSonMotDePasse(): void
    {
        $this->connecter('abonne@velosf.tn');
        $this->soumettreProfil([
            'profil[nouveauMotDePasse][first]' => 'nouveau-secret-2026',
            'profil[nouveauMotDePasse][second]' => 'nouveau-secret-2026',
        ]);
        self::assertResponseRedirects('/profil');

        // Toujours connecté après le changement.
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();

        $this->em()->clear();
        $utilisateur = $this->utilisateur('abonne@velosf.tn');
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        self::assertTrue($hasher->isPasswordValid($utilisateur, 'nouveau-secret-2026'));
        self::assertFalse($hasher->isPasswordValid($utilisateur, self::MOT_DE_PASSE));
    }

    public function testMotDePasseTropCourtOuDifferentRefuse(): void
    {
        $this->connecter('abonne@velosf.tn');
        $this->soumettreProfil([
            'profil[nouveauMotDePasse][first]' => 'court',
            'profil[nouveauMotDePasse][second]' => 'court',
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Le mot de passe doit contenir au moins 8 caractères.');

        $this->soumettreProfil([
            'profil[nouveauMotDePasse][first]' => 'nouveau-secret-2026',
            'profil[nouveauMotDePasse][second]' => 'autre-secret-2026',
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Les deux mots de passe ne correspondent pas.');
    }

    /** Scénario : profil modifié avec un e-mail déjà utilisé → refus + message. */
    public function testEmailDejaUtiliseRefuse(): void
    {
        $this->connecter('abonne@velosf.tn');
        $this->soumettreProfil(['profil[email]' => 'responsable@velosf.tn']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.champ__erreurs', 'Cette adresse e-mail est déjà utilisée.');

        // Rien n'a changé en base et l'utilisateur reste connecté avec son compte.
        $this->em()->clear();
        self::assertNotNull($this->utilisateur('abonne@velosf.tn'));
        $this->client->request('GET', '/abonne');
        self::assertResponseIsSuccessful();
    }

    public function testChampsObligatoiresEtFormats(): void
    {
        $this->connecter('abonne@velosf.tn');
        $this->soumettreProfil([
            'profil[identite]' => '',
            'profil[email]' => 'pas-un-email',
            'profil[telephone]' => 'abc',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Le nom et prénom est obligatoire.');
        self::assertSelectorTextContains('body', "n'est pas valide");
        self::assertSelectorTextContains('body', 'Le téléphone doit contenir au moins 8 chiffres');
    }

    public function testChangerSonEmailPermetDeSeReconnecterAvec(): void
    {
        $this->connecter('abonne@velosf.tn');
        $this->soumettreProfil(['profil[email]' => 'sarra@velosf.tn']);
        self::assertResponseRedirects('/profil');

        // Toujours connecté à la requête suivante.
        $this->client->request('GET', '/abonne');
        self::assertResponseIsSuccessful();

        $this->client->getCookieJar()->clear();
        $this->soumettreConnexion('sarra@velosf.tn', self::MOT_DE_PASSE);
        self::assertResponseRedirects('/abonne');
    }
}
