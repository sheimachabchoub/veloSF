# VéloSF — Sprint 1

Application web de location de vélos en libre-service pour **CycloSfaxcity** (région de Sfax).
Projet Scrum ISET Sfax. Le Sprint 1 livre le socle : parc administrable (stations, vélos, fournisseurs, techniciens) et accès sécurisé par rôle, avec gestion du profil.

| ID | User story | Points |
|----|------------|--------|
| VS-05 | S'authentifier (redirection par rôle, 403, déconnexion) | 5 |
| VS-01 | Gérer une station | 5 |
| VS-02 | Gérer un vélo (compteur de vélos des stations) | 5 |
| VS-03 | Gérer un fournisseur (recherche, suppression contrôlée) | 3 |
| VS-04 | Gérer un technicien (filtre, activation / désactivation) | 3 |
| VS-06 | Consulter et modifier mon profil | 3 |

## Stack

PHP 8.2+ · Symfony 7.4 (Twig, Doctrine ORM, Security, Form, Validator) · MySQL 8 / MariaDB 10.11 (XAMPP, phpMyAdmin) · AssetMapper + Stimulus · PHPUnit 13 · DoctrineFixturesBundle · DAMADoctrineTestBundle.

## Installation

```powershell
composer install
```

Créer `.env.local` (non versionné) avec la connexion à la base. Exemple pour un XAMPP local (root sans mot de passe) :

```dotenv
DATABASE_URL="mysql://root:@127.0.0.1:3306/velosf?serverVersion=10.11.16-MariaDB&charset=utf8mb4"
```

> Avec MySQL 8, remplacer `serverVersion` par la version réelle (ex. `8.0.36`).

Puis créer la base, appliquer la migration et charger les données de test :

```powershell
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate -n
php bin/console doctrine:fixtures:load -n
symfony serve
```

Sans Symfony CLI : `php -S 127.0.0.1:8000 -t public`. L'application est alors sur http://127.0.0.1:8000.

## Comptes de test

Mot de passe commun : **velosf2026** (données de test uniquement).

| E-mail | Rôle | Espace après connexion |
|--------|------|------------------------|
| responsable@velosf.tn | Responsable | `/responsable` (tableau de bord) |
| technicien@velosf.tn | Technicien (TEC-01, Freinage) | `/technicien` |
| specialiste@velosf.tn | Technicien spécialiste (TEC-02, Freins et chaîne) | `/technicien` |
| abonne@velosf.tn | Abonné | `/abonne` |
| desactive@velosf.tn | Technicien **désactivé** (TEC-03) | connexion refusée |

Données chargées : 3 stations (Centre-ville, ISET Sfax, Route de Tunis), 3 vélos (VS-1042, VS-1048, VS-2001), 2 fournisseurs dont CycloMed SARL lié à une acquisition (VS-1042).

## Routes et sécurité

| Route | Accès |
|-------|-------|
| `/login`, `/logout` (POST + jeton CSRF) | public |
| `/responsable`, `/responsable/stations`, `/responsable/velos`, `/responsable/fournisseurs`, `/responsable/techniciens` | `ROLE_RESPONSABLE` |
| `/technicien` | `ROLE_TECHNICIEN` (le spécialiste en hérite) |
| `/abonne` | `ROLE_ABONNE` |
| `/profil` | `IS_AUTHENTICATED_FULLY` |

- Mots de passe hachés (hasher Symfony `auto`), jamais stockés en clair.
- Les identifiants faux, un compte inconnu et un compte désactivé affichent tous le même message : « Adresse e-mail ou mot de passe incorrect. »
- Les tentatives de connexion sont limitées (`login_throttling` : 5 par minute).
- CSRF sur tous les formulaires, la connexion, la déconnexion et les suppressions.
- En-têtes de sécurité, dont une CSP avec nonce.
- Un compte désactivé pendant sa session est déconnecté à la requête suivante.

## Lancer les tests

Les tests utilisent la base **velosf_test** : `DATABASE_URL` de `.env.test`, avec le suffixe `_test` ajouté automatiquement.
`tests/bootstrap.php` recrée cette base à chaque lancement (drop, create, migrations, fixtures). Chaque test est ensuite annulé par une transaction.

```powershell
php bin/phpunit
php bin/console doctrine:schema:validate
```

Pour relancer plus vite sans recréer la base :

```powershell
$env:VELOSF_TEST_SANS_RESET='1'; php bin/phpunit; Remove-Item Env:VELOSF_TEST_SANS_RESET
```

