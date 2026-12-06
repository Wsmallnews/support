<?php

namespace Wsmallnews\Support\Features\Money\Pricing;

use Illuminate\Database\Eloquent\Model;
use Money\Money;
use Wsmallnews\Support\Exceptions\SupportException;
use Wsmallnews\Support\Features\Money\MoneyManager;
use Wsmallnews\Support\Models\Concerns\HasPrices;

/**
 * Reads and writes the currency-specific prices of a subject's rows, for the pricing page.
 *
 * Reading: every row of every visible group with, per field, its base amount (site default
 * currency), its specific amount in the target currency and the converted reference the page
 * shows as a placeholder. Writing: a filled field becomes a sn_prices row, an empty one drops it.
 */
class CurrencyPricing
{
    public function __construct(protected MoneyManager $money) {}

    /**
     * The subject reloaded with its groups' rows and their prices.
     *
     * @param  bool  $applyGroupQueries  false loads every row of the relation, not only the rows the page shows
     *
     * @throws SupportException when a group's rows do not use HasPrices
     */
    public function loadSubject(Priceable $priceable, Model $subject, bool $applyGroupQueries = true): Model
    {
        $subject = $priceable->applyEditQuery($priceable->model::query()->whereKey($subject->getKey()))->firstOrFail();

        $loads = [];

        foreach ($priceable->groups as $group) {
            if ($group->relation === null) {
                continue;
            }

            $query = $group->query;
            $loads[$group->relation] = $query !== null && $applyGroupQueries ? $query : fn ($relation) => $relation;

            $this->assertPriceable($priceable, $group, $subject->{$group->relation}()->getRelated());
        }

        $subject->load($loads);
        $subject->loadMissing(array_map(fn (string $relation): string => "{$relation}.prices", array_keys($loads)));

        // Only a visible self group is priced from the page; a hidden one just declares the
        // subject's own base columns for the conversion command and may sit on a model without HasPrices.
        if (($self = $priceable->group(PriceGroup::SELF)) !== null && $self->visible) {
            $this->assertPriceable($priceable, $self, $subject);
            $subject->loadMissing('prices');
        }

        return $subject;
    }

    /**
     * Rows of every visible group, described for one currency.
     *
     * @param  string  $baseCurrency  Currency the base columns are stored in (the site default); always explicit,
     *                                because a panel has no site context of its own
     * @return array<string, array{group: PriceGroup, rows: array<int, array{row: Model, key: string, label: string, columns: array<string, string>, fields: array<string, array{label: string, base: ?Money, specific: ?Money, reference: ?Money}>}>}>
     */
    public function describe(Priceable $priceable, Model $subject, string $currency, string $baseCurrency): array
    {
        $subject = $this->loadSubject($priceable, $subject);
        $currency = strtoupper($currency);
        $baseCurrency = strtoupper($baseCurrency);
        $described = [];

        foreach ($priceable->groups as $key => $group) {
            if (! $group->visible) {
                continue;
            }

            $rows = [];

            foreach ($this->rowsOf($group, $subject) as $row) {
                $fields = [];

                foreach ($group->fields as $field) {
                    $base = $field->baseValue($row, $baseCurrency);
                    $specific = $row->specific($currency, $field->name);

                    $fields[$field->name] = [
                        'label' => $field->label,
                        'base' => $base,
                        'specific' => $specific,
                        'reference' => $this->reference($base, $currency),
                    ];
                }

                $rows[] = [
                    'row' => $row,
                    'key' => (string) $row->getKey(),
                    'label' => $group->resolveRowLabel($row, $subject),
                    'columns' => $group->resolveRowColumns($row),
                    'fields' => $fields,
                ];
            }

            $described[$key] = ['group' => $group, 'rows' => $rows];
        }

        return $described;
    }

    /**
     * Save the submitted fields, keyed by group: each group holds the items of its repeater,
     * every item carrying its row key and, per field, an amount (a Money or a decimal string in
     * the target currency). An empty amount drops the row. A field missing from an item is left
     * untouched (a custom schema may not show every field).
     */
    public function save(Priceable $priceable, Model $subject, string $currency, array $input): void
    {
        $currency = strtoupper($currency);
        $subject = $this->loadSubject($priceable, $subject);

        foreach ($priceable->groups as $key => $group) {
            if (! $group->visible) {
                continue;
            }

            // A repeater submits its items under random keys: each item carries its row key
            $items = collect($input[$key] ?? [])
                ->mapWithKeys(fn (array $item, int | string $itemKey): array => [(string) ($item['row_key'] ?? $itemKey) => $item])
                ->all();

            foreach ($this->rowsOf($group, $subject) as $row) {
                $rowInput = $items[$row->getKey()] ?? [];

                foreach ($group->fields as $field) {
                    if (! array_key_exists($field->name, $rowInput)) {
                        continue;
                    }

                    $amount = $rowInput[$field->name];

                    if ($amount instanceof Money) {
                        $row->setSpecific($currency, $field->name, $amount);
                    } elseif (is_string($amount) && trim($amount) !== '') {
                        $row->setSpecific($currency, $field->name, $this->money->fromDecimal(trim($amount), $currency));
                    } else {
                        $row->forgetSpecific($currency, $field->name);
                    }
                }
            }
        }
    }

    /** The converted base amount shown as the reference next to an empty field. */
    public function reference(?Money $base, string $currency): ?Money
    {
        if ($base === null) {
            return null;
        }

        $from = $base->getCurrency()->getCode();

        if ($from === $currency) {
            return $base;
        }

        return $this->money->convert($base, $currency, 'half_up', $this->money->exchangeRate($from, $currency));
    }

    protected function rowsOf(PriceGroup $group, Model $subject): array
    {
        return $group->relation === null ? [$subject] : $subject->{$group->relation}->all();
    }

    protected function assertPriceable(Priceable $priceable, PriceGroup $group, Model $row): void
    {
        if (! in_array(HasPrices::class, class_uses_recursive($row))) {
            throw new SupportException(sprintf(
                'Price group [%s] of [%s] lists rows of [%s], which must use the HasPrices trait.',
                $group->key(),
                $priceable->model,
                $row::class,
            ));
        }
    }
}
