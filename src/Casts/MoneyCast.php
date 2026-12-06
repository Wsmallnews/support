<?php

namespace Wsmallnews\Support\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Money\Currency;
use Money\Money;
use Wsmallnews\Support\Features\Money\CurrencyResolver;
use Wsmallnews\Support\Features\Money\MoneyManager;

/**
 * Cast an integer minor-unit column to Money\Money. An optional binding (":currency") names the
 * column holding the row's currency code, or a relation path such as "product.currency" for rows
 * that follow their owner (read-only: the owner keeps the currency). Without a binding, or when
 * the bound value is empty, the site default currency applies. Reading is strict: only integer minor units are accepted. Writing accepts Money (its
 * currency is stored in the bound column when there is one) or an integer in minor units.
 * See the Money section of the README.
 */
class MoneyCast implements CastsAttributes
{
    /**
     * The name of the column holding the row's currency code.
     *
     * @var string|null
     */
    protected $currency;

    /** Instantiate the class. */
    public function __construct(?string $currency = null)
    {
        $this->currency = $currency;
    }

    /**
     * Transform the attribute from the underlying model values.
     *
     * @param  Model  $model
     * @param  mixed  $value
     * @return Money|null
     */
    public function get($model, string $key, $value, array $attributes)
    {
        if ($value === null) {
            return null;
        }

        if (! is_int($value) && ! (is_string($value) && preg_match('/^-?\d+$/', $value))) {
            throw new InvalidArgumentException(sprintf('%s::$%s must hold integer minor units, got [%s].', get_class($model), $key, gettype($value)));
        }

        return new Money((string) $value, new Currency($this->currencyCode($model, $attributes)));
    }

    /**
     * Transform the attribute to its underlying model values.
     *
     * @param  Model  $model
     * @param  mixed  $value
     * @return array
     *
     * @throws InvalidArgumentException
     */
    public function set($model, string $key, $value, array $attributes)
    {
        if ($value === null) {
            return [$key => null];
        }

        if ($value instanceof Money) {
            $amount = $value->getAmount();
        } elseif (is_int($value)) {
            $amount = (string) $value;
        } else {
            throw new InvalidArgumentException(sprintf('%s::$%s expects Money or integer minor units, got [%s].', get_class($model), $key, get_debug_type($value)));
        }

        // A bound column takes the value's currency; an integer alone keeps the row's currency.
        // A bound relation path ("product.currency") is read-only: the owner keeps the currency.
        if ($this->currency === null || str_contains($this->currency, '.')) {
            return [$key => $amount];
        }

        return $value instanceof Money
            ? [$key => $amount, $this->currency => $value->getCurrency()->getCode()]
            : [$key => $amount];
    }

    /**
     * The row's currency code. The binding names a column of this row, or a relation path such
     * as "product.currency" for rows that follow their owner; with neither, the site owning the
     * row's data space (its scope pair) decides, and only a row outside every site falls back
     * to the current context — which fails loudly when there is none.
     */
    protected function currencyCode(Model $model, array $attributes): string
    {
        $code = match (true) {
            $this->currency === null => null,
            str_contains($this->currency, '.') => data_get($model, $this->currency),
            default => $attributes[$this->currency] ?? null,
        };

        $code = strtoupper((string) ($code ?? ''));

        return $code !== ''
            ? $code
            : (CurrencyResolver::forScope($attributes['scope_type'] ?? null, $attributes['scope_id'] ?? null)
                ?? app(MoneyManager::class)->defaultCurrency());
    }
}
