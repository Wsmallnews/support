<?php

namespace Wsmallnews\Support\Filament\Forms\Concerns;

use Closure;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Component as FormComponent;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Support\Enums\IconSize;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Js;
use Illuminate\Support\Str;
use Livewire\Component;

use function Filament\Support\generate_icon_html;

/**
 * Optional repeater views shared by every package: native Repeater instances,
 * only the rendering template is swapped via ->view() (Filament's official
 * per-field channel — no global override, mechanisms stay 100% native).
 *
 * Column definition shape (tableRepeater):
 *     key => [
 *         'label' => string,
 *         'width' => string,                       // optional table header width
 *         'toggleable' => bool,                    // optional, user may hide it
 *         'visible' => Closure(Component $livewire, ...$context): bool, // optional
 *         'field' => Closure(...$context): \Filament\Forms\Components\Component,
 *     ]
 */
trait HasRepeaterComponents
{
    /**
     * Row-grid repeater: the table-mode alternative for column-shaped repeatable
     * forms (spec values, variant combinations, …). Columns come from the native
     * ->table(TableColumn...) API — labels and widths feed the row's column caps,
     * and every cell carries its data-label for narrow-container degradation.
     * Rows keep x-sortable, native add/delete/clone actions and column settings.
     */
    public static function gridRepeater(string | Closure | null $name = null): Repeater
    {
        return Repeater::make($name)
            ->view('sn-support::filament.forms.repeater.grid');
    }

    /**
     * Card repeater with an optional header field: the named schema field renders
     * inline in the item header (next to the drag handle / collapse / delete) and
     * is excluded from the body — the "name the group" pattern (spec items, media
     * groups). Without $headerField it is a plain card repeater (all fields in body).
     *
     * @param  string|null  $headerField  field name to lift into the item header
     */
    public static function cardsRepeater(string | Closure | null $name = null, ?string $headerField = null): Repeater
    {
        $repeater = Repeater::make($name)
            ->view('sn-support::filament.forms.repeater.cards');

        if (filled($headerField)) {
            $repeater->viewData(['headerField' => $headerField]);
        }

        return $repeater;
    }

    /**
     * Table-mode repeater driven by one column definition list: the item fields
     * and the table headers derive from the same list, so their order and count
     * can never drift (a table repeater maps fields to headers by position).
     * Toggleable columns can be hidden by the user through the "column settings"
     * hint action; a hidden column's field leaves the schema but its state stays
     * in the form data, so a value the user already typed is still saved.
     *
     * @param  array<string, array<string, mixed>>|Closure(): array<string, array<string, mixed>>  $columns  a closure when the list depends on runtime state
     * @param  array<int, mixed>  $context  trailing arguments handed to every visible / field closure; a Closure entry is called with $livewire first
     * @param  array<int, FormComponent>|Closure(Component $livewire): array<int, FormComponent>|null  $fields  item fields placed before the column fields (record id, …)
     */
    public static function tableRepeater(string | Closure | null $name, Closure | array $columns, array $context = [], array | Closure | null $fields = null): Repeater
    {
        $columns = $columns instanceof Closure ? $columns : fn (): array => $columns;
        $partition = fn (Component $livewire): string => static::tableRepeaterPartition($livewire, (string) value($name), $columns);

        return Repeater::make($name)
            ->schema(fn (Component $livewire): array => [
                ...(value($fields, $livewire) ?? []),
                ...static::tableColumnFields($columns, $livewire, $partition($livewire), $context),
            ])
            ->table(fn (Component $livewire): array => static::tableColumnHeaders($columns, $livewire, $partition($livewire), $context))
            ->hintActions([
                static::tableColumnsToggleAction($columns, $partition, $context),
            ]);
    }

