<?php declare(strict_types=1);

namespace Blokbay\Donations;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Plugin;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;

/**
 * Blokbay Crypto Donations: donation page and "Crypto donate button" element of the Shopping Experiences, paid in crypto straight to
 * the wallet. Uses the Blokbay crypto payment method (plugin BlokbayPayment, same keys and webhook URL).
 */
class BlokbayDonations extends Plugin
{
    public function uninstall(UninstallContext $uninstallContext): void
    {
        parent::uninstall($uninstallContext);
        if ($uninstallContext->keepUserData()) {
            return;
        }
        $connection = $this->container?->get(Connection::class);
        if ($connection instanceof Connection) {
            $connection->executeStatement('DROP TABLE IF EXISTS `blokbay_donation`');
        }
    }
}
