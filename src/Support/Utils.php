<?php

declare(strict_types=1);

namespace Wsmallnews\Support\Support;

use Illuminate\Database\Eloquent\Model;
use Wsmallnews\Support\Exceptions\SupportException;
use Wsmallnews\Support\Features\Site\SiteContext;

/** Utility class for support package configuration. */
class Utils
{
    /**
     * Get configuration value.
     *
     * @param  string|null  $name  Configuration key (dot notation)
     * @param  mixed  $default  Default value if not found
     */
    public static function getConfig(?string $name = null, mixed $default = null): mixed
    {
        $config = config('sn.support');

        return $name ? (data_get($config, $name) ?? $default) : $config;
    }

    /**
     * Config key of a module id. Package configs live under `config/sn/`, so
     * the plugin id `sn-cms` reads `sn.cms`.
     */
    public static function moduleConfigKey(string $module): string
    {
        return str_starts_with($module, 'sn-') ? 'sn.' . substr($module, 3) : $module;
    }

    /**
     * Standard upload directory: sn/{site}/{path}/{Ymd}.
     *
     * $path is one relative path, e.g. `cms/posts` or `product/products/spec`.
     * A site context is required; without one this fails closed.
     */
    public static function getFileDirectory(string $path): string
    {
        $path = self::normalizePath($path);

        if ($path === 'sn' || str_starts_with($path, 'sn/')) {
            throw new SupportException('The upload path must be relative to the site directory.');
        }

        $siteKey = app(SiteContext::class)->requireSite('upload')->key;

        return self::getSiteRoot($siteKey) . '/' . $path . '/' . now()->format('Ymd');
    }

    /** Site boundary: sn/{site}. */
    public static function getSiteRoot(string $siteKey): string
    {
        return 'sn/' . self::siteDirectory($siteKey);
    }

