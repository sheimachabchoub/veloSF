<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261211165106 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Sprint 1 : utilisateur, technicien, station, velo, fournisseur, acquisition (annexe A)';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE acquisition (id INT AUTO_INCREMENT NOT NULL, date_acquisition DATE NOT NULL, fournisseur_id INT NOT NULL, velo_numero_serie VARCHAR(30) NOT NULL, UNIQUE INDEX UNIQ_2FEB9033C4BF93AD (velo_numero_serie), INDEX IDX_2FEB9033670C757F (fournisseur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE fournisseur (id INT AUTO_INCREMENT NOT NULL, informations VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_369ECA326F966489 (informations), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE station (id INT AUTO_INCREMENT NOT NULL, adresse VARCHAR(255) NOT NULL, nombre_velos_presents INT DEFAULT 0 NOT NULL, UNIQUE INDEX UNIQ_9F39F8B1C35F0816 (adresse), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE technicien (identifiant VARCHAR(30) NOT NULL, specialite VARCHAR(80) DEFAULT NULL, utilisateur_id INT NOT NULL, UNIQUE INDEX UNIQ_96282C4CC90409EC (identifiant), PRIMARY KEY (utilisateur_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE utilisateur (id INT AUTO_INCREMENT NOT NULL, identite VARCHAR(150) NOT NULL, email VARCHAR(180) NOT NULL, mot_de_passe VARCHAR(255) NOT NULL, telephone VARCHAR(20) DEFAULT NULL, adresse VARCHAR(200) DEFAULT NULL, actif TINYINT DEFAULT 1 NOT NULL, categorie ENUM(\'ABONNE\', \'OCCASIONNEL\', \'RESPONSABLE\', \'TECHNICIEN\', \'TECHNICIEN_SPECIALISTE\') NOT NULL, UNIQUE INDEX UNIQ_1D1C63B3E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE velo (numero_serie VARCHAR(30) NOT NULL, couleur VARCHAR(40) NOT NULL, type VARCHAR(60) NOT NULL, etat ENUM(\'DISPONIBLE\', \'LOUE\', \'A_REPARER\', \'HORS_SERVICE\') DEFAULT \'DISPONIBLE\' NOT NULL, station_id INT DEFAULT NULL, INDEX IDX_354971F521BDB235 (station_id), PRIMARY KEY (numero_serie)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE acquisition ADD CONSTRAINT FK_2FEB9033670C757F FOREIGN KEY (fournisseur_id) REFERENCES fournisseur (id)');
        $this->addSql('ALTER TABLE acquisition ADD CONSTRAINT FK_2FEB9033C4BF93AD FOREIGN KEY (velo_numero_serie) REFERENCES velo (numero_serie)');
        $this->addSql('ALTER TABLE technicien ADD CONSTRAINT FK_96282C4CFB88E14F FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE velo ADD CONSTRAINT FK_354971F521BDB235 FOREIGN KEY (station_id) REFERENCES station (id) ON DELETE SET NULL');
        // VS-01 : le nombre de vélos présents ne peut jamais être négatif (non géré par l'ORM).
        $this->addSql('ALTER TABLE station ADD CONSTRAINT chk_station_nombre_velos CHECK (nombre_velos_presents >= 0)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE station DROP CONSTRAINT chk_station_nombre_velos');
        $this->addSql('ALTER TABLE acquisition DROP FOREIGN KEY FK_2FEB9033670C757F');
        $this->addSql('ALTER TABLE acquisition DROP FOREIGN KEY FK_2FEB9033C4BF93AD');
        $this->addSql('ALTER TABLE technicien DROP FOREIGN KEY FK_96282C4CFB88E14F');
        $this->addSql('ALTER TABLE velo DROP FOREIGN KEY FK_354971F521BDB235');
        $this->addSql('DROP TABLE acquisition');
        $this->addSql('DROP TABLE fournisseur');
        $this->addSql('DROP TABLE station');
        $this->addSql('DROP TABLE technicien');
        $this->addSql('DROP TABLE utilisateur');
        $this->addSql('DROP TABLE velo');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
