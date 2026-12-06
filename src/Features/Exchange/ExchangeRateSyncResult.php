<?php

namespace Wsmallnews\Support\Features\Exchange;

/** Outcome of one sync run: counters plus one line per currency pair. */
class ExchangeRateSyncResult
{
    /** @param  array<int, array{pair: string, rate: string, status: string}>  $lines */
    public function __construct(
        public readonly string $provider,
        public readonly int $created,
        public readonly int $updated,
        public readonly int $unchanged,
        public readonly int $skipped,
        public readonly array $lines,
    ) {}

    public function summary(): string
    {
        return "{$this->created} created, {$this->updated} updated, {$this->unchanged} unchanged, {$this->skipped} manual skipped";
    }
}
