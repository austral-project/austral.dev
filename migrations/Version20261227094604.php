<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261227094604 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE app_bundle (id VARCHAR(40) NOT NULL, category VARCHAR(32) NOT NULL, picto VARCHAR(255) DEFAULT NULL, package VARCHAR(128) DEFAULT NULL, repository_url VARCHAR(255) DEFAULT NULL, keyname VARCHAR(128) NOT NULL, position INT NOT NULL, domain_ids JSON NOT NULL, created DATETIME DEFAULT NULL, updated DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_40785F7DC7417A2C (keyname), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE app_bundle_translate (id VARCHAR(40) NOT NULL, title VARCHAR(255) NOT NULL, summary LONGTEXT DEFAULT NULL, language VARCHAR(20) NOT NULL, is_referent TINYINT DEFAULT 0 NOT NULL, components_updated DATETIME DEFAULT NULL, master_id VARCHAR(40) NOT NULL, INDEX IDX_926EBDB913B3DB11 (master_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE app_documentation_file (path VARCHAR(190) NOT NULL, language VARCHAR(8) NOT NULL, object_class VARCHAR(64) NOT NULL, object_id VARCHAR(40) NOT NULL, file_hash VARCHAR(64) DEFAULT NULL, page_hash VARCHAR(64) DEFAULT NULL, PRIMARY KEY (path)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE app_documentation_page (id VARCHAR(40) NOT NULL, keyname VARCHAR(128) NOT NULL, position INT NOT NULL, domain_ids JSON NOT NULL, created DATETIME DEFAULT NULL, updated DATETIME DEFAULT NULL, bundle_id VARCHAR(40) DEFAULT NULL, parent_id VARCHAR(40) DEFAULT NULL, UNIQUE INDEX UNIQ_40FC0FB5C7417A2C (keyname), INDEX IDX_40FC0FB5F1FAD9D3 (bundle_id), INDEX IDX_40FC0FB5727ACA70 (parent_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE app_documentation_page_translate (id VARCHAR(40) NOT NULL, title VARCHAR(255) NOT NULL, summary LONGTEXT DEFAULT NULL, language VARCHAR(20) NOT NULL, is_referent TINYINT DEFAULT 0 NOT NULL, components_updated DATETIME DEFAULT NULL, master_id VARCHAR(40) NOT NULL, INDEX IDX_5C2539BA13B3DB11 (master_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE app_bundle_translate ADD CONSTRAINT FK_926EBDB913B3DB11 FOREIGN KEY (master_id) REFERENCES app_bundle (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE app_documentation_page ADD CONSTRAINT FK_40FC0FB5F1FAD9D3 FOREIGN KEY (bundle_id) REFERENCES app_bundle (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE app_documentation_page ADD CONSTRAINT FK_40FC0FB5727ACA70 FOREIGN KEY (parent_id) REFERENCES app_documentation_page (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE app_documentation_page_translate ADD CONSTRAINT FK_5C2539BA13B3DB11 FOREIGN KEY (master_id) REFERENCES app_documentation_page (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE app_bundle_translate DROP FOREIGN KEY FK_926EBDB913B3DB11');
        $this->addSql('ALTER TABLE app_documentation_page DROP FOREIGN KEY FK_40FC0FB5F1FAD9D3');
        $this->addSql('ALTER TABLE app_documentation_page DROP FOREIGN KEY FK_40FC0FB5727ACA70');
        $this->addSql('ALTER TABLE app_documentation_page_translate DROP FOREIGN KEY FK_5C2539BA13B3DB11');
        $this->addSql('DROP TABLE app_bundle');
        $this->addSql('DROP TABLE app_bundle_translate');
        $this->addSql('DROP TABLE app_documentation_file');
        $this->addSql('DROP TABLE app_documentation_page');
        $this->addSql('DROP TABLE app_documentation_page_translate');
    }
}
