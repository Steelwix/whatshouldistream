<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261210140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the user favorite games relation.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE user_favorite_game (user_id INT NOT NULL, game_id INT NOT NULL, INDEX IDX_FAVORITE_GAME_GAME (game_id), PRIMARY KEY(user_id, game_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE user_favorite_game ADD CONSTRAINT FK_FAVORITE_GAME_USER FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user_favorite_game ADD CONSTRAINT FK_FAVORITE_GAME_GAME FOREIGN KEY (game_id) REFERENCES game (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE user_favorite_game');
    }
}
