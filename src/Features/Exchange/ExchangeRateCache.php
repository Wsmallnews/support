<?php

namespace Wsmallnews\Support\Features\Exchange;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Short per-pair cache in front of the exchange-rate table. Keys carry a generation number
 * so one increment invalidates every pair without knowing them.
 */
class ExchangeRateCache
{
    protected const TTL = 300;

    protected const GENERATION_KEY = 'sn-support:exchange-rate:generation';

    /** @template TValue */
    public static function remember(string $from, string $to, Closure $value): mixed
    {
        return Cache::remember(static::key($from, $to), self::TTL, $value);
    }

    /** Invalidate every cached pair. */
    public static function flush(): void
    {
        Cache::forever(self::GENERATION_KEY, (int) Cache::get(self::GENERATION_KEY, 1) + 1);
    }

    protected static function key(string $from, string $to): string
    {
        return 'sn-support:exchange-rate:' . Cache::get(self::GENERATION_KEY, 1)
            . ':' . strtoupper($from) . ':' . strtoupper($to);
    }
}
