<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261231151909 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE austral_log_antispam_rejection (id VARCHAR(40) NOT NULL, fingerprint VARCHAR(64) NOT NULL, form VARCHAR(255) NOT NULL, layer VARCHAR(20) NOT NULL, ip VARCHAR(45) DEFAULT NULL, day DATE NOT NULL, count INT NOT NULL, first_seen DATETIME NOT NULL, last_seen DATETIME NOT NULL, UNIQUE INDEX UNIQ_E919558DFC0B754A (fingerprint), INDEX austral_log_antispam_rejection_day (day), INDEX austral_log_antispam_rejection_last_seen (last_seen), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE austral_log_antispam_rejection');
    }
}
