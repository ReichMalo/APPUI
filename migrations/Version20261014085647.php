<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261014085647 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE battle ADD component_type VARCHAR(100) DEFAULT NULL, ADD style VARCHAR(100) DEFAULT NULL, ADD contrainte VARCHAR(100) DEFAULT NULL, ADD started_at DATETIME DEFAULT NULL, ADD voting_started_at DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE battle_participant ADD submitted_at DATETIME DEFAULT NULL, ADD has_voted TINYINT DEFAULT 0 NOT NULL, ADD component_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE battle_participant ADD CONSTRAINT FK_B133D84BE2ABAFFF FOREIGN KEY (component_id) REFERENCES component (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_B133D84BE2ABAFFF ON battle_participant (component_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE battle DROP component_type, DROP style, DROP contrainte, DROP started_at, DROP voting_started_at');
        $this->addSql('ALTER TABLE battle_participant DROP FOREIGN KEY FK_B133D84BE2ABAFFF');
        $this->addSql('DROP INDEX IDX_B133D84BE2ABAFFF ON battle_participant');
        $this->addSql('ALTER TABLE battle_participant DROP submitted_at, DROP has_voted, DROP component_id');
    }
}
