<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261014073322 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE battle (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(10) NOT NULL, status VARCHAR(20) NOT NULL, max_players INT NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_1399173477153098 (code), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE battle_participant (id INT AUTO_INCREMENT NOT NULL, joined_at DATETIME NOT NULL, score INT DEFAULT NULL, battle_id INT NOT NULL, user_id INT NOT NULL, UNIQUE INDEX uniq_battle_user (battle_id, user_id), INDEX IDX_B133D84BC9732719 (battle_id), INDEX IDX_B133D84BA76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE battle_participant ADD CONSTRAINT FK_B133D84BC9732719 FOREIGN KEY (battle_id) REFERENCES battle (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE battle_participant ADD CONSTRAINT FK_B133D84BA76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE battle_participant DROP FOREIGN KEY FK_B133D84BC9732719');
        $this->addSql('ALTER TABLE battle_participant DROP FOREIGN KEY FK_B133D84BA76ED395');
        $this->addSql('DROP TABLE battle');
        $this->addSql('DROP TABLE battle_participant');
    }
}
