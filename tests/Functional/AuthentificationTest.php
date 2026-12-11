<?php

namespace App\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * VS-05 · S'authentifier.
 */
class AuthentificationTest extends VeloSFWebTestCase
{
    public static function comptesEtEspaces(): iterable
    {
        yield 'responsable' => ['responsable@velosf.tn', '/responsable', 'Tableau responsable'];
        yield 'technicien' => ['technicien@velosf.tn', '/technicien', 'Espace technicien'];
        yield 'technicien spécialiste' => ['specialiste@velosf.tn', '/technicien', 'Espace technicien'];
        yield 'abonné' => ['abonne@velosf.tn', '/abonne', 'Espace abonné'];
    }

    /** Scénario : e-mail et mot de passe corrects → redirection vers l'espace du rôle. */
    #[DataProvider('comptesEtEspaces')]
    public function testConnexionReussieRedirigeVersLEspaceDuRole(string $email, string $espace, string $titre): void
    {
        $this->soumettreConnexion($email, self::MOT_DE_PASSE);

        self::assertResponseRedirects($espace);
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', $titre);
    }

    public function testLeMotDePasseEstStockeHache(): void
    {
        $utilisateur = $this->utilisateur('responsable@velosf.tn');

        self::assertNotSame(self::MOT_DE_PASSE, $utilisateur->getMotDePasse());
        self::assertMatchesRegularExpression('/^\$(2y|argon2id?)\$/', (string) $utilisateur->getMotDePasse());
    }

    /** Scénario : mot de passe faux → connexion refusée, message clair. */
    public function testMotDePasseFauxRefuse(): void
    {
        $this->soumettreConnexion('responsable@velosf.tn', 'mauvais-mot-de-passe');

        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alerte--erreur', 'Adresse e-mail ou mot de passe incorrect.');
        self::assertInputValueSame('email', 'responsable@velosf.tn');
    }

    /** Scénario : compte inconnu → même message (on ne révèle pas si le compte existe). */
    public function testCompteInconnuRefuse(): void
    {
        $this->soumettreConnexion('inconnu@velosf.tn', self::MOT_DE_PASSE);

        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alerte--erreur', 'Adresse e-mail ou mot de passe incorrect.');
    }

    public function testChampsVidesRefuses(): void
    {
        $this->soumettreConnexion('', '');

        $this->client->followRedirect();
        self::assertSelectorTextContains('.alerte--erreur', 'Adresse e-mail ou mot de passe incorrect.');
    }

    /** Scénario VS-04 : un technicien désactivé ne peut pas se connecter. */
    public function testTechnicienDesactiveRefuse(): void
    {
        $this->soumettreConnexion('desactive@velosf.tn', self::MOT_DE_PASSE);

        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alerte--erreur', 'Adresse e-mail ou mot de passe incorrect.');

        // Il n'a pas accès à son espace.
        $this->client->request('GET', '/technicien');
        self::assertResponseRedirects('/login');
    }

    public function testJetonCsrfInvalideRefuse(): void
    {
        $this->client->request('POST', '/login', [
            'email' => 'responsable@velosf.tn',
            'password' => self::MOT_DE_PASSE,
            '_csrf_token' => 'faux-jeton',
        ]);

        self::assertResponseRedirects('/login');
        $this->client->request('GET', '/responsable');
        self::assertResponseRedirects('/login');
    }

    public function testPageProtegeeRedirigeUnVisiteurVersLaConnexion(): void
    {
        $this->client->request('GET', '/responsable');

        self::assertResponseRedirects('/login');
    }

    /** Scénario : un acteur qui ouvre la page d'un autre rôle reçoit une 403. */
    public function testTechnicienSurEspaceResponsableRecoitUne403(): void
    {
        $this->connecter('technicien@velosf.tn');
        $this->client->request('GET', '/responsable');

        self::assertResponseStatusCodeSame(403);
    }

    public function testAbonneSurEspaceTechnicienRecoitUne403(): void
    {
        $this->connecter('abonne@velosf.tn');
        $this->client->request('GET', '/technicien');

        self::assertResponseStatusCodeSame(403);
    }

    public function testResponsableSurEspaceAbonneRecoitUne403(): void
    {
        $this->connecter('responsable@velosf.tn');
        $this->client->request('GET', '/abonne');

        self::assertResponseStatusCodeSame(403);
    }

    public function testDeconnexionEnPostAvecJeton(): void
    {
        $this->connecter('abonne@velosf.tn');
        $crawler = $this->client->request('GET', '/abonne');
        self::assertResponseIsSuccessful();

        $this->client->submit($crawler->selectButton('Déconnexion')->form());
        self::assertResponseRedirects('/login');

        $this->client->request('GET', '/abonne');
        self::assertResponseRedirects('/login');
    }

    public function testUnLienGetSansJetonNeDeconnectePas(): void
    {
        $this->connecter('abonne@velosf.tn');
        $this->client->request('GET', '/logout');
        self::assertFalse($this->client->getResponse()->isSuccessful());

        // Toujours connecté : la déconnexion exige un POST avec jeton CSRF.
        $this->client->request('GET', '/abonne');
        self::assertResponseIsSuccessful();
    }

    public function testEnTetesDeSecurite(): void
    {
        $this->client->request('GET', '/login');

        self::assertResponseHasHeader('Content-Security-Policy');
        self::assertResponseHeaderSame('X-Frame-Options', 'DENY');
    }

    /** Anomalie A-02 : un module « data: » dans l'importmap était bloqué par la CSP. */
    public function testImportmapCompatibleAvecLaCsp(): void
    {
        $crawler = $this->client->request('GET', '/login');
        $csp = (string) $this->client->getResponse()->headers->get('Content-Security-Policy');

        self::assertStringNotContainsString('data:application/javascript', $crawler->filter('script[type=importmap]')->text());
        preg_match("/'nonce-([^']+)'/", $csp, $nonce);
        self::assertSame($nonce[1], $crawler->filter('script[type=importmap]')->attr('nonce'));
        self::assertSelectorExists('link[rel=stylesheet][href*="styles/app"]');
    }
}
