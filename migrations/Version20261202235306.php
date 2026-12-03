<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202235306 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();
        $hasOldPivot = $schemaManager->tablesExist(['salle_equipement_salle', 'salle_equipement_equipement']);
        $associations = [];

        if ($hasOldPivot) {
            $associations = $this->connection->fetchAllAssociative(
                'SELECT DISTINCT ses.salle_id, see.equipement_id
                 FROM salle_equipement_salle ses
                 INNER JOIN salle_equipement_equipement see
                   ON ses.salle_equipement_id = see.salle_equipement_id'
            );

            $this->addSql('ALTER TABLE salle_equipement_equipement DROP FOREIGN KEY `FK_36B50DF9806F0F5C`');
            $this->addSql('ALTER TABLE salle_equipement_equipement DROP FOREIGN KEY `FK_36B50DF9FEAA3C8C`');
            $this->addSql('ALTER TABLE salle_equipement_salle DROP FOREIGN KEY `FK_FA4DF428DC304035`');
            $this->addSql('ALTER TABLE salle_equipement_salle DROP FOREIGN KEY `FK_FA4DF428FEAA3C8C`');
            $this->addSql('DROP TABLE salle_equipement_equipement');
            $this->addSql('DROP TABLE salle_equipement_salle');
        }

        $this->addSql('DROP TABLE salle_equipement');
        $this->addSql('CREATE TABLE salle_equipement (salle_id INT NOT NULL, equipement_id INT NOT NULL, INDEX IDX_D338336BDC304035 (salle_id), INDEX IDX_D338336B806F0F5C (equipement_id), PRIMARY KEY (salle_id, equipement_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE salle_equipement ADD CONSTRAINT FK_D338336BDC304035 FOREIGN KEY (salle_id) REFERENCES salle (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE salle_equipement ADD CONSTRAINT FK_D338336B806F0F5C FOREIGN KEY (equipement_id) REFERENCES equipement (id) ON DELETE CASCADE');

        foreach ($associations as $association) {
            $this->connection->insert('salle_equipement', [
                'salle_id' => $association['salle_id'],
                'equipement_id' => $association['equipement_id'],
            ]);
        }
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE salle_equipement_equipement (salle_equipement_id INT NOT NULL, equipement_id INT NOT NULL, INDEX IDX_36B50DF9806F0F5C (equipement_id), INDEX IDX_36B50DF9FEAA3C8C (salle_equipement_id), PRIMARY KEY (salle_equipement_id, equipement_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_0900_ai_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE salle_equipement_salle (salle_equipement_id INT NOT NULL, salle_id INT NOT NULL, INDEX IDX_FA4DF428DC304035 (salle_id), INDEX IDX_FA4DF428FEAA3C8C (salle_equipement_id), PRIMARY KEY (salle_equipement_id, salle_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_0900_ai_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE salle_equipement_equipement ADD CONSTRAINT `FK_36B50DF9806F0F5C` FOREIGN KEY (equipement_id) REFERENCES equipement (id) ON UPDATE NO ACTION ON DELETE CASCADE');
        $this->addSql('ALTER TABLE salle_equipement_equipement ADD CONSTRAINT `FK_36B50DF9FEAA3C8C` FOREIGN KEY (salle_equipement_id) REFERENCES salle_equipement (id) ON UPDATE NO ACTION ON DELETE CASCADE');
        $this->addSql('ALTER TABLE salle_equipement_salle ADD CONSTRAINT `FK_FA4DF428DC304035` FOREIGN KEY (salle_id) REFERENCES salle (id) ON UPDATE NO ACTION ON DELETE CASCADE');
        $this->addSql('ALTER TABLE salle_equipement_salle ADD CONSTRAINT `FK_FA4DF428FEAA3C8C` FOREIGN KEY (salle_equipement_id) REFERENCES salle_equipement (id) ON UPDATE NO ACTION ON DELETE CASCADE');
        $this->addSql('ALTER TABLE salle_equipement DROP FOREIGN KEY FK_D338336BDC304035');
        $this->addSql('ALTER TABLE salle_equipement DROP FOREIGN KEY FK_D338336B806F0F5C');
        $this->addSql('DROP INDEX IDX_D338336BDC304035 ON salle_equipement');
        $this->addSql('DROP INDEX IDX_D338336B806F0F5C ON salle_equipement');
        $this->addSql('ALTER TABLE salle_equipement ADD id INT AUTO_INCREMENT NOT NULL, DROP salle_id, DROP equipement_id, DROP PRIMARY KEY, ADD PRIMARY KEY (id)');
    }
}
