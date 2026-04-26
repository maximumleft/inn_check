<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260425000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Initial schema: organizations, push_subscriptions';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE organizations (
            id INT AUTO_INCREMENT NOT NULL,
            inn VARCHAR(12) NOT NULL,
            name VARCHAR(512) NOT NULL,
            active TINYINT(1) NOT NULL,
            okved VARCHAR(32) DEFAULT NULL,
            raw_data JSON NOT NULL,
            created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            looked_up_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            UNIQUE INDEX uniq_organizations_inn (inn),
            INDEX idx_organizations_looked_up_at (looked_up_at),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE push_subscriptions (
            id INT AUTO_INCREMENT NOT NULL,
            endpoint_hash VARCHAR(64) NOT NULL,
            endpoint LONGTEXT NOT NULL,
            p256dh VARCHAR(128) NOT NULL,
            auth VARCHAR(64) NOT NULL,
            created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            UNIQUE INDEX uniq_push_subscriptions_endpoint_hash (endpoint_hash),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE push_subscriptions');
        $this->addSql('DROP TABLE organizations');
    }
}
