<?php

namespace Wsmallnews\Support\Filament\Resources\CurrencyPricing;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;
use Wsmallnews\Support\Exceptions\InvalidSiteException;
use Wsmallnews\Support\Features\Money\CurrencyResolver;
use Wsmallnews\Support\Features\Money\Pricing\Priceable;
use Wsmallnews\Support\Features\Money\Pricing\PriceableRegistry;
use Wsmallnews\Support\Features\Money\Pricing\PriceGroup;

/**
 * Currency pricing page of one priceable subject (registered through PriceableRegistry).
 *
 * The subject's base amounts are site default currency amounts; this page only edits the
 * specific prices of the other enabled currencies, which live in sn_prices. The concrete
 * resource sets the subject model and uses CanBeConfigured (registered per site through a
 * ResourceBundle), so the page lists the subjects of its own site.
 */
abstract class BaseCurrencyPricingResource extends Resource
{
    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static string | BackedEnum | null $activeNavigationIcon = Heroicon::CurrencyDollar;

    public static function getPriceable(): Priceable
    {
        return app(PriceableRegistry::class)->for(static::getModel());
    }

    /**
     * Currencies of the site this resource instance belongs to.
     *
     * A pricing resource only exists per site (it is registered through a site bundle), so a
     * missing site is a configuration error, never a reason to borrow a global currency.
     *
     * @return array{default: string, enabled: array<string>}
     */
    public static function siteCurrencies(): array
    {
        $site = is_callable([static::class, 'getSite']) ? static::getSite() : null;

        return CurrencyResolver::forSite(
            $site ?? throw InvalidSiteException::noCurrentSite('currency pricing resource'),
        );
    }

    /** Currencies that take specific prices: every enabled one but the base. */
    public static function pricingCurrencies(): array
    {
        $currencies = static::siteCurrencies();

        return array_values(array_diff($currencies['enabled'], [$currencies['default']]));
    }

    /** Currency the base columns of this resource's subjects are stored in (the site default). */
    public static function baseCurrency(): string
    {
        return static::siteCurrencies()['default'];
    }

    public static function getModelLabel(): string
    {
        return static::$modelLabel ?? __('sn-support::currency_pricing.resource.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return static::$pluralModelLabel ?? __('sn-support::currency_pricing.resource.plural_model_label');
    }

    public static function getNavigationLabel(): string
    {
        return static::$navigationLabel ?? static::getPluralModelLabel();
    }

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return static::$navigationGroup ?? static::$navigationParentItem;
    }

    public static function getEloquentQuery(): Builder
    {
        return static::getPriceable()->applyListQuery(parent::getEloquentQuery());
    }

    /** Currencies the subject has specific prices in, read from the relations eager loaded below. */
    public static function specificCurrencies(Model $subject): array
    {
        $currencies = [];

        // Hidden groups only declare base columns for the conversion command; the page never prices them
        foreach (static::visibleGroups() as $group) {
            $rows = $group->relation === null ? [$subject] : $subject->{$group->relation};

            foreach ($rows as $row) {
                foreach ($row->prices ?? [] as $price) {
                    $currencies[] = (string) $price->currency;
                }
            }
        }

        return array_values(array_unique($currencies));
    }

    /** Keep only the subjects with a specific price in one currency (in any currency when null). */
    public static function scopeWithSpecificPrices(Builder $query, ?string $currency = null): Builder
    {
        $priceable = static::getPriceable();

        return $query->where(function (Builder $query) use ($currency): void {
            foreach (static::visibleGroups() as $group) {
                $relation = $group->relation;

                $filter = fn (Builder $query): Builder => $currency === null
                    ? $query
                    : $query->where('currency', strtoupper($currency));

                if ($relation === null) {
                    $query->orWhereHas('prices', $filter);
                } else {
                    $query->orWhereHas($relation, fn (Builder $query): Builder => $query->whereHas('prices', $filter));
                }
            }
        });
    }

    /** Load each group's rows and their prices, so the list column does not query per row. */
    public static function eagerLoadSpecificPrices(Builder $query): Builder
    {
        $loads = [];

        foreach (static::visibleGroups() as $group) {
            if ($group->relation === null) {
                $loads[] = 'prices';

                continue;
            }

            $loads[$group->relation] = fn (Builder $query): Builder => $query;
            $loads[] = "{$group->relation}.prices";
        }

        return $loads === [] ? $query : $query->with($loads);
    }

    /** The price groups the page shows and prices (the hidden ones only declare conversion columns). */
    protected static function visibleGroups(): array
    {
        return array_filter(static::getPriceable()->groups, fn (PriceGroup $group): bool => $group->visible);
    }
}
