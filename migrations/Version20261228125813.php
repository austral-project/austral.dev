<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261228125813 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE austral_security_passkey (id VARCHAR(40) NOT NULL, credential_hash VARCHAR(64) NOT NULL, credential LONGTEXT NOT NULL, relying_party_id VARCHAR(255) NOT NULL, name VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, last_used_at DATETIME DEFAULT NULL, user_id VARCHAR(40) NOT NULL, UNIQUE INDEX UNIQ_C0E666F223172F91 (credential_hash), INDEX IDX_C0E666F2A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE austral_security_passkey ADD CONSTRAINT FK_C0E666F2A76ED395 FOREIGN KEY (user_id) REFERENCES austral_security_user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE austral_security_passkey DROP FOREIGN KEY FK_C0E666F2A76ED395');
        $this->addSql('DROP TABLE austral_security_passkey');
    }
}
