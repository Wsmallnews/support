<?php

namespace Wsmallnews\Support\Features\Exchange;

use Illuminate\Support\Facades\Cache;
use Wsmallnews\Support\Exceptions\SupportException;
use Wsmallnews\Support\Features\Money\CurrencyResolver;
use Wsmallnews\Support\Models\ExchangeRate;
use Wsmallnews\Support\Support\Utils as SupportUtils;

/**
 * Fetches one provider's quotes and stores every ordered pair among the system currencies.
 * All-or-nothing per run: a feed that does not cover every enabled currency writes nothing.
 */
class ExchangeRateSynchronizer
{
    protected const LOCK = 'sn-support:exchange-rate:sync';

    protected const LOCK_SECONDS = 600;

    /** Digits kept while deriving cross rates; the column stores 10. */
    protected const SCALE = 16;

    public function __construct(protected ExchangeRateProviderManager $providers) {}

    /**
     * @param  string  $provider  The provider's name; it is stamped on every row this run writes
     *
     * @throws SupportException when another sync is running, the feed is incomplete or a rate is unusable
     */
    public function sync(string $provider, bool $force = false): ExchangeRateSyncResult
    {
        $lock = Cache::lock(self::LOCK, self::LOCK_SECONDS);

        if (! $lock->get()) {
            throw new SupportException('An exchange rate sync is already running.');
        }

        try {
            return $this->perform($provider, $force);
        } finally {
            $lock->release();
        }
    }

    protected function perform(string $name, bool $force): ExchangeRateSyncResult
    {
        $provider = $this->providers->provider($name);

        $quotes = $provider->quotes();
        $base = $provider->baseCurrency();
        $currencies = CurrencyResolver::systemEnabled();

        $this->assertCovers($quotes, $base, $currencies);

        $threshold = (string) SupportUtils::getExchangeConfig('history_threshold', '0.001');
        $fetchedAt = now();
        $effectiveAt = $provider->effectiveAt();

        $created = $updated = $unchanged = $skipped = 0;
        $lines = [];

        foreach ($currencies as $source) {
            foreach ($currencies as $target) {
                if ($source === $target) {
                    continue;
                }

                $rate = $this->derive($quotes, $base, $source, $target);
                $pair = "{$source}:{$target}";
                $row = ExchangeRate::pair($source, $target);

                if ($row?->is_manual && ! $force) {
                    $skipped++;
                    $lines[] = ['pair' => $pair, 'rate' => (string) $row->rate, 'status' => 'manual'];

                    continue;
                }

                if ($row === null) {
                    $row = new ExchangeRate;
                    $created++;
                    $status = 'created';
                } elseif (($force && $row->is_manual) || $this->changed((string) $row->rate, $rate, $threshold)) {
                    $updated++;
                    $status = 'updated';
                } else {
                    $row->update(['fetched_at' => $fetchedAt]);
                    $unchanged++;
                    $lines[] = ['pair' => $pair, 'rate' => $rate, 'status' => 'unchanged'];

                    continue;
                }

                // A forced write hands the pair back to the provider.
                $row->saveFromProvider([
                    'source_currency' => $source,
                    'target_currency' => $target,
                    'rate' => $rate,
                    'provider' => $name,
                    'effective_at' => $effectiveAt,
                    'fetched_at' => $fetchedAt,
                    'is_manual' => false,
                ]);

                $lines[] = ['pair' => $pair, 'rate' => $rate, 'status' => $status];
            }
        }

        return new ExchangeRateSyncResult($name, $created, $updated, $unchanged, $skipped, $lines);
    }

    /** Rate from source to target through the provider's base currency, rounded half-up to the column's 10 decimals. */
    protected function derive(array $quotes, string $base, string $source, string $target): string
    {
        $rate = match (true) {
            $source === $base => $quotes[$target],
            $target === $base => bcdiv('1', $quotes[$source], self::SCALE),
            default => bcmul(bcdiv('1', $quotes[$source], self::SCALE), $quotes[$target], self::SCALE),
        };

        // 7.7 / 1.1 truncates to 6.9999…; a rate shown to merchants must read 7.
        return bcdiv(bcadd(bcmul($rate, '10000000000', 1), '0.5', 1), '10000000000', 10);
    }

    /** Whether the relative move reaches the history threshold. */
    protected function changed(string $old, string $new, string $threshold): bool
    {
        $delta = bcdiv(bcsub($new, $old, self::SCALE), $old, self::SCALE);

        return bccomp(ltrim($delta, '-'), $threshold, self::SCALE) >= 0;
    }

    protected function assertCovers(array $quotes, string $base, array $currencies): void
    {
        foreach ($currencies as $currency) {
            $rate = $quotes[$currency] ?? null;

            if ($currency !== $base && (! is_string($rate) || ! is_numeric($rate) || bccomp($rate, '0', 10) <= 0)) {
                throw new SupportException("Exchange rate feed has no usable quote for [{$currency}]; nothing was written.");
            }
        }
    }
}
