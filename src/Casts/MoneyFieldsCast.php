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
 * Cast a JSON map of integer minor-unit amounts to a map of Money\Money, e.g. an order's fee
 * lines. Every entry shares the row's currency, given as a column name (":currency") or the site
 * default. Writing accepts Money objects (they must share one currency, stored in the bound column
 * when there is one) or integers in minor units.
 */
class MoneyFieldsCast implements CastsAttributes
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
     * @param  array<string, int|string>|string|null  $value  Decoded by an "array" cast, or raw JSON
     * @return array<string, Money>|null
     */
    public function get($model, string $key, $value, array $attributes)
    {
        if ($value === null) {
            return null;
        }

        $fields = is_string($value) ? json_decode($value, true) : $value;

        if (! is_array($fields)) {
            throw new InvalidArgumentException(sprintf('%s::$%s must hold a JSON object of minor-unit amounts.', get_class($model), $key));
        }

        $currency = new Currency($this->currencyCode($attributes));
        $moneys = [];

        foreach ($fields as $name => $amount) {
            if (! is_int($amount) && ! (is_string($amount) && preg_match('/^-?\d+$/', $amount))) {
                throw new InvalidArgumentException(sprintf('%s::$%s.%s must hold integer minor units, got [%s].', get_class($model), $key, $name, get_debug_type($amount)));
            }

            $moneys[$name] = new Money((string) $amount, $currency);
        }

        return $moneys;
    }

    /**
     * Transform the attribute to its underlying model values.
     *
     * @param  Model  $model
     * @param  array<string, Money|int>|null  $value
     * @return array
     *
     * @throws InvalidArgumentException
     */
    public function set($model, string $key, $value, array $attributes)
    {
        if ($value === null) {
            return [$key => null];
        }

        if (! is_array($value)) {
            throw new InvalidArgumentException(sprintf('%s::$%s expects an array of Money or integer minor units, got [%s].', get_class($model), $key, get_debug_type($value)));
        }

        $fields = [];
        $code = null;

        foreach ($value as $name => $amount) {
            if ($amount instanceof Money) {
                if ($code !== null && $code !== $amount->getCurrency()->getCode()) {
                    throw new InvalidArgumentException(sprintf('%s::$%s must not mix currencies.', get_class($model), $key));
                }

                $code = $amount->getCurrency()->getCode();
                $fields[$name] = (int) $amount->getAmount();
            } elseif (is_int($amount)) {
                $fields[$name] = $amount;
            } else {
                throw new InvalidArgumentException(sprintf('%s::$%s.%s expects Money or integer minor units, got [%s].', get_class($model), $key, $name, get_debug_type($amount)));
            }
        }

        $values = [$key => json_encode($fields)];

        if ($this->currency !== null && $code !== null) {
            $values[$this->currency] = $code;
        }

        return $values;
    }

    /** The row's currency code: the bound column, else the site owning the row, else the context. */
    protected function currencyCode(array $attributes): string
    {
        $code = $this->currency === null ? null : ($attributes[$this->currency] ?? null);
        $code = strtoupper((string) ($code ?? ''));

        return $code !== ''
            ? $code
            : (CurrencyResolver::forScope($attributes['scope_type'] ?? null, $attributes['scope_id'] ?? null)
                ?? app(MoneyManager::class)->defaultCurrency());
    }
}
