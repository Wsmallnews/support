<?php

namespace Wsmallnews\Support\Features\Money;

use Illuminate\Support\Number;
use InvalidArgumentException;
use Money\Currencies\ISOCurrencies;
use Money\Currency;
use Money\Formatter\DecimalMoneyFormatter;
use Money\Money;
use Money\Parser\DecimalMoneyParser;
use Wsmallnews\Support\Exceptions\SupportException;
use Wsmallnews\Support\Features\Exchange\ExchangeRateService;

/**
 * Single entry point for money handling: every value is a Money\Money in integer
 * minor units, floats never take part in arithmetic. See the Money section of the README.
 */
class MoneyManager
{
    public function __construct(protected ExchangeRateService $exchangeRates) {}

    /** Currency a bare amount belongs to: the current site's module default, else the system default. */
    public function defaultCurrency(): string
    {
        return app(CurrencyResolver::class)->default();
    }

    /** Minor-unit digits of a currency (CNY 2, JPY 0, KWD 3); unknown ISO codes are rejected. */
    public function minorUnit(string $currency): int
    {
        return $this->exchangeRates->minorUnit($currency);
    }

    /** Currency codes the system enabled, upper-cased. */
    public function currencies(): array
    {
        return CurrencyResolver::systemEnabled();
    }

    /**
     * Normalise to Money: Money passes through, int is read as minor units. Scalars are never
     * guessed (a decimal string would otherwise be silently truncated to an int): use
     * fromDecimal() for user input.
     *
     * @throws InvalidArgumentException
     */
    public function of(mixed $value, ?string $currency = null): Money
    {
        if ($value instanceof Money) {
            return $value;
        }

        if (! is_int($value)) {
            throw new InvalidArgumentException('Money expects a Money object or integer minor units, got ' . get_debug_type($value) . '.');
        }

        return $this->fromMinor($value, $currency);
    }

    /** Build from integer minor units. */
    public function fromMinor(int $minor, ?string $currency = null): Money
    {
        return new Money($minor, $this->currency($currency));
    }

    /**
     * Build from a decimal major-unit value such as "12.34" (user input, form state, exports).
     * More digits than the currency has are rounded half up.
     */
    public function fromDecimal(int | string $decimal, ?string $currency = null): Money
    {
        $currency = $this->currency($currency);

        if (is_string($decimal) && ! preg_match('/^-?\d*(\.\d+)?$/', $decimal)) {
            throw new InvalidArgumentException("Decimal money expects a plain number, got [{$decimal}].");
        }

        return (new DecimalMoneyParser(new ISOCurrencies))->parse((string) $decimal, $currency);
    }

    /** Integer minor units. */
    public function minor(Money $money): int
    {
        return (int) $money->getAmount();
    }

    /** Decimal string such as "12.34", scaled to the currency. */
    public function decimal(Money $money): string
    {
        return (new DecimalMoneyFormatter(new ISOCurrencies))->format($money);
    }

    /** Throw when the values do not share one currency. */
    public function assertSameCurrency(Money ...$moneys): void
    {
        $currencies = array_unique(array_map(fn (Money $money) => $money->getCurrency()->getCode(), $moneys));

        if (count($currencies) > 1) {
            throw new SupportException('Money operations require identical currencies, got: ' . implode(', ', $currencies));
        }
    }

    /** Add values of one currency. */
    public function add(Money ...$moneys): Money
    {
        $this->assertSameCurrency(...$moneys);

        $total = array_shift($moneys);

        return $moneys === [] ? $total : $total->add(...$moneys);
    }

    /** Subtract, the first argument is the minuend. */
    public function subtract(Money $minuend, Money ...$subtrahends): Money
    {
        $this->assertSameCurrency($minuend, ...$subtrahends);

        return $subtrahends === [] ? $minuend : $minuend->subtract(...$subtrahends);
    }

    /** Add a list of values; an empty list is zero in the given currency. */
    public function sum(array $moneys, ?string $currency = null): Money
    {
        return $moneys === [] ? $this->fromMinor(0, $currency) : $this->add(...array_values($moneys));
    }

    /**
     * Multiply by an integer quantity or a decimal ratio such as "0.85"; the result is rounded
     * once, at the end. Negative factors are rejected.
     *
     * @param  string  $rounding  up / down / half_up / half_down / half_even
     */
    public function multiply(Money $money, int | string $factor, string $rounding = 'half_up'): Money
    {
        if (! is_int($factor) && ! preg_match('/^\d+(\.\d+)?$/', (string) $factor)) {
            throw new SupportException('Money multiply expects a non-negative integer or decimal ratio.');
        }

        if (bccomp((string) $factor, '0', 16) < 0) {
            throw new SupportException('Money multiply factor must not be negative.');
        }

        return $money->multiply((string) $factor, static::roundingMode($rounding));
    }

