<?php

namespace Wsmallnews\Support\Features\Exchange\Providers;

use Carbon\CarbonInterface;

/**
 * Where fresh exchange rates come from. A provider quotes its base currency against others;
 * the synchronizer derives every other pair from those quotes.
 */
interface ExchangeRateProvider
{
    /** ISO 4217 code the quotes are expressed in, e.g. EUR for the ECB. */
    public function baseCurrency(): string;

    /**
     * Quotes keyed by ISO 4217 code: 1 base unit = rate target units, as numeric strings.
     *
     * @return array<string, string>
     */
    public function quotes(): array;

    /** When the source published these quotes; null when the source does not say. */
    public function effectiveAt(): ?CarbonInterface;
}
