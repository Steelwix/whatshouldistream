<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261220120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add indexes used by the game ranking query.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE INDEX IDX_STAT_GAME_CREATED_ID ON stat (game_id, created_at, id)');
        $this->addSql('DROP INDEX IDX_20B8FF21E48FD905 ON stat');
        $this->addSql('CREATE INDEX IDX_GAME_TWITCH_ID ON game (twitch_id)');
        $this->addSql('CREATE INDEX IDX_LANGUAGE_STAT_STAT_LANG_ID ON language_stat (stat_id, language, id)');
        $this->addSql('DROP INDEX IDX_12B1156D9502F0B ON language_stat');
        $this->addSql('CREATE INDEX IDX_LANGUAGE_STAT_LANGUAGE ON language_stat (language)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('CREATE INDEX IDX_12B1156D9502F0B ON language_stat (stat_id)');
        $this->addSql('DROP INDEX IDX_LANGUAGE_STAT_STAT_LANG_ID ON language_stat');
        $this->addSql('DROP INDEX IDX_LANGUAGE_STAT_LANGUAGE ON language_stat');
        $this->addSql('DROP INDEX IDX_GAME_TWITCH_ID ON game');
        $this->addSql('CREATE INDEX IDX_20B8FF21E48FD905 ON stat (game_id)');
        $this->addSql('DROP INDEX IDX_STAT_GAME_CREATED_ID ON stat');
    }
}
