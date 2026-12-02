<?php declare(strict_types=1);

namespace Blokbay\Donations\Webhook;

use Blokbay\Donations\Service\DonationService;
use Blokbay\Payment\Controller\WebhookController;
use Blokbay\Payment\Service\BlokbayApi;
use Blokbay\Payment\Service\PaymentUpdater;
use Shopware\Core\Framework\Context;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blokbay has one webhook URL per account: the URL of the gateway plugin (/api/_action/blokbay/webhook) stays the only one. This
 * decorator of its controller handles the events of donation payments (same signature check, same keys) and passes every other event
 * to the gateway plugin unchanged.
 */
class DonationWebhookController
{
    public function __construct(
        private readonly WebhookController $inner,
        private readonly DonationService $donations,
        private readonly PaymentUpdater $updater,
    ) {
    }

    public function webhook(Request $request, Context $context): Response
    {
        $raw = (string) $request->getContent();
        $ev = json_decode($raw, true);
        $data = \is_array($ev) && \is_array($ev['data'] ?? null) ? $ev['data'] : [];
        $donation = \is_string($data['id'] ?? null) && \is_string($ev['type'] ?? null) ? $this->donations->byPayment($data['id']) : null;
        if ($donation === null) {
            return $this->inner->webhook($request, $context);
        }
        $sc = (string) $donation['sc'];
        if (!BlokbayApi::verifySignature($raw, (string) $request->headers->get('Blokbay-Signature', ''), $this->updater->config('webhookSecret', $sc))) {
            return self::reply(400, 'bad signature');
        }
        $pk = $this->updater->config('publicKey', $sc);
        if ($pk !== '' && ($ev['account'] ?? null) !== $pk) {
            return self::reply(400, 'other account');
        }

        return self::reply(200, $this->donations->apply($data));
    }

    private static function reply(int $code, string $msg): Response
    {
        return new Response($msg, $code, ['Content-Type' => 'text/plain; charset=utf-8', 'Cache-Control' => 'no-store']);
    }
}
