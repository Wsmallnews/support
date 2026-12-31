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
    /** Tenant placeholder; always binds by slug. */
    public const TENANT_PLACEHOLDER = '{tenant:slug}';

    public readonly ?string $domain;

    public readonly string $prefix;

    /**
     * @param  array<string>  $middleware
     * @param  array<string, mixed>  $options  Module options for this plugin on this site
     */
    public function __construct(
        public readonly string $pluginId,
        public readonly string $siteKey,
        ?string $domain,
        string $prefix,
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

        $domain = strtolower(trim((string) $domain));

        $this->domain = $domain === '' ? null : self::normalizeTemplate($domain);
        $this->prefix = self::normalizeTemplate(trim($prefix, '/'));
    }

    /** Registry identity: one frontend per plugin per site. */
    public function uid(): string
    {
        return "{$this->siteKey}|{$this->pluginId}";
    }

    /** Normalized host used for matching; null matches every host. */
    public function host(): ?string
    {
        return $this->domain;
    }

    /** Normalized path prefix template, always relative to the host root. */
    public function path(): string
    {
        return $this->prefix;
    }

    public function address(): string
    {
        return ($this->host() ?? '*') . '|' . $this->path();
    }

    /** 3 exact host, 2 templated host, 1 wildcard host. */
    public function hostRank(): int
    {
        if ($this->domain === null) {
            return 1;
        }

        return str_contains($this->domain, self::TENANT_PLACEHOLDER) ? 2 : 3;
    }

    /** Longer prefix wins; more segments outweigh more static characters. */
    public function pathWeight(): int
    {
        if ($this->prefix === '') {
            return 0;
        }

        $segments = substr_count($this->prefix, '/') + 1;
        $static = strlen(str_replace(self::TENANT_PLACEHOLDER, '', $this->prefix));

        return $segments * 100000 + $static;
    }

    /**
     * Match the request host and extract template parameters.
     *
     * @return array<string, string>|null Extracted parameters, or null when the host does not match
     */
    public function matchHost(string $host): ?array
    {
        if ($this->domain === null) {
            return [];
        }

        $host = strtolower(trim($host));

        if (! str_contains($this->domain, self::TENANT_PLACEHOLDER)) {
            return $this->domain === $host ? [] : null;
        }

        $pattern = '#^' . self::compile($this->domain, '(?P<tenant>[^.]+)') . '$#';

        if (preg_match($pattern, $host, $matches) !== 1) {
            return null;
        }

        return self::parameters($matches);
    }

    /**
     * Match the request path against the prefix template and extract parameters.
     *
     * @return array<string, string>|null Extracted parameters, or null when the path does not match
     */
    public function matchPath(string $path): ?array
    {
        $path = trim($path, '/');

        if ($this->prefix === '') {
            return [];
        }

        if (! str_contains($this->prefix, self::TENANT_PLACEHOLDER)) {
            return ($path === $this->prefix || str_starts_with($path, $this->prefix . '/')) ? [] : null;
        }

        $pattern = '#^' . self::compile($this->prefix, '(?P<tenant>[^/]+)') . '(?=/|$)#';

        if (preg_match($pattern, $path, $matches) !== 1) {
            return null;
        }

        return self::parameters($matches);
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

    /** Only the canonical `{tenant:slug}` placeholder is accepted. */
    private static function normalizeTemplate(string $template): string
    {
        preg_match_all('/\{[^}]+\}/', $template, $matches);

        foreach ($matches[0] as $placeholder) {
            if ($placeholder !== self::TENANT_PLACEHOLDER) {
                throw new InvalidArgumentException(
                    "Frontend template [{$template}] only supports the tenant placeholder [" . self::TENANT_PLACEHOLDER . '].'
                );
            }
        }

        if (count($matches[0]) > 1) {
            throw new InvalidArgumentException(
                "Frontend template [{$template}] may declare the tenant placeholder only once."
            );
        }

        return $template;
    }

    private static function compile(string $template, string $placeholder): string
    {
        return str_replace(
            preg_quote(self::TENANT_PLACEHOLDER, '#'),
            $placeholder,
            preg_quote($template, '#')
        );
    }

    /**
     * @param  array<int|string, string>  $matches
     * @return array<string, string>
     */
    private static function parameters(array $matches): array
    {
        return filled($matches['tenant'] ?? null) ? ['tenant' => $matches['tenant']] : [];
    }
}