Résultat à la fin du sprint : **80 tests, 349 assertions, tous verts** (18 unitaires, 62 fonctionnels).

### Les 8 scénarios du rapport (section 17)

| Scénario | Story | Test |
|----------|-------|------|
| E-mail et mot de passe corrects → espace du rôle | VS-05 | `AuthentificationTest::testConnexionReussieRedirigeVersLEspaceDuRole` (4 rôles) |
| Mot de passe faux ou compte inconnu → refus, message clair | VS-05 | `AuthentificationTest::testMotDePasseFauxRefuse`, `testCompteInconnuRefuse` |
| Technicien qui ouvre `/responsable/stations` → 403 | VS-05 | `StationTest::testTechnicienSurLesStationsRecoitUne403` |
| Profil modifié avec un e-mail déjà utilisé → refus + message | VS-06 | `ProfilTest::testEmailDejaUtiliseRefuse` |
| Station avec champs vides → enregistrement refusé | VS-01 | `StationTest::testStationAvecChampsVidesRefusee` |
| Vélo avec un numéro de série existant → non créé, message | VS-02 | `VeloTest::testNumeroDeSerieExistantRefuse` |
| Suppression d'un fournisseur lié à des acquisitions → refus expliqué | VS-03 | `FournisseurTest::testSuppressionFournisseurAvecAcquisitionsRefusee` |
| Technicien désactivé qui se connecte → refus | VS-04 | `AuthentificationTest::testTechnicienDesactiveRefuse` |

Tests unitaires : `getRoles()` (`UtilisateurTest`), mise à jour de `nombreVelosPresents` (`StationNombreVelosTest`) et validation de la station (`StationValidationTest`).

## Règles métier et emplacement dans le code

| Règle | Où | Preuve |
|-------|----|--------|
| Adresse de station obligatoire et unique, `nombre_velos_presents >= 0` | `Station` (Validator) + `CHECK chk_station_nombre_velos` (migration) | `StationTest`, `StationValidationTest` |
| Compteur de vélos mis à jour à l'ajout, au déplacement et à la suppression | `Station::ajouterVelo()` / `retirerVelo()` / `majNombreVelos()`, appelés par `VeloService` | `StationNombreVelosTest`, `VeloTest` |
| Numéro de série unique (« Numéro de série déjà utilisé ») | `VeloRepository::existe()`, `VeloService::ajouterVelo()`, `UniqueEntity` | `VeloTest` |
| Pas de doublon de fournisseur | `Fournisseur` (`UniqueEntity` + index unique) | `FournisseurTest::testDoublonRefuse` |
| Fournisseur avec acquisitions non supprimable | `FournisseurService::supprimerFournisseur()` | `FournisseurTest` |
| Vélo acquis non supprimable (traçabilité) | `VeloService::supprimerVelo()` | `FournisseurTest::testSuppressionVeloAcquisRefusee` |
| Spécialité obligatoire pour un technicien spécialiste | `Technicien::validerRegles()` (`Assert\Callback`) | `TechnicienTest` |
| Compte désactivé : connexion impossible | `UserChecker`, `Utilisateur::isEqualTo()` | `AuthentificationTest`, `TechnicienTest` |
| Rôle calculé depuis la catégorie | `Utilisateur::getRoles()`, `role_hierarchy` | `UtilisateurTest` |

## Choix et limites du Sprint 1

- Le nombre de vélos d'une station compte **tous** les vélos qui y sont rattachés, quel que soit leur état. Il est calculé automatiquement et n'est pas saisi à la main.
- Le numéro de série est la clé primaire : il n'est plus modifiable après la création.
- Supprimer une station détache ses vélos (`ON DELETE SET NULL`), après une confirmation.
- Les acquisitions n'ont pas d'écran : la table sert uniquement à la règle de suppression de VS-03.
- Les techniciens ne se suppriment pas (hors périmètre de VS-04) : ils sont désactivés.
- Les espaces `/technicien` et `/abonne` sont de simples pages d'accueil. Les occasionnels n'ont pas encore d'espace : ils arrivent sur `/profil`.
- La table `messenger_messages` est créée par `symfony/doctrine-messenger` (paquet du squelette webapp). Elle n'est pas utilisée au Sprint 1.

Les anomalies trouvées et corrigées pendant le sprint sont dans [ANOMALIES.md](ANOMALIES.md).
