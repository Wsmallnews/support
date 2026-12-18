<?php

namespace Wsmallnews\Support\Features\Site;

use InvalidArgumentException;
use Wsmallnews\Support\Exceptions\InvalidCurrencyException;
use Wsmallnews\Support\Features\Money\CurrencyResolver;

/**
 * Mutable builder behind the panel's snSite() macro.
 *
 * The panel supplies the default identity (key = panel id, tenancy mode); this
 * builder may pin a stable key and carries the site-wide overrides: currency set
 * and label. Module options belong to each plugin's FrontendConfig.
 */
final class SiteConfig
{
    private ?SiteMode $mode = null;

    private ?string $label = null;

    private ?string $defaultCurrency = null;

    /** @var array<string> */
    private array $enabledCurrencies = [];

    public function __construct(private string $key)
    {
        if (trim($key) === '') {
            throw new InvalidArgumentException('A site config must declare a key.');
        }
    }

    public function getKey(): string
    {
        return $this->key;
    }

    /**
     * Pin the data-space key independently of the panel id.
     *
     * Rows store this key, so changing a panel id later keeps the data reachable
     * as long as the same key is declared again.
     */
    public function key(string $key): static
    {
        $key = trim($key);

        if ($key === '') {
            throw new InvalidArgumentException('A site config must declare a key.');
        }

        $this->key = $key;

        return $this;
    }

    public function getMode(): ?SiteMode
    {
        return $this->mode;
    }

    public function mode(SiteMode | string $mode): static
    {
        $this->mode = is_string($mode) ? SiteMode::from($mode) : $mode;

        return $this;
    }

    public function label(?string $label): static
    {
        $this->label = $label;

        return $this;
    }

    /**
     * Currency set of this site: the default must be enabled, and both must be
     * inside the installation whitelist. Omitted values fall back to
     * `sn.support.currencies.default` / `.enabled`.
     *
     * @param  array<string>  $enabled
     */
    public function currency(string $default, array $enabled = []): static
    {
        $this->defaultCurrency = strtoupper(trim($default));
        $this->enabledCurrencies = $enabled === []
            ? []
            : array_values(array_unique(array_map(
                static fn (string $currency): string => strtoupper(trim($currency)),
                $enabled,
            )));

        return $this;
    }

    /** Freeze into the immutable site of the given panel. */
    public function toSite(string $panelId, SiteMode $panelMode): Site
    {
        $whitelist = CurrencyResolver::systemEnabled();

        $default = $this->defaultCurrency ?? CurrencyResolver::systemDefault();

        $enabled = $this->enabledCurrencies === [] ? $whitelist : $this->enabledCurrencies;

        if (! in_array($default, $whitelist, true)) {
            throw InvalidCurrencyException::unknown($default, "site [{$this->key}] default");
        }

        foreach ($enabled as $currency) {
            if (! in_array($currency, $whitelist, true)) {
                throw InvalidCurrencyException::unknown($currency, "site [{$this->key}] enabled");
            }
        }

        if (! in_array($default, $enabled, true)) {
            throw InvalidCurrencyException::defaultNotEnabled($default, "site [{$this->key}]");
        }

        return new Site(
            key: $this->key,
            panelId: $panelId,
            mode: $this->mode ?? $panelMode,
            defaultCurrency: $default,
            enabledCurrencies: $enabled,
            label: $this->label,
        );
    }
}