    /**
     * Split by ratios with remainder distribution, so the total is preserved exactly.
     * E.g. allocate(10000, [1, 1, 1]) => [3334, 3333, 3333].
     *
     * @param  array<int, int>  $ratios
     * @return array<int, Money>
     */
    public function allocate(Money $money, array $ratios): array
    {
        if (array_filter($ratios, fn ($ratio) => $ratio < 0) || array_sum($ratios) === 0) {
            throw new SupportException('Money allocate ratios must be non-negative and not all zero.');
        }

        return $money->allocate($ratios);
    }

    public function isNegative(Money $money): bool
    {
        return $money->isNegative();
    }

    public function isZero(Money $money): bool
    {
        return $money->isZero();
    }

    public function isPositive(Money $money): bool
    {
        return $money->isPositive();
    }

    /** Whether both values have the same currency and amount. */
    public function equals(Money $a, Money $b): bool
    {
        return $a->equals($b);
    }

    public function greaterThan(Money $a, Money $b): bool
    {
        return $a->greaterThan($b);
    }

    public function lessThan(Money $a, Money $b): bool
    {
        return $a->lessThan($b);
    }

    /** Rate from one major unit of a currency to another (numeric string); throws when neither direction is known. */
    public function exchangeRate(string $from, string $to): string
    {
        return $this->exchangeRates->rate($from, $to);
    }

    /**
     * Convert minor units between currencies, rounded once at the end.
     *
     * @param  string  $rounding  up / down / half_up
     * @param  string|null  $rate  A rate already resolved or snapshotted; resolved from the source when null
     */
    public function convertMinor(int $minor, string $from, string $to, string $rounding = 'half_up', ?string $rate = null): int
    {
        return $this->exchangeRates->convertMinor($minor, $from, $to, $rate, $rounding);
    }

    /**
     * Convert a value to another currency; the result carries the target currency.
     *
     * @param  string  $rounding  up / down / half_up
     * @param  string|null  $rate  A rate already resolved or snapshotted; resolved from the source when null
     */
    public function convert(Money $money, string $to, string $rounding = 'half_up', ?string $rate = null): Money
    {
        return $this->fromMinor(
            $this->convertMinor($this->minor($money), $money->getCurrency()->getCode(), $to, $rounding, $rate),
            $to,
        );
    }

    /** Whether the stored rates are older than `sn-support.exchange.stale_hours`; callers decide what to do. */
    public function isExchangeRateStale(?int $hours = null): bool
    {
        return $this->exchangeRates->isStale($hours);
    }

    /** Display with symbol, e.g. ¥1,234.56; the currency decides the decimal digits. */
    public function format(Money $money, ?string $locale = null): string
    {
        return Number::currency(
            (float) $this->decimal($money),
            $money->getCurrency()->getCode(),
            $locale,
            $this->minorUnit($money->getCurrency()->getCode()),
        );
    }

    /**
     * Symbol and grouped amount separately, both resolved from the same currency and locale.
     *
     * @return array{symbol: string, amount: string}
     */
    public function formatParts(Money $money, ?string $locale = null): array
    {
        return [
            'symbol' => $this->symbol($money->getCurrency()->getCode(), $locale),
            'amount' => Number::format((float) $this->decimal($money), precision: $this->minorUnit($money->getCurrency()->getCode()), locale: $locale),
        ];
    }

    /**
     * Currency symbol ("¥", "US$"): whatever the locale's currency formatter prints around the digits.
     */
    public function symbol(?string $currency = null, ?string $locale = null): string
    {
        $zero = Number::currency(0, $currency ?? $this->defaultCurrency(), $locale);

        return trim((string) preg_replace('/[\d.,\s]+/u', '', $zero));
    }

    /** Map a rounding name to a moneyphp rounding mode. */
    public static function roundingMode(string $rounding): int
    {
        return match ($rounding) {
            'up' => Money::ROUND_UP,
            'down' => Money::ROUND_DOWN,
            'half_up' => Money::ROUND_HALF_UP,
            'half_down' => Money::ROUND_HALF_DOWN,
            'half_even' => Money::ROUND_HALF_EVEN,
            default => throw new SupportException("Unknown money rounding mode [{$rounding}]."),
        };
    }

    /** Resolve a currency instance; null falls back to the default currency. */
    protected function currency(?string $currency): Currency
    {
        return new Currency(strtoupper($currency ?? $this->defaultCurrency()));
    }
}
