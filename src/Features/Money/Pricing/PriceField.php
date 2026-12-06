<?php

namespace Wsmallnews\Support\Features\Money\Pricing;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Money\Money;
use Wsmallnews\Support\Exceptions\SupportException;
use Wsmallnews\Support\Models\Price;

/**
 * One price field of a price group: where its base value comes from and how it is shown.
 *
 * A field without a column is priced only by specific rows (no base to convert). The field name
 * is the caller's own: support stores it as given and never interprets it.
 */
final class PriceField
{
    /**
     * @param  string  $name  Field name stored in sn_prices.field (lower-case snake_case)
     * @param  string  $label  Column label
     * @param  string | null  $column  Column holding the site default currency amount, or null
     * @param  Closure | null  $base  fn (Model $row): ?Money, when the base is not the column itself (a fallback chain); defaults to the column value
     */
    public function __construct(
        public readonly string $name,
        public readonly string $label,
        public readonly ?string $column = null,
        public readonly ?Closure $base = null,
    ) {
        if (! preg_match(Price::FIELD_PATTERN, $name)) {
            throw new SupportException("Price field [{$name}] must be a lower-case snake_case name of at most 40 characters.");
        }
    }

    /**
     * Base amount, null when there is nothing to convert.
     *
     * Pass the site default currency to read the amount as that currency: base columns are bare
     * integers by definition, and the row's casts may label them with a context currency instead.
     */
    public function baseValue(Model $row, ?string $baseCurrency = null): ?Money
    {
        $value = $this->base !== null
            ? ($this->base)($row)
            : ($this->column === null ? null : $row->getAttribute($this->column));

        if (! $value instanceof Money) {
            return null;
        }

        return $baseCurrency === null
            ? $value
            : sn_money()->fromMinor((int) $value->getAmount(), $baseCurrency);
    }
}
