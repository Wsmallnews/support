<?php

namespace Wsmallnews\Support\Features\Money;

use Money\Money;

/** One amount quoted in one currency, with what produced it. */
final class FieldQuote
{
    public function __construct(
        /** The amount to charge or display. */
        public readonly Money $amount,
        /** The rate applied to reach the currency ("1" when nothing was converted). */
        public readonly string $rate,
        /** Whether the amount was converted through an exchange rate. */
        public readonly bool $converted = false,
        /** Whether a currency-specific price row supplied the amount. */
        public readonly bool $specific = false,
    ) {}

    /** Currency of the quoted amount. */
    public function currency(): string
    {
        return $this->amount->getCurrency()->getCode();
    }

    /** Minor units, for client-side totals. */
    public function minor(): int
    {
        return (int) $this->amount->getAmount();
    }
}
