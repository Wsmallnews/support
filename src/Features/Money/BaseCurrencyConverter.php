<?php

namespace Wsmallnews\Support\Features\Money;

use Illuminate\Database\Eloquent\Model;
use Wsmallnews\Support\Features\Money\Pricing\CurrencyPricing;
use Wsmallnews\Support\Features\Money\Pricing\Priceable;
use Wsmallnews\Support\Features\Money\Pricing\PriceableRegistry;
use Wsmallnews\Support\Features\Site\Site;
use Wsmallnews\Support\Features\Site\SiteContext;
use Wsmallnews\Support\Support\Utils as SupportUtils;

/**
 * Converts the registered base columns of a site from its old default currency to its new one.
 *
 * Only columns a package registered through a price field are converted: an amount stored
 * without a currency means "site default currency" and is the package's to declare. Amounts
 * written in code or in a site's options are not known to the registry and stay as typed.
 */
class BaseCurrencyConverter
{
    public function __construct(
        protected MoneyManager $money,
        protected PriceableRegistry $registry,
        protected CurrencyPricing $pricing,
        protected SiteContext $siteContext,
    ) {}

    /** Number of rows changed, over every data space (main partition and sub-partitions) and tenant of the site. */
    public function convert(Site $site, string $from, string $to): int
    {
        $rate = $from === $to ? '1' : $this->money->exchangeRate($from, $to);
        $count = 0;

        foreach ($this->tenantsOf($site) as $tenant) {
            foreach ($this->dataSpacesOf($site) as $dataSpace) {
                $count += $this->siteContext->run(
                    $site,
                    fn (): int => $this->convertDataSpace($dataSpace, $from, $to, $rate),
                    $tenant,
                );
            }
        }

        return $count;
    }

    /** @var array<string, bool> table => has a team_id column (the tenant axis is optional per table) */
    protected array $tenantTables = [];

    protected function convertDataSpace(array $dataSpace, string $from, string $to, string $rate): int
    {
        $count = 0;

        foreach ($this->registry->all() as $priceable) {
            $model = $priceable->model::query()->getModel();

            $priceable->model::query()
                ->forSite($dataSpace['site'], $dataSpace['partition'], withTenant: $this->hasTenantColumn($model))
                ->orderBy($model->getKeyName())
                ->chunkById(200, function ($subjects) use ($priceable, $from, $to, $rate, &$count): void {
                    foreach ($subjects as $subject) {
                        $count += $this->convertSubject($priceable, $subject, $from, $to, $rate);
                    }
                });
        }

        return $count;
    }

    /** Whether the table carries the tenant axis; a table without it is scoped by the site axis only. */
    protected function hasTenantColumn(Model $model): bool
    {
        return $this->tenantTables[$model->getTable()]
            ??= in_array('team_id', $model->getConnection()->getSchemaBuilder()->getColumnListing($model->getTable()), true);
    }

    protected function convertSubject(Priceable $priceable, Model $subject, string $from, string $to, string $rate): int
    {
        $subject = $this->pricing->loadSubject($priceable, $subject, applyGroupQueries: false);
        $count = 0;

        foreach ($priceable->groups as $group) {
            $rows = $group->relation === null ? [$subject] : $subject->{$group->relation};

            foreach ($rows as $row) {
                $changes = [];

                foreach ($group->fields as $field) {
                    // A field without a column (it only composes other amounts) has no value to re-label;
                    // a base closure on a column is a display fallback and does not hide the column.
                    if ($field->column === null) {
                        continue;
                    }

                    $raw = $row->getRawOriginal($field->column);

                    if ($raw === null || $raw === '') {
                        continue;
                    }

                    $changes[$field->column] = $this->money->convertMinor((int) $raw, $from, $to, 'half_up', $rate);
                }

                if ($changes !== []) {
                    $row->forceFill($changes)->saveQuietly();
                    $count++;
                }
            }
        }

        return $count;
    }

    /**
     * Site + every partition any registered priced table actually uses. Partitions
     * are free-form labels, so the rows themselves are the registry: the main
     * partition always participates, and each distinct value found on a table
     * adds one pass.
     *
     * @return list<array{site: string, partition: string}>
     */
    protected function dataSpacesOf(Site $site): array
    {
        $partitions = ['main' => true];

        foreach ($this->registry->all() as $priceable) {
            $model = $priceable->model::query()->getModel();

            try {
                $model->newQuery()
                    ->where('site', $site->key)
                    ->distinct()
                    ->pluck('partition')
                    ->each(static function ($partition) use (&$partitions): void {
                        if (filled($partition)) {
                            $partitions[(string) $partition] = true;
                        }
                    });
            } catch (\Throwable) {
                // The table keeps no site axis of its own; the subject table carries it.
            }
        }

        return array_map(
            static fn (string $partition): array => ['site' => $site->key, 'partition' => $partition],
            array_keys($partitions),
        );
    }

    /** Tenants of a Tenant-mode site (narrowed by its tenant type); one null pass otherwise. */
    protected function tenantsOf(Site $site): array
    {
        if (! $site->mode->isTenant()) {
            return [null];
        }

        $model = SupportUtils::getTenantModel();

        if ($model === null) {
            return [null];
        }

        return app($model)->newQuery()
            ->when($site->tenantType !== null, fn ($query) => $query->where('type', $site->tenantType))
            ->get()
            ->all();
    }
}
