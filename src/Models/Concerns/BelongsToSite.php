<?php

namespace Wsmallnews\Support\Models\Concerns;

use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Wsmallnews\Support\Features\Site\SiteContext;
use Wsmallnews\Support\Features\Site\SiteMode;

/**
 * Site axis of a record: the `site` column plus the tenant rule of its mode.
 *
 * Model side of the site concept — the row says which data space it belongs
 * to, and a new row inherits the current site when the caller does not set one.
 * The partition axis lives in {@see BelongsToPartition}.
 */
trait BelongsToSite
{
    /** Site key of this record. */
    public function getSiteKey(): ?string
    {
        return $this->site;
    }

    protected static function bootBelongsToSite(): void
    {
        static::creating(function ($model): void {
            // Only a table that carries the site column belongs to a site; a
            // child row (a spec, a variant) belongs to its parent and must not
            // grow one.
            if (! static::siteColumnExists($model)) {
                return;
            }

            if (blank($model->site) && app(SiteContext::class)->has()) {
                $model->site = app(SiteContext::class)->siteKey();
            }
        });
    }

    /** @var array<string, bool> */
    protected static array $siteColumnCache = [];

    protected static function siteColumnExists($model): bool
    {
        $table = $model->getTable();

        return static::$siteColumnCache[$table] ??= $model->getConnection()
            ->getSchemaBuilder()
            ->hasColumn($table, 'site');
    }

    /**
     * Frontend/panel query: rows of the current site (optionally one partition),
     * plus the ownership rule of the site mode.
     *
     * @param  bool  $withTenant  false when the caller already scopes the tenant axis itself
     */
    public function scopeSiteContext(Builder $query, ?string $partition = null, bool $withTenant = true): Builder
    {
        return app(SiteContext::class)->applySiteScope($query, $partition, $withTenant);
    }

    /**
     * Explicit-site query for callers that cannot read SiteContext: a record
     * relation, a console/queue batch, or a declaration that already knows its
     * data space. Inside a request, prefer {@see scopeSiteContext()}.
     *
     * @param  bool  $withTenant  false when the parent already fixes the tenant
     */
    public function scopeForSite(
        Builder $query,
        string | array $siteKey,
        ?string $partition = null,
        bool $withTenant = true,
    ): Builder {
        if (is_array($siteKey)) {
            $partition = $siteKey['partition'] ?? $partition;
            $siteKey = (string) $siteKey['site'];
        }

        return app(SiteContext::class)->applyDeclaredSite($query, $siteKey, $partition, $withTenant);
    }

    /**
     * Tenant axis, strict: rows of the current tenant in this context.
     *
     * A site decides by its mode (Tenant / Platform / Aggregate). A panel decides
     * by its tenancy: disabled reads platform rows, enabled without an active
     * tenant fails closed. No context (console/queue) reads platform rows.
     */
    public function scopeTenant(Builder $query): Builder
    {
        $context = app(SiteContext::class);

        if ($site = $context->site()) {
            $tenant = $context->tenant();

            return match ($site->mode) {
                SiteMode::Tenant => $tenant
                    ? $query->where('team_id', $tenant->getKey())
                    : $query->whereRaw('1 = 0'),
                SiteMode::Platform => $query->whereNull('team_id'),
                SiteMode::Aggregate => $query->whereNotNull('team_id'),
            };
        }

        if (is_in_panel()) {
            if (! Filament::getCurrentPanel()?->hasTenancy()) {
                return $query->whereNull('team_id');
            }

            $tenant = Filament::getTenant();

            return $tenant
                ? $query->where('team_id', $tenant->getKey())
                : $query->whereRaw('1 = 0');
        }

        // No site context (console, queue): fail closed. Callers that really mean
        // platform rows must say so with forTenant(null) or allTenants().
        return $query->whereRaw('1 = 0');
    }

    /** Explicit tenant; null keeps only tenant-less (platform) rows. */
    public function scopeForTenant(Builder $query, int | string | null $tenantId): Builder
    {
        return $tenantId === null
            ? $query->whereNull('team_id')
            : $query->where('team_id', $tenantId);
    }

    /** Cross-tenant view: every row that belongs to a tenant, excluding platform (null) rows. */
    public function scopeTenantAggregate(Builder $query): Builder
    {
        return $query->whereNotNull('team_id');
    }

    /** Escape hatch: cross-tenant / system query without any tenant condition. */
    public function scopeAllTenants(Builder $query): Builder
    {
        return $query;
    }
}
