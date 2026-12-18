<?php

namespace Wsmallnews\Support\Features\Site;

use InvalidArgumentException;
use Wsmallnews\Support\Exceptions\InvalidCurrencyException;
use Wsmallnews\Support\Support\Utils as SupportUtils;

/**
 * Immutable site: one data space, one currency set, one tenancy mode.
 *
 * A site belongs to a panel. Its key defaults to the panel id but can be pinned
 * with snSite()->key(), so a panel rename keeps the same data space. The key is
 * what records store; panelId only says which panel currently serves it. HTTP
 * entry points (domain, prefix, guard) and module behavior options belong to
 * {@see Frontend}, not here: one site may be served by several frontends and by
 * its panel.
 */
final class Site
{
    /**
     * @param  array<string>  $enabledCurrencies  ISO codes this site accepts; the default is always included
     */
    public function __construct(
        public readonly string $key,
        public readonly string $panelId,
        public readonly SiteMode $mode,
        public readonly string $defaultCurrency,
        public readonly array $enabledCurrencies,
        public readonly ?string $tenantType = null,
        public readonly ?string $label = null,
    ) {
        if (trim($key) === '') {
            throw new InvalidArgumentException('A site must declare a key.');
        }

        if (trim($defaultCurrency) === '') {
            throw new InvalidArgumentException("Site [{$key}] must declare a default currency.");
        }

        if (! in_array($defaultCurrency, $enabledCurrencies, true)) {
            throw InvalidCurrencyException::defaultNotEnabled($defaultCurrency, "site [{$key}]");
        }
    }

    /** Site key; the data-space identity, defaulting to the panel id. */
    public function id(): string
    {
        return $this->key;
    }

    public function siteKey(): string
    {
        return $this->key;
    }

    /** Base currency of every amount stored in this site. */
    public function currency(): string
    {
        return $this->defaultCurrency;
    }

    /** @return array{default: string, enabled: array<string>} */
    public function currencies(): array
    {
        return ['default' => $this->defaultCurrency, 'enabled' => $this->enabledCurrencies];
    }

    public function hasCurrency(string $currency): bool
    {
        return in_array(strtoupper(trim($currency)), $this->enabledCurrencies, true);
    }

    public function isAggregate(): bool
    {
        return $this->mode === SiteMode::Aggregate;
    }

    /** Aggregate sites read across tenants and must never be written through. */
    public function isReadOnly(): bool
    {
        return $this->isAggregate();
    }

    /** Frontend entry of one plugin on this site, if the plugin declared one. */
    public function frontend(string $pluginId): ?Frontend
    {
        return app(FrontendRegistry::class)->get($this->key, $pluginId);
    }

    /** Named route URL of one plugin's frontend on this site. */
    public function route(string $pluginId, string $routeName, mixed $parameters = [], bool $absolute = true): string
    {
        $frontend = $this->frontend($pluginId);

        return $frontend === null ? '' : sn_route($frontend->routeName($routeName), $parameters, $absolute);
    }

    /** Effective frontend option of one module on this site. */
    public function getFrontendOption(string $module, string $name, mixed $default = null): mixed
    {
        $frontend = $this->frontend($module);

        if ($frontend !== null) {
            return $frontend->getOption($name, $default);
        }

        return config(SupportUtils::moduleConfigKey($module) . ".options.{$name}", $default);
    }

    /** @return array<string, mixed> */
    public function getFrontendOptions(string $module): array
    {
        $frontend = $this->frontend($module);

        return $frontend?->getOptions()
            ?? (array) config(SupportUtils::moduleConfigKey($module) . '.options', []);
    }
}
