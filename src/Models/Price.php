<?php

namespace Wsmallnews\Support\Models;

use Illuminate\Database\Eloquent\Relations\MorphTo;
use Wsmallnews\Support\Casts\MoneyCast;
use Wsmallnews\Support\Exceptions\SupportException;

/**
 * One price field of an owner in one currency: a row (owner, currency, field) holds that
 * field alone; a field without a row is converted from the owner's base column (see Pricer).
 *
 * The model knows nothing about what a field means: "price" and "original_price" are names
 * chosen by the pricing package that registered the field, not by support.
 */
class Price extends SupportModel
{
    /** Field names are lower-case snake_case; the length keeps index keys sane. */
    public const FIELD_PATTERN = '/^[a-z][a-z0-9_]{0,39}$/';

    protected $table = 'sn_prices';

    protected $casts = [
        'amount' => MoneyCast::class . ':currency',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $price): void {
            // One row per owner, currency and field, however the codes were typed.
            $price->currency = strtoupper((string) $price->currency);
            $price->field = strtolower((string) $price->field);

            if (! preg_match(self::FIELD_PATTERN, (string) $price->field)) {
                throw new SupportException("Price field [{$price->field}] must be a lower-case snake_case name of at most 40 characters.");
            }
        });
    }

    public function priceable(): MorphTo
    {
        return $this->morphTo();
    }
}
