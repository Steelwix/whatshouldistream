<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261210130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Require a unique email address for each user account.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE users ADD email VARCHAR(180) DEFAULT NULL');
        $this->addSql("UPDATE users SET email = CONCAT('legacy-', id, '@invalid.local') WHERE email IS NULL");
        $this->addSql('ALTER TABLE users MODIFY email VARCHAR(180) NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_IDENTIFIER_EMAIL ON users (email)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX UNIQ_IDENTIFIER_EMAIL ON users');
        $this->addSql('ALTER TABLE users DROP email');
    }
}
