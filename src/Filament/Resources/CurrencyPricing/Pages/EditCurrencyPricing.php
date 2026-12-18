<?php

namespace Wsmallnews\Support\Filament\Resources\CurrencyPricing\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Url;
use Wsmallnews\Support\Features\Money\Pricing\CurrencyPricing;
use Wsmallnews\Support\Filament\Forms\CurrencyPricingForm;
use Wsmallnews\Support\Filament\Resources\Concerns\Pages\ForwardsResourceDataSpace;

/**
 * Edits the currency-specific prices of one subject in one currency (chosen in the header).
 * The form is built from the subject's price groups; saving writes or drops sn_prices rows.
 *
 * The panel binds its site in SiteContext; the resource resolves the base currency from it.
 */
class EditCurrencyPricing extends EditRecord
{
    use ForwardsResourceDataSpace;

    /** Currency being priced; null falls back to the first currency that takes specific prices. */
    #[Url]
    public ?string $currency = null;

    public function mount(int | string $record): void
    {
        $this->currency = $this->resolveCurrency($this->currency);

        parent::mount($record);
    }

    public function switchCurrency(?string $currency): void
    {
        $this->currency = $this->resolveCurrency($currency);

        $this->fillForm();
    }

    public function form(Schema $schema): Schema
    {
        // A site with one enabled currency has nothing to price specifically.
        if (! in_array($this->currency, static::getResource()::pricingCurrencies(), true)) {
            return $schema->schema([
                Placeholder::make('single_currency')
                    ->label(false)
                    ->content(__('sn-support::currency_pricing.single_currency')),
            ]);
        }

        return $schema->schema(app(CurrencyPricingForm::class)->schema(
            static::getResource()::getPriceable(),
            $this->getRecord(),
            (string) $this->currency,
            static::getResource()::baseCurrency(),
        ));
    }

    protected function resolveCurrency(?string $currency): string
    {
        $options = static::getResource()::pricingCurrencies();
        $currency = strtoupper((string) $currency);

        return in_array($currency, $options, true) ? $currency : ($options[0] ?? static::getResource()::siteCurrencies()['default']);
    }

    protected function fillForm(): void
    {
        $this->callHook('beforeFill');

        $this->form->fill(app(CurrencyPricingForm::class)->state(
            static::getResource()::getPriceable(),
            $this->getRecord(),
            (string) $this->currency,
            static::getResource()::baseCurrency(),
        ));

        $this->callHook('afterFill');
    }

    protected function getHeaderActions(): array
    {
        return array_map(fn (string $code): Action => Action::make("currency_{$code}")
            ->label($code)
            ->color($code === $this->currency ? 'primary' : 'gray')
            ->disabled($code === $this->currency)
            ->action(fn (): mixed => $this->switchCurrency($code)), static::getResource()::pricingCurrencies());
    }

    public function getSubheading(): ?string
    {
        return static::getResource()::getPriceable()->resolveLabel($this->getRecord());
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        app(CurrencyPricing::class)->save(static::getResource()::getPriceable(), $record, (string) $this->currency, $data);

        return $record;
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return __('sn-support::currency_pricing.saved', ['currency' => $this->currency]);
    }

    protected function getSavedNotification(): ?Notification
    {
        return parent::getSavedNotification()?->body(__('sn-support::currency_pricing.saved_body'));
    }
}
