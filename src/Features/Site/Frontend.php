<?php

namespace Wsmallnews\Support\Features\Site;

use InvalidArgumentException;
use Wsmallnews\Support\Support\Utils as SupportUtils;

/**
 * Immutable frontend entry of one plugin on one site.
 *
 * A site is a data space and is derived from a panel; a frontend is only how
 * that site is reached over HTTP. One site may expose several frontends
 * (e.g. `/cms` and `/shop` on the same domain), and one plugin may expose one
 * frontend per site.
 *
 * Frontends are never persisted: they are rebuilt from the panel's plugins at
 * boot, so the address is always derived from code, never from a stale row.
 */
final class Frontend
{
    /**
     * @param  array<string>  $middleware
     * @param  array<string, mixed>  $options  Module options for this plugin on this site
     */
    public function __construct(
        public readonly string $pluginId,
        public readonly string $siteKey,
        public readonly ?string $domain,
        public readonly string $prefix,
        public readonly string $routeNamePrefix,
        public readonly array $middleware,
        public readonly string $authGuard,
        public readonly string $authUserType,
        public readonly bool $routable = true,
        public readonly ?string $label = null,
        public readonly array $options = [],
    ) {
        if (trim($this->siteKey) === '') {
            throw new InvalidArgumentException("Frontend [{$this->pluginId}] must be bound to a site.");
        }

        if ($this->routable && trim($this->prefix) === '') {
            throw new InvalidArgumentException("Frontend [{$this->pluginId}] must declare a route prefix.");
        }
    }

    /** Registry identity: one frontend per plugin per site. */
    public function uid(): string
    {
        return "{$this->siteKey}|{$this->pluginId}";
    }

    /** Normalized host used for matching; null matches every host. */
    public function host(): ?string
    {
        $domain = strtolower(trim((string) $this->domain));

        return $domain === '' ? null : $domain;
    }

    /** Normalized path prefix, always relative to the host root. */
    public function path(): string
    {
        return trim($this->prefix, '/');
    }

    /** Address signature used to detect two frontends claiming one URL. */
    public function address(): string
    {
        return ($this->host() ?? '*') . '|' . $this->path();
    }

    public function label(): ?string
    {
        return $this->label;
    }

    /**
     * Effective module options: the module's config defaults, then this frontend's overrides.
     *
     * @return array<string, mixed>
     */
    public function getOptions(): array
    {
        $defaults = (array) config(SupportUtils::moduleConfigKey($this->pluginId) . '.options', []);

        return array_replace_recursive($defaults, $this->options);
    }

    /** One effective module option, using dot notation. */
    public function getOption(string $name, mixed $default = null): mixed
    {
        return data_get($this->getOptions(), $name) ?? $default;
    }

    /** Full route name, e.g. "posts.show" => "cms.main.posts.show". */
    public function routeName(string $name): string
    {
        return $this->routeNamePrefix . $name;
    }
}
