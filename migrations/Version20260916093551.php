<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260916093551 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE category (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, slug VARCHAR(100) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_64C19C1989D9B62 (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE component_tags (component_id INT NOT NULL, tag_id INT NOT NULL, INDEX IDX_D39C2310E2ABAFFF (component_id), INDEX IDX_D39C2310BAD26311 (tag_id), PRIMARY KEY (component_id, tag_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE component_version (id INT AUTO_INCREMENT NOT NULL, version VARCHAR(30) NOT NULL, code LONGTEXT NOT NULL, changelog LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, component_id INT NOT NULL, created_by_id INT NOT NULL, UNIQUE INDEX component_version_unique (component_id, version), INDEX IDX_F1052EAE2ABAFFF (component_id), INDEX IDX_F1052EAB03A8386 (created_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE favorite (id INT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, user_id INT NOT NULL, component_id INT NOT NULL, UNIQUE INDEX favorite_user_component_unique (user_id, component_id), INDEX IDX_68C58ED9A76ED395 (user_id), INDEX IDX_68C58ED9E2ABAFFF (component_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tag (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, slug VARCHAR(100) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_389B783989D9B62 (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE component_tags ADD CONSTRAINT FK_D39C2310E2ABAFFF FOREIGN KEY (component_id) REFERENCES component (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE component_tags ADD CONSTRAINT FK_D39C2310BAD26311 FOREIGN KEY (tag_id) REFERENCES tag (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE component_version ADD CONSTRAINT FK_F1052EAE2ABAFFF FOREIGN KEY (component_id) REFERENCES component (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE component_version ADD CONSTRAINT FK_F1052EAB03A8386 FOREIGN KEY (created_by_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE favorite ADD CONSTRAINT FK_68C58ED9A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE favorite ADD CONSTRAINT FK_68C58ED9E2ABAFFF FOREIGN KEY (component_id) REFERENCES component (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE component ADD category_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE component ADD CONSTRAINT FK_49FEA15712469DE2 FOREIGN KEY (category_id) REFERENCES category (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_49FEA15712469DE2 ON component (category_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE component_tags DROP FOREIGN KEY FK_D39C2310E2ABAFFF');
        $this->addSql('ALTER TABLE component_tags DROP FOREIGN KEY FK_D39C2310BAD26311');
        $this->addSql('ALTER TABLE component_version DROP FOREIGN KEY FK_F1052EAE2ABAFFF');
        $this->addSql('ALTER TABLE component_version DROP FOREIGN KEY FK_F1052EAB03A8386');
        $this->addSql('ALTER TABLE favorite DROP FOREIGN KEY FK_68C58ED9A76ED395');
        $this->addSql('ALTER TABLE favorite DROP FOREIGN KEY FK_68C58ED9E2ABAFFF');
        $this->addSql('DROP TABLE category');
        $this->addSql('DROP TABLE component_tags');
        $this->addSql('DROP TABLE component_version');
        $this->addSql('DROP TABLE favorite');
        $this->addSql('DROP TABLE tag');
        $this->addSql('ALTER TABLE component DROP FOREIGN KEY FK_49FEA15712469DE2');
        $this->addSql('DROP INDEX IDX_49FEA15712469DE2 ON component');
        $this->addSql('ALTER TABLE component DROP category_id');
    }
}
