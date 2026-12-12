<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add reservation policy settings and reservation audit history.';
    }

    public function up(Schema $schema): void
    {
        $newSchema = new Schema();
        $settings = $newSchema->createTable('reservation_settings');
        $settings->addColumn('id', 'smallint');
        $settings->addColumn('allowed_days', 'json');
        $settings->setPrimaryKey(['id']);

        $history = $newSchema->createTable('reservation_history');
        $history->addColumn('id', 'integer', ['autoincrement' => true]);
        $history->addColumn('reservation_id', 'integer');
        $history->addColumn('owner_id', 'integer', ['notnull' => false]);
        $history->addColumn('owner_name', 'string', ['length' => 255]);
        $history->addColumn('actor_id', 'integer', ['notnull' => false]);
        $history->addColumn('actor_name', 'string', ['length' => 255]);
        $history->addColumn('action', 'string', ['length' => 20]);
        $history->addColumn('before_data', 'json', ['notnull' => false]);
        $history->addColumn('after_data', 'json');
        $history->addColumn('occurred_at', 'datetime_immutable');
        $history->setPrimaryKey(['id']);
        $history->addIndex(['owner_id'], 'idx_reservation_history_owner');
        $history->addIndex(['occurred_at'], 'idx_reservation_history_occurred');

        foreach ($newSchema->toSql($this->connection->getDatabasePlatform()) as $sql) {
            $this->addSql($sql);
        }
        $this->addSql("INSERT INTO reservation_settings (id, allowed_days) VALUES (1, '[1,2,3,4,5]')");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE reservation_history');
        $this->addSql('DROP TABLE reservation_settings');
    }
}
