<?php

namespace Wsmallnews\Support\Features\Money;

use Illuminate\Database\Eloquent\Model;
use Money\Money;
use Wsmallnews\Support\Exceptions\SupportException;
use Wsmallnews\Support\Models\Concerns\HasPrices;

/**
 * Quote one named amount of an owner in a currency.
 *
 * A field resolves on its own: the owner's sn_prices row for that currency and field wins;
 * otherwise the base amount is used as is (same currency) or converted through the stored
 * rate, rounded once. Support knows no field by name — the caller passes one it registered.
 * Owners never fall back to each other: a variant is priced on its own.
 */
class Pricer
{
    public function __construct(protected MoneyManager $money) {}

    /**
     * @param  string  $field  The price field to look up (the name the caller registered)
     * @param  string  $currency  The currency to price in (a display or order currency)
     * @param  string  $rounding  up / down / half_up; fees round half up, discounts round down
     */
    public function quote(Model $owner, Money $base, string $currency, string $field, string $rounding = 'half_up'): FieldQuote
    {
        $currency = strtoupper($currency);
        $rate = $this->rate($base, $currency);

        return $this->resolve($owner, $base, $currency, $field, $rounding, $rate);
    }

    /**
     * Quote several fields of one owner at once, sharing one rate lookup.
     *
     * @param  array<string, Money|null>  $fields  field name => base amount (null = nothing to quote)
     * @return array<string, FieldQuote|null>
     *
     * @throws SupportException when the base amounts are not all in one currency
     */
    public function quoteMany(Model $owner, array $fields, string $currency, string $rounding = 'half_up'): array
    {
        $currency = strtoupper($currency);
        $rate = null;
        $from = null;

        foreach ($fields as $field => $base) {
            if ($base === null) {
                continue;
            }

            $code = $base->getCurrency()->getCode();

            if ($from === null) {
                $from = $code;
                $rate = $this->rate($base, $currency);
            } elseif ($code !== $from) {
                // Base amounts of one owner are site default currency amounts; a mix is a caller bug
                throw new SupportException(sprintf(
                    'Fields of [%s] must share one base currency, got [%s] and [%s].',
                    $owner::class,
                    $from,
                    $code,
                ));
            }
        }

        $rate ??= '1';

        $quotes = [];

        foreach ($fields as $field => $base) {
            $quotes[$field] = $base === null
                ? null
                : $this->resolve($owner, $base, $currency, (string) $field, $rounding, $rate);
        }

        return $quotes;
    }

    protected function resolve(Model $owner, Money $base, string $currency, string $field, string $rounding, string $rate): FieldQuote
    {
        $specific = in_array(HasPrices::class, class_uses_recursive($owner))
            ? $owner->specific($currency, $field)
            : null;

        if ($specific !== null) {
            return new FieldQuote($specific, $rate, specific: true);
        }

        if ($rate === '1') {
            return new FieldQuote($base, $rate);
        }

        return new FieldQuote($this->money->convert($base, $currency, $rounding, $rate), $rate, converted: true);
    }

    /** Rate from the base currency to the target one; "1" when they are the same. */
    protected function rate(Money $base, string $currency): string
    {
        $from = $base->getCurrency()->getCode();

        return $from === $currency ? '1' : $this->money->exchangeRate($from, $currency);
    }
}
