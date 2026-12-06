<?php

namespace Wsmallnews\Support\Features\Money;

use Money\Currencies\ISOCurrencies;
use Money\Currency;
use Wsmallnews\Support\Exceptions\InvalidCurrencyException;
use Wsmallnews\Support\Exceptions\InvalidSiteException;
use Wsmallnews\Support\Features\Site\Site;
use Wsmallnews\Support\Features\Site\SiteContext;
use Wsmallnews\Support\Features\Site\SiteRegistry;
use Wsmallnews\Support\Support\Utils as SupportUtils;

/**
 * Resolves the currencies in play, split by scope:
 *
 * - installation: the whitelist in `sn-support.currencies` (validation + exchange pairs only,
 *   deliberately without a default),
 * - site: its own `currencies` option, else its module's `options.currencies`; `default` is
 *   mandatory, `enabled` falls back to the installation whitelist.
 *
 * There is no global default currency: money always belongs to a site, so a missing site or a
 * site without `default` fails loudly instead of borrowing another currency. Callers in a
 * panel resolve the site from their resource (see PanelCurrency); console/queue calls must pass
 * an explicit currency.
 */
class CurrencyResolver
{
    /** Session key of the visitor's chosen display currency. */
    public const DISPLAY_SESSION_KEY = 'sn-support.display-currency';

    public function __construct(protected SiteContext $siteContext) {}

    /** Installation-level currency whitelist (ISO 4217), upper-cased. */
    public static function systemEnabled(): array
    {
        return static::system();
    }

    public static function isSystemCurrency(string $currency): bool
    {
        return in_array(strtoupper(trim($currency)), static::systemEnabled(), true);
    }

    /** Fail at boot on a misshapen sn-support.currencies instead of on the first conversion. */
    public static function assertSystemConfig(): void
    {
        static::system();
    }

    /** Base currency of the current site; fails without one. */
    public function default(): string
    {
        return static::forSite($this->contextSite())['default'];
    }

    /** Currencies the current site supports; fails without one. */
    public function enabled(): array
    {
        return static::forSite($this->contextSite())['enabled'];
    }

    public function isSupported(string $currency): bool
    {
        return in_array(strtoupper(trim($currency)), $this->enabled(), true);
    }

    /** Normalized code, or an exception when the current site does not support the currency. */
    public function assertSupported(string $currency): string
    {
        $currency = strtoupper(trim($currency));

        if (! $this->isSupported($currency)) {
            throw InvalidCurrencyException::unknown($currency, $this->describeSource());
        }

        return $currency;
    }

    /**
     * Currency visitors see prices in: the one they switched to (session), else the site default.
     * A stored currency the site no longer offers falls back to the default silently.
     */
    public function display(): string
    {
        $stored = $this->storedDisplay();

        return $stored !== null && $this->isSupported($stored) ? $stored : $this->default();
    }

    /** Remember the visitor's display currency; null returns to the site default. Needs a started session. */
    public function switchDisplay(?string $currency): string
    {
        if (session()->isStarted()) {
            if ($currency === null) {
                session()->forget(static::DISPLAY_SESSION_KEY);
            } else {
                session([static::DISPLAY_SESSION_KEY => $this->assertSupported($currency)]);
            }
        }

        return $this->display();
    }

    protected function storedDisplay(): ?string
    {
        $currency = session(static::DISPLAY_SESSION_KEY);

        return is_string($currency) && $currency !== '' ? strtoupper($currency) : null;
    }

    /**
     * Base currency of the site owning a data-space pair (a row's `scope_type` / `scope_id`).
     * Null when the row carries no pair or no site owns it, so callers can fall back to the
     * request context explicitly instead of silently guessing here.
     */
    public static function forScope(mixed $scopeType, mixed $scopeId): ?string
    {
        if (! is_string($scopeType) || $scopeType === '' || $scopeId === null) {
            return null;
        }

        $site = app(SiteRegistry::class)->siteOfScope($scopeType, (int) $scopeId);

        return $site === null ? null : static::forSite($site)['default'];
    }

    /**
     * Currencies of one site: its own `currencies` option, else its owning module's
     * `options.currencies`. `default` is mandatory; `enabled` defaults to the installation
     * whitelist and may only narrow it.
     *
     * @return array{default: string, enabled: array<string>}
     *
     * @throws InvalidCurrencyException when the site declares no default or an unusable list
     */
    public static function forSite(Site $site): array
    {
        $config = $site->getOption('currencies');
        $default = is_array($config) ? ($config['default'] ?? null) : null;

        if (! is_string($default) || trim($default) === '') {
            throw InvalidCurrencyException::missingSiteDefault($site->id());
        }

        $enabled = is_array($config) ? ($config['enabled'] ?? null) : null;

        return static::normalizeSite([
            'default' => $default,
            'enabled' => is_array($enabled) && $enabled !== [] ? $enabled : static::systemEnabled(),
        ], 'site ' . $site->id());
    }

    /**
     * Validate a site's currencies against the installation whitelist and return it normalized:
     * upper-case codes, duplicates removed, `default` present in `enabled`.
     *
     * @return array{default: string, enabled: array<string>}
     */
    public static function normalizeSite(mixed $config, string $source): array
    {
        $default = is_array($config) ? ($config['default'] ?? null) : null;
        $enabled = is_array($config) ? ($config['enabled'] ?? null) : null;

        if (! is_string($default) || trim($default) === '' || ! is_array($enabled) || $enabled === []) {
            throw InvalidCurrencyException::malformed($source);
        }

        $currencies = array_values(array_unique(array_map(
            fn ($currency) => strtoupper(trim((string) $currency)),
            $enabled,
        )));

        foreach ($currencies as $currency) {
            if (! static::isSystemCurrency($currency)) {
                throw InvalidCurrencyException::unknown($currency, $source);
            }
        }

        $default = strtoupper(trim($default));

        if (! in_array($default, $currencies, true)) {
            throw InvalidCurrencyException::defaultNotEnabled($default, $source);
        }

        return ['default' => $default, 'enabled' => $currencies];
    }

    /** Where the current currencies come from, for error messages. */
    protected function describeSource(): string
    {
        $site = $this->siteContext->site();

        return $site === null ? 'no current site' : 'site ' . $site->id();
    }

    /** The bound site, or a hard failure: currency never comes from outside a site. */
    protected function contextSite(): Site
    {
        return $this->siteContext->site()
            ?? throw InvalidSiteException::noCurrentSite('currency resolution');
    }

    /**
     * Installation whitelist, validated: non-empty and every code an ISO 4217 currency.
     *
     * @return array<string>
     */
    protected static function system(): array
    {
        $config = SupportUtils::getCurrencyConfig();

        if (! is_array($config) || $config === []) {
            throw InvalidCurrencyException::invalidSystemConfig('it needs a non-empty list of ISO 4217 codes');
        }

        $currencies = [];

        foreach ($config as $currency) {
            if (! is_string($currency)) {
                throw InvalidCurrencyException::invalidSystemConfig('it must be a plain list of ISO 4217 codes, not a map');
            }

            $currencies[] = strtoupper(trim($currency));
        }

        $currencies = array_values(array_unique($currencies));

        $iso = new ISOCurrencies;

        foreach ($currencies as $currency) {
            // Currency's constructor rejects anything but three letters before contains() can look.
            if (! preg_match('/^[A-Z]{3}$/', $currency) || ! $iso->contains(new Currency($currency))) {
                throw InvalidCurrencyException::invalidSystemConfig("[{$currency}] is not an ISO 4217 currency");
            }
        }

        return $currencies;
    }
}
