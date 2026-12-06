<?php

namespace Wsmallnews\Support\Filament\Forms;

use Closure;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Components\Section;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Wsmallnews\Support\Features\Money\MoneyManager;
use Wsmallnews\Support\Features\Money\Pricing\CurrencyPricing;
use Wsmallnews\Support\Features\Money\Pricing\Priceable;
use Wsmallnews\Support\Features\Money\Pricing\PriceField;
use Wsmallnews\Support\Features\Money\Pricing\PriceGroup;
use Wsmallnews\Support\Filament\Forms\Concerns\HasCommonFormComponents;
use Wsmallnews\Support\Filament\Forms\Concerns\HasRepeaterComponents;

/**
 * Form of one subject's currency-specific prices: a table per visible price group, one row per
 * priceable row, one money input per field. The greyed placeholder of an empty input is the
 * base amount converted at the current rate; the registered schema closure of a group
 * replaces its table.
 */
class CurrencyPricingForm
{
    use HasCommonFormComponents;
    use HasRepeaterComponents;

    public function __construct(
        protected CurrencyPricing $pricing,
        protected MoneyManager $money,
    ) {}

    /** @return array<int, mixed> */
    public function schema(Priceable $priceable, Model $subject, string $currency, string $baseCurrency): array
    {
        $sections = [];

        foreach ($this->pricing->describe($priceable, $subject, $currency, $baseCurrency) as $key => $group) {
            /** @var PriceGroup $definition */
            $definition = $group['group'];

            if ($definition->schema !== null) {
                $sections[] = ($definition->schema)($subject, $currency, $group['rows']);

                continue;
            }

            $rows = collect($group['rows'])->keyBy('key');

            $sections[] = Section::make($definition->label)
                ->description(__('sn-support::currency_pricing.section_helper', ['currency' => $currency]))
                ->schema([
                    $this->tableRepeater(
                        $key,
                        $this->columns($definition, $rows, $currency),
                        [],
                        fn (): array => [Hidden::make('row_key')],
                    )
                        ->reorderable(false)
                        ->addable(false)
                        ->deletable(false)
                        ->collapsible(false)
                        ->columnSpanFull(),
                ])
                ->columnSpanFull();
        }

        return $sections;
    }

    /** @return array<string, array{label: string, field: Closure, width?: string}> */
    protected function columns(PriceGroup $group, Collection $rows, string $currency): array
    {
        $columns = [
            'row' => [
                'label' => __('sn-support::currency_pricing.table.row'),
                'width' => '40%',
                'field' => fn () => Placeholder::make('row_label')
                    ->label(false)
                    ->content(fn (array $state): HtmlString => new HtmlString(
                        '<div class="flex flex-col"><span class="font-medium">' . e($state['label']) . '</span>'
                        . '<span class="text-sm text-gray-400">' . e(implode(' · ', $state['columns'])) . '</span></div>'
                    )),
            ],
        ];

        foreach ($group->fields as $field) {
            $columns[$field->name] = [
                'label' => $field->label,
                'field' => fn () => $this->money($field->name, $currency, $field->label)
                    ->placeholder(fn ($get): ?string => $this->reference($rows, (string) $get('row_key'), $field)),
            ];
        }

        return $columns;
    }

    /** Form state of the repeaters: the row identity, its label and each field's specific amount. */
    public function state(Priceable $priceable, Model $subject, string $currency, string $baseCurrency): array
    {
        $state = [];

        foreach ($this->pricing->describe($priceable, $subject, $currency, $baseCurrency) as $key => $group) {
            $state[$key] = array_map(function (array $row): array {
                $item = [
                    'row_key' => $row['key'],
                    'row_label' => ['label' => $row['label'], 'columns' => $row['columns']],
                ];

                foreach ($row['fields'] as $name => $field) {
                    $item[$name] = $field['specific'] === null ? null : $this->money->decimal($field['specific']);
                }

                return $item;
            }, $group['rows']);
        }

        return $state;
    }

    protected function reference(Collection $rows, string $rowKey, PriceField $field): ?string
    {
        $reference = $rows[$rowKey]['fields'][$field->name]['reference'] ?? null;

        return $reference === null ? null : $this->money->decimal($reference);
    }
}
