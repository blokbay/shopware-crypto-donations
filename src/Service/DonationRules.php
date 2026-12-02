<?php declare(strict_types=1);

namespace Blokbay\Donations\Service;

/**
 * Form settings and amount checks of the donate form. Pure logic, no Shopware calls: the server rebuilds the settings from the
 * saved element (or the plugin settings) and accepts only a suggested amount or a custom amount between the minimum and maximum,
 * so a donor cannot change currency, amounts or purposes in the page.
 */
final class DonationRules
{
    public const CURRENCIES = ['USD' => 2, 'EUR' => 2, 'GBP' => 2, 'CHF' => 2, 'JPY' => 0, 'CAD' => 2, 'AUD' => 2, 'SGD' => 2, 'HKD' => 2, 'AED' => 2];
    public const MAX_AMOUNTS = 8;
    public const MAX_PURPOSES = 20;
    /** Defaults when the plugin settings are empty. */
    public const DEFAULTS = ['title' => '', 'amounts' => '10,25,50,100', 'currency' => 'USD', 'allowCustom' => true, 'min' => '1', 'max' => '10000', 'purpose' => '', 'button' => '', 'askEmail' => true, 'thanks' => ''];

    /**
     * Amount typed by a person ("25", "25.5", "25,50", "1 000") as a canonical string with the decimals of the currency, or null.
     */
    public static function amount(mixed $value, string $currency): ?string
    {
        $dec = self::CURRENCIES[strtoupper($currency)] ?? null;
        if ($dec === null || !\is_scalar($value)) {
            return null;
        }
        $s = str_replace([' ', "\u{a0}", "'"], '', trim((string) $value));
        if (preg_match('/^\d{1,9}[.,]\d{3}$/', $s) && $dec === 0) {
            $s = str_replace([',', '.'], '', $s); // "1.000" in JPY
        }
        $s = str_replace(',', '.', $s);
        if (!preg_match('/^(\d{1,9})(?:\.(\d{1,2}))?$/', $s, $m)) {
            return null;
        }
        $frac = $m[2] ?? '';
        if ($dec === 0 && trim($frac, '0') !== '') {
            return null;
        }
        $int = ltrim($m[1], '0') !== '' ? ltrim($m[1], '0') : '0';
        $out = $dec === 0 ? $int : $int . '.' . str_pad($frac, 2, '0');

        return self::minor($out, $currency) > 0 ? $out : null;
    }

    /** Canonical amount in minor units. */
    public static function minor(string $amount, string $currency): int
    {
        $dec = self::CURRENCIES[strtoupper($currency)] ?? 2;
        [$i, $f] = array_pad(explode('.', $amount, 2), 2, '');

        return (int) $i * (10 ** $dec) + ($dec > 0 ? (int) str_pad(substr($f, 0, $dec), $dec, '0') : 0);
    }

    /**
     * Suggested amounts from "10,25,50,100": valid, unique, at most 8, in the order typed.
     *
     * @return list<string>
     */
    public static function amounts(mixed $value, string $currency): array
    {
        $out = [];
        foreach (preg_split('/[,;\n|]+/', \is_scalar($value) ? (string) $value : '') ?: [] as $part) {
            $a = self::amount($part, $currency);
            if ($a !== null && !\in_array($a, $out, true)) {
                $out[] = $a;
            }
            if (\count($out) >= self::MAX_AMOUNTS) {
                break;
            }
        }

        return $out;
    }

    /** @return list<string> purposes separated by commas, plain text, at most 20 of 100 characters */
    public static function purposes(mixed $value): array
    {
        $out = [];
        foreach (explode(',', \is_scalar($value) ? (string) $value : '') as $p) {
            $p = self::text($p, 100);
            if ($p !== '' && !\in_array($p, $out, true)) {
                $out[] = $p;
            }
        }

        return \array_slice($out, 0, self::MAX_PURPOSES);
    }

    public static function text(mixed $value, int $max): string
    {
        $s = \is_scalar($value) ? (string) $value : '';
        $s = trim((string) preg_replace('/[\x00-\x1F\x7F<>]/u', '', strip_tags($s)));

        return mb_substr($s, 0, $max);
    }

    /**
     * Settings of one form: the values of the element where set, the plugin settings otherwise, then the defaults.
     *
     * @param array<string, mixed> $element values of the element (empty strings = not set)
     * @param array<string, mixed> $plugin  plugin settings
     * @return array{title: string, amounts: list<string>, currency: string, allowCustom: bool, min: string, max: string, purposes: list<string>, button: string, askEmail: bool, thanks: string}
     */
    public static function form(array $element, array $plugin): array
    {
        $pick = static function (string $k) use ($element, $plugin): mixed {
            foreach ([$element[$k] ?? null, $plugin[$k] ?? null] as $v) {
                if ($v !== null && $v !== '' && $v !== 'default') {
                    return $v;
                }
            }

            return self::DEFAULTS[$k];
        };
        $currency = strtoupper(self::text($pick('currency'), 3));
        if (!isset(self::CURRENCIES[$currency])) {
            $currency = 'USD';
        }
        $min = self::amount($pick('min'), $currency) ?? self::amount('1', $currency);
        $max = self::amount($pick('max'), $currency) ?? self::amount('10000', $currency);
        if (self::minor((string) $max, $currency) < self::minor((string) $min, $currency)) {
            [$min, $max] = [$max, $min];
        }
        $amounts = array_values(array_filter(self::amounts($pick('amounts'), $currency), static fn (string $a): bool => self::minor($a, $currency) >= self::minor((string) $min, $currency) && self::minor($a, $currency) <= self::minor((string) $max, $currency)));
        $allow = self::bool($pick('allowCustom'));
        if ($amounts === []) {
            $allow = true; // A form needs at least one way to give.
        }

        return [
            'title' => self::text($pick('title'), 120),
            'amounts' => $amounts,
            'currency' => $currency,
            'allowCustom' => $allow,
            'min' => (string) $min,
            'max' => (string) $max,
            'purposes' => self::purposes($pick('purpose')),
            'button' => self::text($pick('button'), 60),
            'askEmail' => self::bool($pick('askEmail')),
            'thanks' => self::text($pick('thanks'), 500),
        ];
    }

    public static function bool(mixed $v): bool
    {
        return $v === true || $v === 1 || \in_array(\is_scalar($v) ? strtolower((string) $v) : '', ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * Amount chosen in the form: "a<index>" for a suggested amount, "custom" with the typed value. Returns the canonical amount or an
     * error code: 'choice' (no valid choice) or 'range' (custom amount outside the minimum and maximum).
     *
     * @param array{amounts: list<string>, currency: string, allowCustom: bool, min: string, max: string} $form
     * @return array{amount?: string, error?: string}
     */
    public static function choose(array $form, mixed $choice, mixed $custom): array
    {
        $choice = \is_scalar($choice) ? (string) $choice : '';
        if (preg_match('/^a(\d)$/', $choice, $m) && isset($form['amounts'][(int) $m[1]])) {
            return ['amount' => $form['amounts'][(int) $m[1]]];
        }
        if ($choice === 'custom' || ($choice === '' && \is_scalar($custom) && trim((string) $custom) !== '')) {
            if (!$form['allowCustom']) {
                return ['error' => 'choice'];
            }
            $a = self::amount($custom, $form['currency']);
            $c = $form['currency'];
            if ($a === null || self::minor($a, $c) < self::minor($form['min'], $c) || self::minor($a, $c) > self::minor($form['max'], $c)) {
                return ['error' => 'range'];
            }

            return ['amount' => $a];
        }

        return ['error' => 'choice'];
    }
}
