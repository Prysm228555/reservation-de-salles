<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207132643 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Replace the legacy ROLE_USER role with ROLE_SALARIE.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE salarie SET role = 'ROLE_SALARIE' WHERE role = 'ROLE_USER'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE salarie SET role = 'ROLE_USER' WHERE role = 'ROLE_SALARIE'");
    }
}
