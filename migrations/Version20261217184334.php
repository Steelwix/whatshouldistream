<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261217184334 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE language_stat CHANGE language language VARCHAR(10) NOT NULL');
        $this->addSql('ALTER TABLE users ADD twitch_id INT DEFAULT NULL, ADD display_name VARCHAR(255) DEFAULT NULL, ADD avatar_url VARCHAR(1000) DEFAULT NULL');
        $this->addSql('ALTER TABLE user_favorite_game RENAME INDEX idx_favorite_game_game TO IDX_23A385E3E48FD905');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE user_favorite_game RENAME INDEX idx_23a385e3e48fd905 TO IDX_FAVORITE_GAME_GAME');
        $this->addSql('ALTER TABLE users DROP twitch_id, DROP display_name, DROP avatar_url');
        $this->addSql('ALTER TABLE language_stat CHANGE language language VARCHAR(2) NOT NULL');
    }
}
