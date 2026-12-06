<?php

namespace Wsmallnews\Support\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Money\Money;
use Wsmallnews\Support\Exceptions\SupportException;
use Wsmallnews\Support\Models\Price;
use Wsmallnews\Support\Support\Utils as SupportUtils;

/**
 * Currency-specific prices of an owner, one row per (currency, field). The owner's own price
 * columns hold the site default currency amount; a row here overrides one named field for one
 * currency, and a field without a row is converted from its base column (see Pricer).
 *
 * The trait is deliberately dumb: it stores field => amount and knows no field by name, so a
 * caller always passes the field it means and the currency that amount is expressed in.
 */
trait HasPrices
{
    /** Prices belong to their owner: force-deleting the owner deletes them (morphs do not cascade). */
    public static function bootHasPrices(): void
    {
        if (in_array(SoftDeletes::class, class_uses_recursive(static::class))) {
            // forceDeleting() is a SoftDeletes helper; soft-deleted owners keep their prices so a restore brings them back
            static::forceDeleting(function (Model $model): void {
                $model->prices()->delete();
            });
        } else {
            static::deleting(function (Model $model): void {
                $model->prices()->delete();
            });
        }
    }

    /** The owner's specific value of one field in one currency, null when that field is priced by conversion. */
    public function specific(string $currency, string $field): ?Money
    {
        return $this->specifics($currency)[$field] ?? null;
    }

    /** Every specific field of one currency: field name => Money. */
    public function specifics(string $currency): array
    {
        $currency = strtoupper($currency);

        return $this->prices
            ->filter(fn (Model $price): bool => strtoupper((string) $price->currency) === $currency)
            ->mapWithKeys(fn (Model $price): array => [(string) $price->field => $price->amount])
            ->all();
    }

    /** Set or replace one specific field of one currency. */
    public function setSpecific(string $currency, string $field, Money $amount): void
    {
        $this->assertCurrency($currency, $amount);

        $row = $this->priceRowFor($currency, $field)
            ?? $this->prices()->make(['currency' => strtoupper($currency), 'field' => $field]);

        $row->fill(['amount' => $amount])->save();

        $this->unsetRelation('prices');
    }

    /**
     * Set several fields of one currency at once; a null value drops that field (back to
     * conversion). Every amount must be in the given currency.
     *
     * @param  array<string, Money|null>  $fields  field name => amount
     */
    public function setSpecifics(string $currency, array $fields): void
    {
        foreach ($fields as $field => $amount) {
            if ($amount === null) {
                $this->forgetSpecific($currency, (string) $field);

                continue;
            }

            $this->setSpecific($currency, (string) $field, $amount);
        }
    }

    /** Drop specific fields of one currency (one field, or all of them); they are priced by conversion again. */
    public function forgetSpecific(string $currency, ?string $field = null): void
    {
        $query = $this->prices()->where('currency', strtoupper($currency));

        if ($field !== null) {
            $query->where('field', strtolower($field));
        }

        $query->delete();

        $this->unsetRelation('prices');
    }

    /** Eager load the prices with the owner, so listing does not query per row. */
    public function scopeWithPrices($query)
    {
        return $query->with('prices');
    }

    /** Polymorphic relation to the price rows. */
    public function prices(): MorphMany
    {
        return $this->morphMany(SupportUtils::getPriceModel(), 'priceable');
    }

    /** A row never mixes currencies: the amount must be expressed in the currency it is filed under. */
    protected function assertCurrency(string $currency, Money $amount): void
    {
        $code = $amount->getCurrency()->getCode();

        if ($code !== strtoupper($currency)) {
            throw new SupportException("A [{$code}] amount cannot be stored as a [{$currency}] specific price.");
        }
    }

    protected function priceRowFor(string $currency, string $field): ?Model
    {
        $currency = strtoupper($currency);
        $field = strtolower($field);

        return $this->prices->first(fn (Model $price): bool => strtoupper((string) $price->currency) === $currency
            && strtolower((string) $price->field) === $field);
    }
}
