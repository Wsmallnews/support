<?php

namespace Wsmallnews\Support\Features\Exchange;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Money\Currencies\ISOCurrencies;
use Money\Currency;
use Wsmallnews\Support\Exceptions\InvalidCurrencyException;
use Wsmallnews\Support\Exceptions\SupportException;
use Wsmallnews\Support\Features\Money\CurrencyResolver;
use Wsmallnews\Support\Support\Utils as SupportUtils;

/**
 * Exchange rates between currencies: lookup and conversion of minor units.
 *
 * A rate reads "1 major unit of the source = rate major units of the target" and is kept as a
 * numeric string: every calculation is bcmath, never floats.
 *
 * The exchange-rate table is the only source of rates: providers and the panel write to it,
 * every conversion reads from it.
 */
class ExchangeRateService
{
    /** Digits kept in intermediate bcmath results. */
    protected const SCALE = 20;

    /**
     * Rate from one currency to another: the forward pair, else the reciprocal of the reverse pair.
     *
     * @throws SupportException when neither direction is known
     */
    public function rate(string $from, string $to): string
    {
        $from = $this->assertSystemCurrency($from);
        $to = $this->assertSystemCurrency($to);

        if ($from === $to) {
            return '1';
        }

        $rate = $this->usable($this->pairRate($from, $to))
            ?? $this->invert($this->pairRate($to, $from));

        if ($rate === null) {
            throw new SupportException("Exchange rate [{$from} -> {$to}] is not available.");
        }

        return $rate;
    }

    /**
     * Convert minor units between currencies: minor(to) = minor(from) × rate × 10^(mu(to) − mu(from)),
     * rounded once at the end.
     *
     * @param  string|null  $rate  A rate already resolved or snapshotted; resolved from the source when null
     * @param  string  $rounding  up (away from zero) / down (toward zero) / half_up
     *
     * @throws InvalidCurrencyException when either currency is not enabled system-wide
     * @throws SupportException when the rate has to be resolved and is unknown
     */
    public function convertMinor(int $minor, string $from, string $to, ?string $rate = null, string $rounding = 'half_up'): int
    {
        // Checked here too: a passed-in rate skips rate(), and the minor units still depend on both codes.
        $from = $this->assertSystemCurrency($from);
        $to = $this->assertSystemCurrency($to);

        $rate ??= $this->rate($from, $to);

        $value = bcmul((string) $minor, $rate, self::SCALE);

        $exponent = $this->minorUnit($to) - $this->minorUnit($from);

        $value = $exponent >= 0
            ? bcmul($value, bcpow('10', (string) $exponent, self::SCALE), self::SCALE)
            : bcdiv($value, bcpow('10', (string) -$exponent, self::SCALE), self::SCALE);

        return $this->round($value, $rounding);
    }

    /** When any rate was last fetched successfully; null when the table holds no fetched row. */
    public function lastFetchedAt(): ?CarbonInterface
    {
        $latest = SupportUtils::getExchangeRateModel()::query()->max('fetched_at');

        return $latest === null ? null : CarbonImmutable::parse($latest);
    }

    /** Whether the newest successful fetch lies further back than `sn-support.exchange.stale_hours`. */
    public function isStale(?int $hours = null): bool
    {
        $fetchedAt = $this->lastFetchedAt();

        if ($fetchedAt === null) {
            return true;
        }

        return $fetchedAt->lt(now()->subHours($hours ?? (int) SupportUtils::getExchangeConfig('stale_hours', 48)));
    }

    /**
     * ISO 4217 minor unit digits of a currency.
     *
     * @throws InvalidCurrencyException for a code that is not an ISO 4217 currency: guessing its digits would scale every amount by a power of ten
     */
    public function minorUnit(string $currency): int
    {
        $currency = strtoupper(trim($currency));

        try {
            return (new ISOCurrencies)->subunitFor(new Currency($currency));
        } catch (\Throwable) {
            throw InvalidCurrencyException::notIso($currency);
        }
    }

    /** Round a numeric string to an integer: up (away from zero), down (toward zero) or half_up. */
    public function round(string $value, string $rounding = 'half_up'): int
    {
        $negative = str_starts_with($value, '-');

        [$integer, $fraction] = array_pad(explode('.', ltrim($value, '-'), 2), 2, '');

        $increment = match ($rounding) {
            'up' => rtrim($fraction, '0') !== '',
            'down' => false,
            default => $fraction !== '' && $fraction[0] >= '5',
        };

        $integer = bcadd($integer, $increment ? '1' : '0');

        return (int) ($negative ? '-' . $integer : $integer);
    }

    /**
     * Normalized currency code, or an exception when the system does not enable it.
     *
     * The system set is the widest there is: business modules may narrow it per site, which is
     * theirs to check (CurrencyResolver::assertSupported()) before calling in.
     *
     * @throws InvalidCurrencyException
     */
    protected function assertSystemCurrency(string $currency): string
    {
        $currency = strtoupper(trim($currency));

        if (! CurrencyResolver::isSystemCurrency($currency)) {
            throw InvalidCurrencyException::unknown($currency, 'exchange rate');
        }

        return $currency;
    }

    /** A rate that can be calculated with, or null. */
    protected function usable(?string $rate): ?string
    {
        return $rate !== null && is_numeric($rate) && bccomp($rate, '0', 16) > 0 ? $rate : null;
    }

    /** The stored rate of one ordered pair, or null; cached until any rate is written. */
    protected function pairRate(string $from, string $to): ?string
    {
        // Missing pairs are cached too; every rate write bumps the cache generation.
        return ExchangeRateCache::remember($from, $to, function () use ($from, $to): ?string {
            try {
                return SupportUtils::getExchangeRateModel()::pair($from, $to)?->rate;
            } catch (QueryException) {
                // Before the table is migrated there is nothing to read.
                return null;
            }
        });
    }

    /** Reciprocal of a rate (1 / rate); an unusable rate yields null. */
    protected function invert(?string $rate): ?string
    {
        return ($rate = $this->usable($rate)) === null ? null : bcdiv('1', $rate, 16);
    }
}
