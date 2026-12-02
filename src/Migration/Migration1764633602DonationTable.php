<?php declare(strict_types=1);

namespace Blokbay\Donations\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1764633602DonationTable extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1764633602;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement('CREATE TABLE IF NOT EXISTS `blokbay_donation` (
            `id` BINARY(16) NOT NULL,
            `payment_id` VARCHAR(64) NOT NULL,
            `access_key` CHAR(32) NOT NULL,
            `sales_channel_id` BINARY(16) NOT NULL,
            `language_id` BINARY(16) NULL,
            `amount` VARCHAR(32) NOT NULL,
            `currency` CHAR(3) NOT NULL,
            `purpose` VARCHAR(200) NOT NULL DEFAULT \'\',
            `email` VARCHAR(254) NOT NULL DEFAULT \'\',
            `thanks` VARCHAR(500) NOT NULL DEFAULT \'\',
            `source` VARCHAR(64) NOT NULL DEFAULT \'\',
            `status` VARCHAR(16) NOT NULL,
            `network` VARCHAR(40) NOT NULL DEFAULT \'\',
            `coin` VARCHAR(16) NOT NULL DEFAULT \'\',
            `tx` VARCHAR(120) NOT NULL DEFAULT \'\',
            `created_at` DATETIME(3) NOT NULL,
            `paid_at` DATETIME(3) NULL,
            `updated_at` DATETIME(3) NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq.blokbay_donation.payment` (`payment_id`),
            KEY `idx.blokbay_donation.created` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }

    public function updateDestructive(Connection $connection): void
    {
    }
}
