<?php

namespace Wsmallnews\Support\Filament\Forms\Concerns;

use Closure;
use Filament\Forms;
use Livewire\Component;
use Money\Money;
use Wsmallnews\Support\Features\Money\PanelCurrency;

/**
 * Shared form component factories: enum toggles, the order_column input and the money input.
 * See the Filament conventions section of the core guidelines.
 */
trait HasCommonFormComponents
{
    /**
     * Enum ToggleButtons (inline, grouped, defaulting to the first case). Intended for status
     * fields; other enums should override the label at the call site.
     *
     * @param  class-string<\BackedEnum>  $enumClass  Enum class
     * @param  string  $field  Column name
     * @param  string | null  $label  Field label, defaults to the translation
     */
    public static function enumsToggleButtons(string $enumClass, string $field = 'status', ?string $label = null): Forms\Components\ToggleButtons
    {
        return Forms\Components\ToggleButtons::make($field)
            ->label($label ?? __('sn-support::support.form_components.status.label'))
            ->inline()
            ->grouped()
            ->options($enumClass)
            ->default($enumClass::cases()[0] ?? null);
    }

    /**
     * order_column input (integer, min 0, left empty to append at the end).
     *
     * @param  string  $field  Column name
     * @param  string | null  $label  Field label, defaults to the translation
     */
    public static function orderColumnInput(string $field = 'order_column', ?string $label = null): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make($field)
            ->label($label ?? __('sn-support::support.form_components.order_column.label'))
            ->integer()
            ->minValue(0)
            ->helperText(__('sn-support::support.form_components.order_column.helper'));
    }

    /**
     * Money input for a MoneyCast column: the user types the real amount ("10" is 10 yuan),
     * the field shows the currency symbol, and the saved state is a Money object in minor
     * units. The form state stays a decimal string between requests.
     *
     * @param  string  $field  Column name
     * @param  string | Closure | null  $currency  ISO code, or a closure such as fn ($get) => $get('currency'); defaults to the site currency
     * @param  string | null  $label  Field label, defaults to the translation
     */
    public static function money(string $field = 'price', string | Closure | null $currency = null, ?string $label = null): Forms\Components\TextInput
    {
        $resolveCurrency = function (Forms\Components\TextInput $fieldInstance) use ($currency): string {
            $code = $fieldInstance->evaluate($currency)
                ?? $fieldInstance->evaluate(fn (?Component $livewire = null): ?string => PanelCurrency::of($livewire));

            return strtoupper((string) ($code ?? sn_money()->defaultCurrency()));
        };

        return Forms\Components\TextInput::make($field)
            ->label($label ?? __('sn-support::support.form_components.money.label'))
            ->inputMode('decimal')
            ->prefix(function (Forms\Components\TextInput $fieldInstance) use ($resolveCurrency): string {
                return sn_money()->symbol($resolveCurrency($fieldInstance));
            })
            ->rule(function (Forms\Components\TextInput $fieldInstance) use ($resolveCurrency): string {
                $digits = sn_money()->minorUnit($resolveCurrency($fieldInstance));

                // 0 位小数的币种（JPY 等）不能拼出 \d{1,0}——那是非法量词，PCRE 会直接报错
                return $digits > 0
                    ? 'regex:/^\d+(\.\d{1,' . $digits . '})?$/'
                    : 'regex:/^\d+$/';
            })
            ->formatStateUsing(function ($state, Forms\Components\TextInput $fieldInstance) use ($resolveCurrency) {
                if ($state instanceof Money) {
                    return sn_money()->decimal($state);
                }

                // Integer state is minor units from a fresh model or a default
                return is_int($state) ? sn_money()->decimal(sn_money()->fromMinor($state, $resolveCurrency($fieldInstance))) : $state;
            })
            ->dehydrateStateUsing(function ($state, Forms\Components\TextInput $fieldInstance) use ($resolveCurrency) {
                if ($state === null || $state === '') {
                    return null;
                }

                return sn_money()->fromDecimal((string) $state, $resolveCurrency($fieldInstance));
            });
    }
}