    /**
     * The columns shown right now: type conditions satisfied and not hidden by the user.
     *
     * @param  array<string, array<string, mixed>>|Closure(): array<string, array<string, mixed>>  $columns
     * @param  array<int, mixed>  $context
     * @return array<string, array<string, mixed>>
     */
    protected static function activeTableColumns(Closure | array $columns, Component $livewire, string $partition, array $context = []): array
    {
        $hidden = static::tableRepeaterHiddenColumns($partition, $livewire);
        $context = static::resolveTableRepeaterContext($context, $livewire);

        return array_filter(
            value($columns),
            function (array $definition, string $key) use ($livewire, $context, $hidden): bool {
                $visible = $definition['visible'] ?? null;

                if ($visible instanceof Closure && ! $visible($livewire, ...$context)) {
                    return false;
                }

                return ! (($definition['toggleable'] ?? false) && in_array($key, $hidden, true));
            },
            ARRAY_FILTER_USE_BOTH,
        );
    }

    /**
     * Column definition → item fields, in the same order as tableColumnHeaders().
     *
     * @param  array<string, array<string, mixed>>|Closure(): array<string, array<string, mixed>>  $columns
     * @param  array<int, mixed>  $context
     * @return array<int, FormComponent>
     */
    protected static function tableColumnFields(Closure | array $columns, Component $livewire, string $partition, array $context = []): array
    {
        $context = static::resolveTableRepeaterContext($context, $livewire);
        $fields = [];

        foreach (static::activeTableColumns($columns, $livewire, $partition, $context) as $definition) {
            $fields[] = ($definition['field'])(...$context);
        }

        return $fields;
    }

    /**
     * Column definition → table headers, in the same order as tableColumnFields().
     *
     * @param  array<string, array<string, mixed>>|Closure(): array<string, array<string, mixed>>  $columns
     * @return array<int, TableColumn>
     */
    protected static function tableColumnHeaders(Closure | array $columns, Component $livewire, string $partition, array $context = []): array
    {
        $headers = [];

        foreach (static::activeTableColumns($columns, $livewire, $partition, $context) as $definition) {
            $header = TableColumn::make($definition['label']);

            if (filled($definition['width'] ?? null)) {
                $header->width($definition['width']);
            }

            $headers[] = $header;
        }

        return $headers;
    }

    /**
     * Table column whose header carries a hint button: the place for
     * field-level guidance in table repeaters. Helper text under the input
     * would stretch the column (hidden at table width via sn-support css), so
     * wide screens read the hint off the header and narrow (stacked card)
     * screens get the field's own helperText back. Chain ->width() etc.
     * outside, exactly like the native TableColumn.
     *
     * @param  string|null  $hint  bubble tooltip text; null renders a plain column
     */
    public static function hintedTableColumn(string $label, ?string $hint = null): TableColumn
    {
        return TableColumn::make(filled($hint)
            ? new HtmlString(e($label) . static::tableColumnHintButton($hint))
            : $label);
    }

    /**
     * The header hint button: a bare icon button (official icon markup via
     * generate_icon_html, sn-th-hint styles it inline-sized and primary) whose
     * x-tooltip rides Filament's tippy bubble. type="button" with no wire
     * binding — a click explicitly shows the bubble via $el._tippy and never
     * reaches Livewire; hover shows it through tippy's own mouseenter trigger.
     */
    protected static function tableColumnHintButton(string $hint): string
    {
        $icon = generate_icon_html(Heroicon::OutlinedQuestionMarkCircle, size: IconSize::Small);

        return '<button type="button" class="sn-th-hint"'
            . ' x-tooltip="{ content: ' . Js::from($hint) . ', theme: $store.theme }"'
            . ' x-on:click="$el._tippy?.show()"'
            . ' aria-label="' . e($hint) . '">'
            . $icon->toHtml()
            . '</button>';
    }

