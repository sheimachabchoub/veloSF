<?php

namespace App\Tests\Functional;

use App\Entity\Technicien;
use App\Enum\CategorieUtilisateur;
use App\Repository\TechnicienRepository;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * VS-04 · Gérer un technicien.
 */
class TechnicienTest extends VeloSFWebTestCase
{
    private function idTechnicien(string $email): int
    {
        return $this->utilisateur($email)->getId();
    }

    public function testListeDesTechniciens(): void
    {
        $this->connecter('responsable@velosf.tn');
        $this->client->request('GET', '/responsable/techniciens');

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(3, 'article.technicien');
        self::assertAnySelectorTextContains('article.technicien .badge', 'Désactivé');
        self::assertAnySelectorTextContains('article.technicien .badge', 'Actif');
    }

    public function testFiltreParSpecialite(): void
    {
        $this->connecter('responsable@velosf.tn');

        $this->client->request('GET', '/responsable/techniciens?categorie=TECHNICIEN_SPECIALISTE');
        self::assertSelectorCount(1, 'article.technicien');
        self::assertSelectorTextContains('article.technicien', 'Amir Jaziri');

        $this->client->request('GET', '/responsable/techniciens?categorie=TECHNICIEN');
        self::assertSelectorCount(2, 'article.technicien');
    }

    public function testCreerUnTechnicienQuiPeutSeConnecter(): void
    {
        $this->connecter('responsable@velosf.tn');
        $crawler = $this->client->request('GET', '/responsable/techniciens/ajouter');
        self::assertInputValueSame('technicien[identifiant]', 'TEC-04');

        $this->client->submit($crawler->selectButton('Créer le compte')->form([
            'technicien[identite]' => 'Ali Trabelsi',
            'technicien[email]' => 'ali.trabelsi@velosf.tn',
            'technicien[telephone]' => '+216 20 000 111',
            'technicien[categorie]' => 'TECHNICIEN',
            'technicien[specialite]' => '',
            'technicien[identifiant]' => 'TEC-04',
            'technicien[motDePasse]' => 'motdepasse2026',
        ]));
        self::assertResponseRedirects('/responsable/techniciens');

        $technicien = static::getContainer()->get(TechnicienRepository::class)->findOneBy(['identifiant' => 'TEC-04']);
        self::assertNotNull($technicien);
        self::assertSame(CategorieUtilisateur::TECHNICIEN, $technicien->getUtilisateur()->getCategorie());
        self::assertNotSame('motdepasse2026', $technicien->getUtilisateur()->getMotDePasse());

        // Le nouveau compte peut se connecter et arrive dans l'espace technicien.
        $this->client->request('GET', '/'); // garde la session
        $this->client->getCookieJar()->clear();
        $this->soumettreConnexion('ali.trabelsi@velosf.tn', 'motdepasse2026');
        self::assertResponseRedirects('/technicien');
    }

    public function testSpecialisteSansSpecialiteRefuse(): void
    {
        $this->connecter('responsable@velosf.tn');
        $crawler = $this->client->request('GET', '/responsable/techniciens/ajouter');
        $this->client->submit($crawler->selectButton('Créer le compte')->form([
            'technicien[identite]' => 'Sami Spécialiste',
            'technicien[email]' => 'sami@velosf.tn',
            'technicien[categorie]' => 'TECHNICIEN_SPECIALISTE',
            'technicien[specialite]' => '   ',
            'technicien[identifiant]' => 'TEC-05',
            'technicien[motDePasse]' => 'motdepasse2026',
        ]));

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Un technicien spécialiste doit obligatoirement avoir une spécialité.');
        self::assertNull(static::getContainer()->get(TechnicienRepository::class)->findOneBy(['identifiant' => 'TEC-05']));
    }

    public function testChampsObligatoiresEtEmailDejaUtilise(): void
    {
        $this->connecter('responsable@velosf.tn');
        $crawler = $this->client->request('GET', '/responsable/techniciens/ajouter');
        $this->client->submit($crawler->selectButton('Créer le compte')->form([
            'technicien[identite]' => '',
            'technicien[email]' => 'specialiste@velosf.tn',
            'technicien[categorie]' => 'TECHNICIEN',
            'technicien[identifiant]' => 'TEC-01',
            'technicien[motDePasse]' => '',
        ]));

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Le nom et prénom est obligatoire.');
        self::assertSelectorTextContains('body', 'Cette adresse e-mail est déjà utilisée.');
        self::assertSelectorTextContains('body', 'Cet identifiant est déjà attribué à un autre technicien.');
        self::assertSelectorTextContains('body', 'Le mot de passe initial est obligatoire.');
    }

    public function testModifierUnTechnicienEnSpecialiste(): void
    {
        $this->connecter('responsable@velosf.tn');
        $id = $this->idTechnicien('technicien@velosf.tn');

        $crawler = $this->client->request('GET', "/responsable/techniciens/$id/modifier");
        $this->client->submit($crawler->selectButton('Enregistrer')->form([
            'technicien[categorie]' => 'TECHNICIEN_SPECIALISTE',
            'technicien[specialite]' => 'Freinage hydraulique',
        ]));

        self::assertResponseRedirects('/responsable/techniciens');
        $this->em()->clear();
        $technicien = static::getContainer()->get(TechnicienRepository::class)->find($id);
        self::assertTrue($technicien->estSpecialiste());
        self::assertSame('Freinage hydraulique', $technicien->getSpecialite());
    }

    public function testDesactiverPuisReactiverUnCompte(): void
    {
        $this->connecter('responsable@velosf.tn');
        $id = $this->idTechnicien('technicien@velosf.tn');

        $crawler = $this->client->request('GET', '/responsable/techniciens');
        $this->client->submit($crawler->filter("form[action='/responsable/techniciens/$id/activation']")->form());
        self::assertResponseRedirects('/responsable/techniciens');
        $this->em()->clear();
        self::assertFalse($this->utilisateur('technicien@velosf.tn')->isActif());

        $crawler = $this->client->request('GET', '/responsable/techniciens');
        $this->client->submit($crawler->filter("form[action='/responsable/techniciens/$id/activation']")->form());
        $this->em()->clear();
        self::assertTrue($this->utilisateur('technicien@velosf.tn')->isActif());
    }

    public function testUnCompteDesactivePendantSaSessionEstDeconnecte(): void
    {
        $this->connecter('technicien@velosf.tn');
        $this->client->request('GET', '/technicien');
        self::assertResponseIsSuccessful();

        $technicien = $this->utilisateur('technicien@velosf.tn');
        $technicien->setActif(false);
        $this->em()->flush();

        $this->client->request('GET', '/technicien');
        self::assertResponseRedirects('/login');
    }

    public function testRegleSpecialiteObligatoireAuNiveauDuValidateur(): void
    {
        $technicien = (new Technicien())->setIdentifiant('TEC-99');
        $technicien->getUtilisateur()
            ->setIdentite('Test')->setEmail('test@velosf.tn')
            ->setCategorie(CategorieUtilisateur::TECHNICIEN_SPECIALISTE);

        $violations = static::getContainer()->get(ValidatorInterface::class)->validate($technicien);
        $messages = array_map(fn ($v) => $v->getMessage(), iterator_to_array($violations));
        self::assertContains('Un technicien spécialiste doit obligatoirement avoir une spécialité.', $messages);

        $technicien->setSpecialite('Freins');
        $violations = static::getContainer()->get(ValidatorInterface::class)->validate($technicien);
        self::assertCount(0, $violations);
    }
}
