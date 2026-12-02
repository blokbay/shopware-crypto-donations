<?php declare(strict_types=1);

use Blokbay\Donations\Cms\DonateElementResolver;
use Blokbay\Donations\Controller\DonationAdminController;
use Blokbay\Donations\Controller\DonationStorefrontController;
use Blokbay\Donations\Service\DonationService;
use Blokbay\Donations\Webhook\DonationWebhookController;
use Blokbay\Payment\Controller\WebhookController;
use Blokbay\Payment\Service\PaymentUpdater;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->set(DonationService::class)->args([
        service('Doctrine\DBAL\Connection'),
        service(PaymentUpdater::class),
        service('Shopware\Core\System\SystemConfig\SystemConfigService'),
        service('cache.object'),
        service('logger'),
    ]);

    // One webhook URL per Blokbay account: the gateway URL handles donation events too.
    $services->set(DonationWebhookController::class)
        ->decorate(WebhookController::class, null, 0, ContainerInterface::IGNORE_ON_INVALID_REFERENCE)
        ->public()
        ->args([service('.inner'), service(DonationService::class), service(PaymentUpdater::class)]);

    $services->set(DonateElementResolver::class)
        ->args([service(DonationService::class)])
        ->tag('shopware.cms.data_resolver');

    $services->set(DonationStorefrontController::class)
        ->public()
        ->args([service(DonationService::class), service('cms_slot.repository'), service('Shopware\Storefront\Page\GenericPageLoader')])
        ->call('setContainer', [service('service_container')]);

    $services->set(DonationAdminController::class)
        ->public()
        ->args([service(DonationService::class)]);
};
