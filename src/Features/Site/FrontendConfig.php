<?php

namespace Wsmallnews\Support\Features\Site;

use Illuminate\Support\Str;
use InvalidArgumentException;
use Wsmallnews\Support\Support\Utils as SupportUtils;

/**
 * Mutable builder passed to a plugin's frontend() closure.
 *
 * The plugin only describes its HTTP entry and its own behavior options; the
 * data space (site) is resolved from the panel it is registered on and injected
 * by the registrar through toFrontend($siteKey). Nothing here may claim a site
 * explicitly.
 */
final class FrontendConfig
{
    private ?string $domain = null;

    private ?string $prefix = null;

    private ?string $routeNamePrefix = null;

    /** @var array<string> */
    private array $middleware = ['web'];

    private ?string $guard = null;

    private ?string $userType = null;

    private bool $routable = true;

    private ?string $label = null;

    /** @var array<string, mixed> */
    private array $options = [];

    public function __construct(
        private readonly string $pluginId,
    ) {}

    /** Public host; null (default) answers every host. */
    public function domain(?string $domain): static
    {
        $this->domain = filled($domain) ? strtolower(trim($domain)) : null;

        return $this;
    }

    /** URL prefix below the host, e.g. "cms"; empty (or "/") serves the host root. Defaults to the plugin's short name. */
    public function prefix(string $prefix): static
    {
        $this->prefix = trim($prefix, '/');

        return $this;
    }

    /** Route name prefix, e.g. "sn-cms.main.". Defaults to "{pluginId}.main.". */
    public function name(string $name): static
    {
        $this->routeNamePrefix = rtrim($name, '.') . '.';

        return $this;
    }

    /**
     * @param  array<string>|string  $middleware
     */
    public function middleware(array | string $middleware): static
    {
        $this->middleware = array_values((array) $middleware);

        return $this;
    }

    /** Guard this frontend authenticates with; defaults to the module's auth config. */
    public function guard(string $guard): static
    {
        $this->guard = $guard;

        return $this;
    }

    /** Identity model this frontend resolves (member, user, ...). */
    public function userType(string $userType): static
    {
        $this->userType = $userType;

        return $this;
    }

    /** Whether this frontend owns routes at all (default true). */
    public function routable(bool $enabled = true): static
    {
        $this->routable = $enabled;

        return $this;
    }

    public function label(?string $label): static
    {
        $this->label = $label;

        return $this;
    }

    /** Set one module option, e.g. option('feed.limit', 20). */
    public function option(string $path, mixed $value): static
    {
        data_set($this->options, $path, $value);

        return $this;
    }

    /**
     * Merge a module option tree; later values win.
     *
     * @param  array<string, mixed>  $options
     */
    public function options(array $options): static
    {
        $this->options = array_replace_recursive($this->options, $options);

        return $this;
    }

    /** @return array<string, mixed> */
    public function getOptions(): array
    {
        return $this->options;
    }

    /** Freeze into an immutable Frontend bound to the given site. */
    public function toFrontend(string $siteKey): Frontend
    {
        if (trim($siteKey) === '') {
            throw new InvalidArgumentException("Frontend [{$this->pluginId}] has no site resolved.");
        }

        $prefix = $this->prefix ?? $this->defaultPrefix();

        $configKey = SupportUtils::moduleConfigKey($this->pluginId);

        return new Frontend(
            pluginId: $this->pluginId,
            siteKey: $siteKey,
            domain: $this->domain,
            prefix: $prefix,
            routeNamePrefix: $this->routeNamePrefix ?? "{$this->pluginId}.main.",
            middleware: $this->middleware,
            authGuard: $this->guard ?? (string) config("{$configKey}.auth.guard", 'web'),
            authUserType: $this->userType ?? (string) config("{$configKey}.auth.user_type", 'member'),
            routable: $this->routable,
            label: $this->label,
            options: $this->options,
        );
    }

    private function defaultPrefix(): string
    {
        return Str::slug(Str::after($this->pluginId, 'sn-')) ?: $this->pluginId;
    }
}
