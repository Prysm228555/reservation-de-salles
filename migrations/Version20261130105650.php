<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261130105650 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE equipement (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(255) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE reservation (id INT AUTO_INCREMENT NOT NULL, date_reservation DATE NOT NULL, creneau VARCHAR(255) NOT NULL, statut VARCHAR(255) NOT NULL, salle_id_id INT DEFAULT NULL, salarie_id_id INT DEFAULT NULL, INDEX IDX_42C8495592419D3E (salle_id_id), INDEX IDX_42C849555397FDF7 (salarie_id_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE salarie (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(255) NOT NULL, prenom VARCHAR(255) NOT NULL, email VARCHAR(255) NOT NULL, password VARCHAR(255) NOT NULL, role VARCHAR(255) NOT NULL, actif TINYINT NOT NULL, site_id_id INT NOT NULL, UNIQUE INDEX UNIQ_828E3A1AE7927C74 (email), INDEX IDX_828E3A1ABB1E4E52 (site_id_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE salle (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(255) NOT NULL, etage INT NOT NULL, capacite INT NOT NULL, site_id_id INT NOT NULL, INDEX IDX_4E977E5CBB1E4E52 (site_id_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE salle_equipement (id INT AUTO_INCREMENT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE salle_equipement_salle (salle_equipement_id INT NOT NULL, salle_id INT NOT NULL, INDEX IDX_FA4DF428FEAA3C8C (salle_equipement_id), INDEX IDX_FA4DF428DC304035 (salle_id), PRIMARY KEY (salle_equipement_id, salle_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE salle_equipement_equipement (salle_equipement_id INT NOT NULL, equipement_id INT NOT NULL, INDEX IDX_36B50DF9FEAA3C8C (salle_equipement_id), INDEX IDX_36B50DF9806F0F5C (equipement_id), PRIMARY KEY (salle_equipement_id, equipement_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE site (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(255) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C8495592419D3E FOREIGN KEY (salle_id_id) REFERENCES salle (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C849555397FDF7 FOREIGN KEY (salarie_id_id) REFERENCES salarie (id)');
        $this->addSql('ALTER TABLE salarie ADD CONSTRAINT FK_828E3A1ABB1E4E52 FOREIGN KEY (site_id_id) REFERENCES site (id)');
        $this->addSql('ALTER TABLE salle ADD CONSTRAINT FK_4E977E5CBB1E4E52 FOREIGN KEY (site_id_id) REFERENCES site (id)');
        $this->addSql('ALTER TABLE salle_equipement_salle ADD CONSTRAINT FK_FA4DF428FEAA3C8C FOREIGN KEY (salle_equipement_id) REFERENCES salle_equipement (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE salle_equipement_salle ADD CONSTRAINT FK_FA4DF428DC304035 FOREIGN KEY (salle_id) REFERENCES salle (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE salle_equipement_equipement ADD CONSTRAINT FK_36B50DF9FEAA3C8C FOREIGN KEY (salle_equipement_id) REFERENCES salle_equipement (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE salle_equipement_equipement ADD CONSTRAINT FK_36B50DF9806F0F5C FOREIGN KEY (equipement_id) REFERENCES equipement (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C8495592419D3E');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C849555397FDF7');
        $this->addSql('ALTER TABLE salarie DROP FOREIGN KEY FK_828E3A1ABB1E4E52');
        $this->addSql('ALTER TABLE salle DROP FOREIGN KEY FK_4E977E5CBB1E4E52');
        $this->addSql('ALTER TABLE salle_equipement_salle DROP FOREIGN KEY FK_FA4DF428FEAA3C8C');
        $this->addSql('ALTER TABLE salle_equipement_salle DROP FOREIGN KEY FK_FA4DF428DC304035');
        $this->addSql('ALTER TABLE salle_equipement_equipement DROP FOREIGN KEY FK_36B50DF9FEAA3C8C');
        $this->addSql('ALTER TABLE salle_equipement_equipement DROP FOREIGN KEY FK_36B50DF9806F0F5C');
        $this->addSql('DROP TABLE equipement');
        $this->addSql('DROP TABLE reservation');
        $this->addSql('DROP TABLE salarie');
        $this->addSql('DROP TABLE salle');
        $this->addSql('DROP TABLE salle_equipement');
        $this->addSql('DROP TABLE salle_equipement_salle');
        $this->addSql('DROP TABLE salle_equipement_equipement');
        $this->addSql('DROP TABLE site');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