    /**
     * Normalize a relative storage path: trim outer slashes, reject absolute paths,
     * backslashes, empty segments, '.' and '..', and characters unsafe on disk.
     */
    public static function normalizePath(string $path): string
    {
        if ($path === '' || str_starts_with($path, '/') || str_contains($path, '\\')) {
            throw new SupportException('The upload directory is invalid.');
        }

        $path = trim($path, '/');

        if ($path === '' || preg_match('/^[A-Za-z0-9._\/-]+$/', $path) !== 1) {
            throw new SupportException('The upload directory is invalid.');
        }

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                throw new SupportException('The upload directory is invalid.');
            }
        }

        return $path;
    }

    /** Filesystem-safe site directory. */
    public static function siteDirectory(string $siteKey): string
    {
        $segment = trim((string) preg_replace('/[^A-Za-z0-9._-]+/', '-', $siteKey), '-');

        if ($segment === '' || $segment === '.' || $segment === '..') {
            throw new SupportException('The site directory is invalid.');
        }

        return $segment;
    }

    /**
     * Get model class by name.
     *
     * @param  string  $name  Model name (e.g., 'post', 'navigation')
     * @param  bool  $shouldException  Whether to throw exception if not found
     *
     * @throws SupportException
     */
    public static function getModel(string $name, bool $shouldException = true): ?string
    {
        $model = self::getConfig('models')[$name] ?? null;

        if (blank($model) && $shouldException) {
            throw new SupportException("Model {$name} not found.");
        }

        return $model;
    }

    /**
     * Get sms log model class.
     *
     * @return string Models\SmsLog
     */
    public static function getSmsLogModel(): string
    {
        return self::getModel('sms_log');
    }

    /**
     * Get content model class.
     *
     * @return string Models\Content
     */
    public static function getContentModel(): string
    {
        return self::getModel('content');
    }

    /**
     * Get scheduled task model class.
     *
     * @return string Models\ScheduledTask
     */
    public static function getScheduledTaskModel(): string
    {
        return self::getModel('scheduled_task');
    }

    /**
     * Get composition model class.
     *
     * @return string Models\Composition
     */
    public static function getCompositionModel(): string
    {
        return self::getModel('composition');
    }

    /**
     * Get page model class.
     *
     * @return string Models\Page
     */
    public static function getPageModel(): string
    {
        return self::getModel('page');
    }

    /** Get the exchange rate model class. */
    public static function getExchangeRateModel(): string
    {
        return self::getModel('exchange_rate');
    }

    /** Get the exchange rate history model class. */
    public static function getExchangeRateHistoryModel(): string
    {
        return self::getModel('exchange_rate_history');
    }

    /** Get the price model class. */
    public static function getPriceModel(): string
    {
        return self::getModel('price');
    }

    /**
     * Get scheduler configuration value.
     *
     * @param  string|null  $name  Configuration key under scheduler (dot notation)
     * @param  mixed  $default  Default value if not found
     */
    public static function getSchedulerConfig(?string $name = null, mixed $default = null): mixed
    {
        return self::getConfig('scheduler' . ($name ? '.' . $name : ''), $default);
    }

    /**
     * Get search configuration (dot notation under "search").
     *
     * @param  string|null  $name  Configuration key under search (dot notation)
     * @param  mixed  $default  Default value if not found
     */
    public static function getSearchConfig(?string $name = null, mixed $default = null): mixed
    {
        return self::getConfig('search' . ($name ? '.' . $name : ''), $default);
    }

    /**
     * Get sitemap configuration (dot notation under "sitemap").
     *
     * @param  string|null  $name  Configuration key under sitemap (dot notation)
     * @param  mixed  $default  Default value if not found
     */
    public static function getSitemapConfig(?string $name = null, mixed $default = null): mixed
    {
        return self::getConfig('sitemap' . ($name ? '.' . $name : ''), $default);
    }

    /**
     * Get feeds configuration (dot notation under "feeds").
     *
     * @param  string|null  $name  Configuration key under feeds (dot notation)
     * @param  mixed  $default  Default value if not found
     */
    public static function getFeedsConfig(?string $name = null, mixed $default = null): mixed
    {
        return self::getConfig('feeds' . ($name ? '.' . $name : ''), $default);
    }

    /**
     * Get theme configuration (dot notation under "theme").
     *
     * @param  string|null  $name  Configuration key under theme (dot notation)
     * @param  mixed  $default  Default value if not found
     */
    public static function getThemeConfig(?string $name = null, mixed $default = null): mixed
    {
        return self::getConfig('theme' . ($name ? '.' . $name : ''), $default);
    }

    /** Get the tenant model class; an empty config value counts as "tenancy disabled". */
    public static function getTenantModel(): ?string
    {
        $model = self::getConfig('tenant_model');

        return is_string($model) && $model !== '' ? $model : null;
    }

    /** Get the filesystem disk for file storage. */
    public static function getFilesystemDisk(): ?string
    {
        return self::getConfig('filesystem_disk') ?: config('filament.default_filesystem_disk');
    }

    /** Get currency configuration (dot notation under "currencies"). */
    public static function getCurrencyConfig(?string $name = null, mixed $default = null): mixed
    {
        return self::getConfig('currencies' . ($name ? '.' . $name : ''), $default);
    }

    /** Get exchange-rate configuration (dot notation under "exchange"). */
    public static function getExchangeConfig(?string $name = null, mixed $default = null): mixed
    {
        return self::getConfig('exchange' . ($name ? '.' . $name : ''), $default);
    }

    /** Whether the model uses SoftDeletes and is currently trashed. */
    public static function isTrashed(Model $model): bool
    {
        return method_exists($model, 'trashed') && $model->trashed();
    }

    /**
     * Eager-load map that also loads soft-deleted related models.
     *
     * @param  array<int, string>  $relations
     * @return array<string, \Closure>
     */
    public static function withTrashedRelations(array $relations): array
    {
        $eagerLoads = [];

        foreach ($relations as $relation) {
            $eagerLoads[$relation] = static fn ($query) => $query->withTrashed();
        }

        return $eagerLoads;
    }
}
