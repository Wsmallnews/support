<?php

namespace Wsmallnews\Support\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Wsmallnews\Support\Exceptions\SupportException;
use Wsmallnews\Support\Features\Exchange\ExchangeRateCache;
use Wsmallnews\Support\Support\Utils as SupportUtils;

/** One stored exchange rate: 1 source unit is worth `rate` target units. */
class ExchangeRate extends SupportModel
{
    protected $table = 'sn_exchange_rates';

    protected $casts = [
        'rate' => 'string',
        'effective_at' => 'datetime',
        'fetched_at' => 'datetime',
        'is_manual' => 'boolean',
    ];

    /** True only while the sync writes; any other save that changes the rate makes the row manual. */
    public bool $writtenByProvider = false;

    protected static function booted(): void
    {
        static::saving(function (self $rate): void {
            // One pair, however it was typed: "usd" must not slip past the unique key as a second currency.
            $rate->source_currency = strtoupper((string) $rate->source_currency);
            $rate->target_currency = strtoupper((string) $rate->target_currency);

            // bcmath needs a well-formed number, and a zero or negative rate would silently
            // turn every conversion into nothing.
            if (! is_numeric((string) $rate->rate) || bccomp((string) $rate->rate, '0', 10) <= 0) {
                throw new SupportException('Exchange rate must be greater than zero.');
            }

            if (blank($rate->provider)) {
                $rate->provider = 'manual';
            }

            // Whoever changes the rate owns the pair: the sync hands it to its provider, anyone
            // else makes it a manual rate that the sync leaves alone until it is forced.
            if ($rate->isDirty('rate') && ! $rate->writtenByProvider) {
                $rate->provider = 'manual';
                $rate->is_manual = true;
            }
        });

        // Every new rate value leaves a history row, whether written by the sync or by hand.
        static::created(function (self $rate): void {
            $rate->recordHistory();
            ExchangeRateCache::flush();
        });

        static::updated(function (self $rate): void {
            if ($rate->wasChanged('rate')) {
                $rate->recordHistory();
            }

            ExchangeRateCache::flush();
        });

        static::deleted(function (): void {
            ExchangeRateCache::flush();
        });
    }

    /** Row of one currency pair (source, target). */
    public static function pair(string $source, string $target): ?self
    {
        return static::query()
            ->where('source_currency', strtoupper($source))
            ->where('target_currency', strtoupper($target))
            ->first();
    }

    /**
     * Save a rate on behalf of a provider: the pair belongs to that provider afterwards.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function saveFromProvider(array $attributes): bool
    {
        $this->writtenByProvider = true;

        return $this->fill($attributes)->save();
    }

    /** Display: `1 USD = 7.2 CNY`. */
    public function format(): string
    {
        return "1 {$this->source_currency} = {$this->rate_label} {$this->target_currency}";
    }

    /** Whether the last successful fetch lies further back than `sn.support.exchange.stale_hours`. */
    public function isStale(): bool
    {
        $hours = (int) SupportUtils::getExchangeConfig('stale_hours', 48);

        return $this->fetched_at === null || $this->fetched_at->lt(now()->subHours($hours));
    }

    protected function recordHistory(): void
    {
        SupportUtils::getExchangeRateHistoryModel()::create([
            'exchange_rate_id' => $this->getKey(),
            'source_currency' => $this->source_currency,
            'target_currency' => $this->target_currency,
            'rate' => (string) $this->rate,
            'provider' => $this->provider,
            'effective_at' => $this->effective_at,
            'fetched_at' => $this->fetched_at,
        ]);
    }

    /** The rate without the decimal column's trailing zeros. */
    protected function rateLabel(): Attribute
    {
        return Attribute::get(function (): string {
            $value = (string) $this->rate;

            return str_contains($value, '.') ? rtrim(rtrim($value, '0'), '.') : $value;
        });
    }

    public function histories(): HasMany
    {
        return $this->hasMany(SupportUtils::getExchangeRateHistoryModel(), 'exchange_rate_id');
    }
}
