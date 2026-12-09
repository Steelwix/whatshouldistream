<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261209160652 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE language_stat (id INT AUTO_INCREMENT NOT NULL, stat_id INT NOT NULL, language VARCHAR(2) NOT NULL, viewers INT NOT NULL, streamers INT NOT NULL, INDEX IDX_12B1156D9502F0B (stat_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE stat (id INT AUTO_INCREMENT NOT NULL, game_id INT NOT NULL, viewers INT NOT NULL, streamers INT NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_20B8FF21E48FD905 (game_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE language_stat ADD CONSTRAINT FK_12B1156D9502F0B FOREIGN KEY (stat_id) REFERENCES stat (id)');
        $this->addSql('ALTER TABLE stat ADD CONSTRAINT FK_20B8FF21E48FD905 FOREIGN KEY (game_id) REFERENCES game (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE language_stat DROP FOREIGN KEY FK_12B1156D9502F0B');
        $this->addSql('ALTER TABLE stat DROP FOREIGN KEY FK_20B8FF21E48FD905');
        $this->addSql('DROP TABLE language_stat');
        $this->addSql('DROP TABLE stat');
    }
}
