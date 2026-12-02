<?php

namespace Wsmallnews\Support\Features\Seo;

use Closure;
use Wsmallnews\Support\Features\Site\Site;

/**
 * Boot-time registry of SEO defaults: module => site => values, closures resolved lazily at render.
 * Written once while sites are registered (through the SeoRegistry facade); read on every render.
 * Request state lives in Seo.
 */
class SeoRegistry
{
    /**
     * @var array<string, array<string, array|Closure>> module => siteId => defaults, stored as-is so closures stay lazy
     */
    protected array $configs = [];

    /** Declare the defaults of one site; repeated calls merge. */
    public function config(string $module, array | Closure $config, Site $site): static
    {
        $current = $this->configs[$module][$site->id()] ?? null;

        $this->configs[$module][$site->id()] = $current === null
            ? $config
            : array_merge($this->resolveConfig($current), $this->resolveConfig($config));

        return $this;
    }

    /**
     * Site defaults of a module, each key falling back to the global value.
     *
     * @return array{site_name: string, description: ?string, image: ?string, favicon: ?string, analytics_code: ?string}
     */
    public function resolve(?string $module, ?Site $site): array
    {
        $config = [];

        if ($module !== null && $site !== null) {
            $stored = $this->configs[$module][$site->id()] ?? null;

            $config = $stored !== null ? $this->resolveConfig($stored) : [];
        }

        return [
            'site_name' => $config['site_name'] ?? config('app.name'),
            'description' => $config['description'] ?? null,
            'image' => $config['image'] ?? null,
            'favicon' => $config['favicon'] ?? null,
            'analytics_code' => $config['analytics_code'] ?? null,
        ];
    }

    protected function resolveConfig(array | Closure $config): array
    {
        return $config instanceof Closure ? $config() : $config;
    }
}