    /**
     * The "column settings" action: tick the toggleable columns to hide. Only
     * rendered while the list has a toggleable column that is visible right now.
     *
     * @param  array<string, array<string, mixed>>|Closure(): array<string, array<string, mixed>>  $columns
     * @param  Closure(Component $livewire): string  $partition
     * @param  array<int, mixed>  $context
     */
    protected static function tableColumnsToggleAction(Closure | array $columns, Closure $partition, array $context = []): Action
    {
        $toggleableOptions = function (Component $livewire) use ($columns, $context): array {
            $context = static::resolveTableRepeaterContext($context, $livewire);
            $options = [];

            foreach (value($columns) as $key => $definition) {
                if (! ($definition['toggleable'] ?? false)) {
                    continue;
                }

                $visible = $definition['visible'] ?? null;

                if ($visible instanceof Closure && ! $visible($livewire, ...$context)) {
                    continue;
                }

                $options[$key] = $definition['label'];
            }

            return $options;
        };

        return Action::make('toggleColumns')
            ->label(__('sn-support::support.table_repeater.toggle_columns'))
            ->iconButton()
            ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
            ->color('gray')
            ->tooltip(__('sn-support::support.table_repeater.toggle_columns_tooltip'))
            ->visible(fn (Component $livewire): bool => filled($toggleableOptions($livewire)))
            ->schema([
                CheckboxList::make('hidden')
                    ->label(__('sn-support::support.table_repeater.hidden_columns'))
                    ->helperText(__('sn-support::support.table_repeater.hidden_columns_helper'))
                    ->options(fn (Component $livewire): array => $toggleableOptions($livewire))
                    ->default(fn (Component $livewire): array => static::tableRepeaterHiddenColumns($partition($livewire), $livewire))
                    ->bulkToggleable()
                    ->columns(2)
                    ->columnSpanFull(),
            ])
            ->action(function (array $data, Component $livewire) use ($partition): void {
                static::tableRepeaterHideColumns($partition($livewire), array_values((array) ($data['hidden'] ?? [])), $livewire);
            });
    }

    /**
     * Resolve context entries: a Closure entry is evaluated with $livewire, anything else passes through.
     *
     * @param  array<int, mixed>  $context
     * @return array<int, mixed>
     */
    protected static function resolveTableRepeaterContext(array $context, Component $livewire): array
    {
        return array_map(fn ($entry): mixed => $entry instanceof Closure ? $entry($livewire) : $entry, $context);
    }

    /**
     * The partition of one repeater inside the user's preference entry: owner component
     * (resource class for resource pages, else the component class) + repeater name + a
     * digest of the column keys, so two same-named repeaters with different columns never share.
     *
     * @param  array<string, array<string, mixed>>|Closure(): array<string, array<string, mixed>>  $columns
     */
    protected static function tableRepeaterPartition(Component $livewire, string $name, Closure | array $columns): string
    {
        $owner = method_exists($livewire, 'getResource')
            ? class_basename($livewire::getResource())
            : class_basename($livewire);

        return Str::kebab($owner) . '.' . Str::kebab($name) . '.' . substr(md5(implode(',', array_keys(value($columns)))), 0, 8);
    }

    /**
     * The columns a user hid in one partition; guests get nothing persisted.
     *
     * @return array<int, string>
     */
    protected static function tableRepeaterHiddenColumns(string $partition, Component $livewire): array
    {
        $user = static::tableRepeaterUser($livewire);

        if (! $user) {
            return [];
        }

        return (array) (static::tableRepeaterStore()->get(static::tableRepeaterCacheKey($user))[$partition] ?? []);
    }

    /**
     * @param  array<int, string>  $hidden
     */
    protected static function tableRepeaterHideColumns(string $partition, array $hidden, Component $livewire): void
    {
        $user = static::tableRepeaterUser($livewire);

        if (! $user) {
            return;
        }

        $store = static::tableRepeaterStore();
        $key = static::tableRepeaterCacheKey($user);
        $preferences = (array) $store->get($key);
        $preferences[$partition] = $hidden;

        $store->forever($key, $preferences);
    }

    /**
     * One cache entry per user holding every partition, so the store never fills with one key per repeater.
     */
    protected static function tableRepeaterCacheKey(Authenticatable $user): string
    {
        return 'sn-support.table_repeater.' . Str::snake(class_basename($user)) . '.' . $user->getAuthIdentifier();
    }

    /**
     * The shared preference store (sn-support.cache.preference_store): every persistent,
     * non-critical user preference in support goes here, never the default store by name.
     */
    protected static function tableRepeaterStore(): Repository
    {
        return Cache::store(config('sn-support.cache.preference_store'));
    }

    /**
     * Panel context only: no current panel means no persisted preference.
     */
    protected static function tableRepeaterUser(Component $livewire): ?Authenticatable
    {
        return Filament::getCurrentPanel()?->auth()->user();
    }
}
