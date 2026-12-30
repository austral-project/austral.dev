<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261228055751 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE app_bundle_status (keyname VARCHAR(128) NOT NULL, version VARCHAR(64) DEFAULT NULL, php_version VARCHAR(32) DEFAULT NULL, symfony_version VARCHAR(32) DEFAULT NULL, license VARCHAR(64) DEFAULT NULL, downloads INT DEFAULT NULL, is_build_successful TINYINT DEFAULT NULL, build_url VARCHAR(255) DEFAULT NULL, PRIMARY KEY (keyname)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE app_faq_category (id VARCHAR(40) NOT NULL, position INT NOT NULL, created DATETIME DEFAULT NULL, updated DATETIME DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE app_faq_category_translate (id VARCHAR(40) NOT NULL, title VARCHAR(255) NOT NULL, language VARCHAR(20) NOT NULL, is_referent TINYINT DEFAULT 0 NOT NULL, master_id VARCHAR(40) NOT NULL, INDEX IDX_14FB5DD113B3DB11 (master_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE app_faq_question (id VARCHAR(40) NOT NULL, is_highlighted TINYINT NOT NULL, is_published TINYINT NOT NULL, position INT NOT NULL, created DATETIME DEFAULT NULL, updated DATETIME DEFAULT NULL, category_id VARCHAR(40) DEFAULT NULL, INDEX IDX_88DBAAD812469DE2 (category_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE app_faq_question_bundle (question_id VARCHAR(40) NOT NULL, bundle_id VARCHAR(40) NOT NULL, INDEX IDX_AA2B7A481E27F6BF (question_id), INDEX IDX_AA2B7A48F1FAD9D3 (bundle_id), PRIMARY KEY (question_id, bundle_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE app_faq_question_page (question_id VARCHAR(40) NOT NULL, page_id VARCHAR(40) NOT NULL, INDEX IDX_A0FAC3501E27F6BF (question_id), INDEX IDX_A0FAC350C4663E4 (page_id), PRIMARY KEY (question_id, page_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE app_faq_question_translate (id VARCHAR(40) NOT NULL, question VARCHAR(255) NOT NULL, answer LONGTEXT DEFAULT NULL, language VARCHAR(20) NOT NULL, is_referent TINYINT DEFAULT 0 NOT NULL, master_id VARCHAR(40) NOT NULL, INDEX IDX_DA4ECB7A13B3DB11 (master_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE app_roadmap_item (id VARCHAR(40) NOT NULL, status VARCHAR(32) NOT NULL, is_published TINYINT NOT NULL, position INT NOT NULL, created DATETIME DEFAULT NULL, updated DATETIME DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE app_roadmap_item_bundle (item_id VARCHAR(40) NOT NULL, bundle_id VARCHAR(40) NOT NULL, INDEX IDX_93B7A18F126F525E (item_id), INDEX IDX_93B7A18FF1FAD9D3 (bundle_id), PRIMARY KEY (item_id, bundle_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE app_roadmap_item_translate (id VARCHAR(40) NOT NULL, title VARCHAR(255) NOT NULL, text LONGTEXT DEFAULT NULL, language VARCHAR(20) NOT NULL, is_referent TINYINT DEFAULT 0 NOT NULL, master_id VARCHAR(40) NOT NULL, INDEX IDX_D5DB883D13B3DB11 (master_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE app_faq_category_translate ADD CONSTRAINT FK_14FB5DD113B3DB11 FOREIGN KEY (master_id) REFERENCES app_faq_category (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE app_faq_question ADD CONSTRAINT FK_88DBAAD812469DE2 FOREIGN KEY (category_id) REFERENCES app_faq_category (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE app_faq_question_bundle ADD CONSTRAINT FK_AA2B7A481E27F6BF FOREIGN KEY (question_id) REFERENCES app_faq_question (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE app_faq_question_bundle ADD CONSTRAINT FK_AA2B7A48F1FAD9D3 FOREIGN KEY (bundle_id) REFERENCES app_bundle (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE app_faq_question_page ADD CONSTRAINT FK_A0FAC3501E27F6BF FOREIGN KEY (question_id) REFERENCES app_faq_question (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE app_faq_question_page ADD CONSTRAINT FK_A0FAC350C4663E4 FOREIGN KEY (page_id) REFERENCES app_documentation_page (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE app_faq_question_translate ADD CONSTRAINT FK_DA4ECB7A13B3DB11 FOREIGN KEY (master_id) REFERENCES app_faq_question (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE app_roadmap_item_bundle ADD CONSTRAINT FK_93B7A18F126F525E FOREIGN KEY (item_id) REFERENCES app_roadmap_item (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE app_roadmap_item_bundle ADD CONSTRAINT FK_93B7A18FF1FAD9D3 FOREIGN KEY (bundle_id) REFERENCES app_bundle (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE app_roadmap_item_translate ADD CONSTRAINT FK_D5DB883D13B3DB11 FOREIGN KEY (master_id) REFERENCES app_roadmap_item (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE app_faq_category_translate DROP FOREIGN KEY FK_14FB5DD113B3DB11');
        $this->addSql('ALTER TABLE app_faq_question DROP FOREIGN KEY FK_88DBAAD812469DE2');
        $this->addSql('ALTER TABLE app_faq_question_bundle DROP FOREIGN KEY FK_AA2B7A481E27F6BF');
        $this->addSql('ALTER TABLE app_faq_question_bundle DROP FOREIGN KEY FK_AA2B7A48F1FAD9D3');
        $this->addSql('ALTER TABLE app_faq_question_page DROP FOREIGN KEY FK_A0FAC3501E27F6BF');
        $this->addSql('ALTER TABLE app_faq_question_page DROP FOREIGN KEY FK_A0FAC350C4663E4');
        $this->addSql('ALTER TABLE app_faq_question_translate DROP FOREIGN KEY FK_DA4ECB7A13B3DB11');
        $this->addSql('ALTER TABLE app_roadmap_item_bundle DROP FOREIGN KEY FK_93B7A18F126F525E');
        $this->addSql('ALTER TABLE app_roadmap_item_bundle DROP FOREIGN KEY FK_93B7A18FF1FAD9D3');
        $this->addSql('ALTER TABLE app_roadmap_item_translate DROP FOREIGN KEY FK_D5DB883D13B3DB11');
        $this->addSql('DROP TABLE app_bundle_status');
        $this->addSql('DROP TABLE app_faq_category');
        $this->addSql('DROP TABLE app_faq_category_translate');
        $this->addSql('DROP TABLE app_faq_question');
        $this->addSql('DROP TABLE app_faq_question_bundle');
        $this->addSql('DROP TABLE app_faq_question_page');
        $this->addSql('DROP TABLE app_faq_question_translate');
        $this->addSql('DROP TABLE app_roadmap_item');
        $this->addSql('DROP TABLE app_roadmap_item_bundle');
        $this->addSql('DROP TABLE app_roadmap_item_translate');
    }
}
