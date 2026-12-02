<?php declare(strict_types=1);

namespace Blokbay\Donations\Service;

use Blokbay\Payment\Service\BlokbayApi;
use Blokbay\Payment\Service\PaymentUpdater;
use Doctrine\DBAL\Connection;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SystemConfig\SystemConfigService;

/**
 * Donations (table blokbay_donation): creation of the Blokbay payment with the amount checked on the server, status from the return
 * page and from the webhook of the gateway plugin (same URL and keys), list for the administration.
 */
class DonationService
{
    public const CONFIG = 'BlokbayDonations.config.';
    private const ATTEMPTS = 10;
    private const WINDOW = 600;

    public function __construct(
        private readonly Connection $connection,
        private readonly PaymentUpdater $updater,
        private readonly SystemConfigService $config,
        private readonly CacheItemPoolInterface $cache,
        private readonly LoggerInterface $logger,
    ) {
    }

    /** @return array<string, mixed> plugin settings (sales channel value, else global) */
    public function settings(?string $salesChannelId): array
    {
        $out = [];
        foreach (array_keys(DonationRules::DEFAULTS) as $k) {
            $out[$k] = $this->config->get(self::CONFIG . $k, $salesChannelId);
        }

        return $out;
    }

    public function connected(?string $salesChannelId): bool
    {
        return $this->updater->config('secretKey', $salesChannelId) !== '';
    }

    /** Light limit of attempts per address (10 in 10 minutes); the address is stored only as a hash in the cache. */
    public function allow(string $ip): bool
    {
        $item = $this->cache->getItem('blokbay_donate_' . hash('sha256', $ip));
        $n = $item->isHit() ? (int) $item->get() : 0;
        if ($n >= self::ATTEMPTS) {
            return false;
        }
        $item->set($n + 1);
        $item->expiresAfter(self::WINDOW);
        $this->cache->save($item);

        return true;
    }

    /**
     * Creates the donation and its Blokbay payment.
     *
     * @param array<string, mixed> $form DonationRules::form()
     * @return array{url?: string, error?: string, id?: string}
     */
    public function create(array $form, string $amount, string $purpose, string $email, string $salesChannelId, string $languageId, string $description, string $source, callable $returnUrl): array
    {
        $id = Uuid::randomHex();
        $key = bin2hex(random_bytes(16));
        $currency = $form['currency'];
        $email = filter_var($email, \FILTER_VALIDATE_EMAIL) ? mb_substr($email, 0, 254) : '';
        $back = (string) $returnUrl($id, $key);
        $res = $this->updater->api($salesChannelId)->createPayment(array_filter([
            'amount' => $amount,
            'currency' => $currency,
            'reference' => 'bbd-' . substr($id, 0, 16),
            'description' => mb_substr($purpose !== '' ? $purpose : $description, 0, 200),
            'customer_email' => $email,
            'url_success' => $back,
            'url_cancel' => $back . (str_contains($back, '?') ? '&' : '?') . 'cancel=1',
        ], static fn ($v): bool => $v !== ''), 'bbd-' . $id);
        if (!\is_string($res['id'] ?? null) || !\is_string($res['url'] ?? null) || ($res['amount'] ?? '') !== $amount || ($res['currency'] ?? '') !== $currency) {
            $this->logger->error('Blokbay Crypto Donations: payment not created (' . (\is_string($res['error'] ?? null) ? $res['error'] : 'error') . ')');

            return ['error' => 'create'];
        }
        $this->connection->insert('blokbay_donation', [
            'id' => Uuid::fromHexToBytes($id),
            'payment_id' => $res['id'],
            'access_key' => $key,
            'sales_channel_id' => Uuid::fromHexToBytes($salesChannelId),
            'language_id' => Uuid::isValid($languageId) ? Uuid::fromHexToBytes($languageId) : null,
            'amount' => $amount,
            'currency' => $currency,
            'purpose' => mb_substr($purpose, 0, 200),
            'email' => $email,
            'thanks' => mb_substr((string) $form['thanks'], 0, 500),
            'source' => mb_substr($source, 0, 64),
            'status' => 'pending',
            'created_at' => self::now(),
        ]);

        return ['url' => $res['url'], 'id' => $id];
    }

    /** @return array<string, mixed>|null */
    public function get(string $id): ?array
    {
        if (!Uuid::isValid($id)) {
            return null;
        }
        $row = $this->connection->fetchAssociative('SELECT *, LOWER(HEX(id)) AS hex_id, LOWER(HEX(sales_channel_id)) AS sc FROM blokbay_donation WHERE id = :id', ['id' => Uuid::fromHexToBytes($id)]);

        return $row === false ? null : $row;
    }

