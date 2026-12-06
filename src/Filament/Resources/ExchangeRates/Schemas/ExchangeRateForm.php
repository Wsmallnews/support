<?php

namespace Wsmallnews\Support\Filament\Resources\ExchangeRates\Schemas;

use Filament\Forms;
use Filament\Schemas;
use Filament\Schemas\Schema;

class ExchangeRateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Schemas\Components\Section::make()->schema(static::baseFields())->columns(3)->columnSpanFull(),
        ]);
    }

    /**
     * @return array<int, mixed>
     */
    public static function baseFields(): array
    {
        return [
            static::sourceCurrencyField(),
            static::targetCurrencyField(),
            static::rateField(),
            static::isManualField()->columnSpanFull(),
        ];
    }

    public static function sourceCurrencyField(): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('source_currency')
            ->label(__('sn-support::exchange_rate.form.source_currency'))
            ->helperText(__('sn-support::exchange_rate.form.source_currency_helper'))
            ->required()
            ->maxLength(3)
            ->rules(['alpha']);
    }

    public static function targetCurrencyField(): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('target_currency')
            ->label(__('sn-support::exchange_rate.form.target_currency'))
            ->helperText(__('sn-support::exchange_rate.form.target_currency_helper'))
            ->required()
            ->maxLength(3)
            ->rules(['alpha']);
    }

    public static function rateField(): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('rate')
            ->label(__('sn-support::exchange_rate.form.rate'))
            ->helperText(__('sn-support::exchange_rate.form.rate_helper'))
            ->required()
            ->numeric()
            // decimal(24, 10): 14 integer digits, at most 10 decimals; at least one digit is non-zero
            ->rules(['regex:/^(?=.*[1-9])\d{1,14}(\.\d{1,10})?$/']);
    }

    public static function isManualField(): Forms\Components\Toggle
    {
        return Forms\Components\Toggle::make('is_manual')
            ->label(__('sn-support::exchange_rate.form.is_manual'))
            ->helperText(__('sn-support::exchange_rate.form.is_manual_helper'))
            ->default(true);
    }
}