    /** @return array<string, mixed>|null */
    public function byPayment(string $paymentId): ?array
    {
        if (!preg_match('/^gp_[a-z0-9]+$/', $paymentId)) {
            return null;
        }
        $row = $this->connection->fetchAssociative('SELECT *, LOWER(HEX(id)) AS hex_id, LOWER(HEX(sales_channel_id)) AS sc FROM blokbay_donation WHERE payment_id = :p', ['p' => $paymentId]);

        return $row === false ? null : $row;
    }

    /**
     * Applies a Blokbay payment object (webhook "data" or GET /api/v1/payments/:id) to its donation.
     *
     * @param array<string, mixed> $p
     */
    public function apply(array $p): string
    {
        $d = $this->byPayment(\is_string($p['id'] ?? null) ? $p['id'] : '');
        if ($d === null) {
            return 'unknown payment';
        }
        $status = (string) ($p['status'] ?? '');
        if ($status === 'paid') {
            if ((string) ($p['amount'] ?? '') !== (string) $d['amount'] || (string) ($p['currency'] ?? '') !== (string) $d['currency']) {
                $this->logger->warning('Blokbay Crypto Donations: amount does not match the donation, check it in the Blokbay dashboard.');

                return 'amount mismatch';
            }
            if ($d['status'] === 'paid') {
                return 'already paid';
            }
            // Also after "expired": the funds are already in the wallet.
            $this->connection->update('blokbay_donation', [
                'status' => 'paid', 'paid_at' => self::now(), 'updated_at' => self::now(),
                'network' => mb_substr((string) ($p['network'] ?? ''), 0, 40), 'coin' => mb_substr((string) ($p['coin'] ?? ''), 0, 16), 'tx' => mb_substr((string) ($p['tx'] ?? ''), 0, 120),
            ], ['payment_id' => $d['payment_id']]);

            return 'paid';
        }
        if ($status === 'expired' && $d['status'] === 'pending') {
            $this->connection->update('blokbay_donation', ['status' => 'expired', 'updated_at' => self::now()], ['payment_id' => $d['payment_id']]);

            return 'expired';
        }

        return 'ok';
    }

    /**
     * Status of a pending donation asked to the Blokbay API (return page, when the webhook is late).
     *
     * @param array<string, mixed> $d
     * @return array<string, mixed>
     */
    public function refresh(array $d): array
    {
        if ($d['status'] !== 'pending') {
            return $d;
        }
        $p = $this->updater->api((string) $d['sc'])->getPayment((string) $d['payment_id']);
        if (($p['id'] ?? '') === $d['payment_id']) {
            $this->apply($p);
        }

        return $this->get((string) $d['hex_id']) ?? $d;
    }

    /** @return array{data: list<array<string, mixed>>, total: int, totals: array<string, string>} */
    public function page(int $page, int $limit): array
    {
        $limit = max(1, min(100, $limit));
        $offset = max(0, $page - 1) * $limit;
        $rows = $this->connection->fetchAllAssociative('SELECT LOWER(HEX(id)) AS id, payment_id, amount, currency, purpose, email, status, network, coin, tx, created_at, paid_at FROM blokbay_donation ORDER BY created_at DESC LIMIT ' . $limit . ' OFFSET ' . $offset);
        $totals = [];
        foreach ($this->connection->fetchAllAssociative('SELECT currency, amount FROM blokbay_donation WHERE status = :s', ['s' => 'paid']) as $r) {
            $c = (string) $r['currency'];
            $totals[$c] = ($totals[$c] ?? 0) + DonationRules::minor((string) $r['amount'], $c);
        }
        $out = [];
        foreach ($totals as $c => $minor) {
            $dec = DonationRules::CURRENCIES[$c] ?? 2;
            $out[$c] = $dec === 0 ? (string) $minor : number_format($minor / (10 ** $dec), $dec, '.', '');
        }

        return ['data' => $rows, 'total' => (int) $this->connection->fetchOne('SELECT COUNT(*) FROM blokbay_donation'), 'totals' => $out];
    }

    public static function supported(string $currency): bool
    {
        return BlokbayApi::supported($currency);
    }

    private static function now(): string
    {
        return (new \DateTimeImmutable())->format(Defaults::STORAGE_DATE_TIME_FORMAT);
    }
}
