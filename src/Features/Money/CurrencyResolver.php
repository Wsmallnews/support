<?php

namespace Wsmallnews\Support\Features\Money;

use Money\Currencies\ISOCurrencies;
use Money\Currency;
use Wsmallnews\Support\Exceptions\InvalidCurrencyException;
use Wsmallnews\Support\Features\Site\Site;
use Wsmallnews\Support\Features\Site\SiteContext;
use Wsmallnews\Support\Features\Site\SiteRegistry;
use Wsmallnews\Support\Support\Utils as SupportUtils;

/**
 * Resolves the currencies in play:
 *
 * - installation: `sn-support.currencies.default` and `.enabled` — validates
 *   every site currency and builds the exchange-rate pairs,
 * - site: `Site::$defaultCurrency` + `Site::$enabledCurrencies` only.
 *
 * Money belongs to a site, so a missing site fails loudly instead of borrowing
 * a currency. Callers in a panel read the site from SiteContext; console/queue
 * calls must pass an explicit currency.
 */
class CurrencyResolver
{
    /** Session key of the visitor's chosen display currency. */
    public const DISPLAY_SESSION_KEY = 'sn.support.display-currency';

    public function __construct(protected SiteContext $siteContext) {}

    /** Installation-level currency whitelist (ISO 4217), upper-cased. */
    public static function systemEnabled(): array
    {
        return static::system()['enabled'];
    }

    /** Installation-level fallback for a site that declares no default. */
    public static function systemDefault(): string
    {
        return static::system()['default'];
    }

    public static function isSystemCurrency(string $currency): bool
    {
        return in_array(strtoupper(trim($currency)), static::systemEnabled(), true);
    }

    /** Fail at boot on a misshapen sn.support.currencies instead of on the first conversion. */
    public static function assertSystemConfig(): void
    {
        static::system();
    }

    /** Base currency of the current site; fails without one. */
    public function default(): string
    {
        return $this->forCurrentSite()['default'];
    }

    /** Currencies the current site supports; fails without one. */
    public function enabled(): array
    {
        return $this->forCurrentSite()['enabled'];
    }

    /**
     * Currencies of the current request site; fails without one.
     *
     * @return array{default: string, enabled: array<string>}
     */
    public function forCurrentSite(): array
    {
        return static::forSite($this->siteContext->requireSite('currency resolution'));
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
     * Base currency of the site a row belongs to (the row's `site` column).
     * Unknown or missing sites return null so callers can fall back explicitly.
     */
    public static function forSiteKey(mixed $siteKey): ?string
    {
        if (! is_string($siteKey) || $siteKey === '') {
            return null;
        }

        $site = app(SiteRegistry::class)->get($siteKey);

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
        return static::normalizeSite($site->currencies(), 'site ' . $site->id());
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

    /**
     * Installation currency block, validated: a default and a non-empty list of
     * ISO 4217 codes, with the default inside the list.
     *
     * @return array{default: string, enabled: array<string>}
     */
    protected static function system(): array
    {
        $config = SupportUtils::getCurrencyConfig();

        if (! is_array($config) || $config === []) {
            throw InvalidCurrencyException::invalidSystemConfig('it needs a `default` and a non-empty `enabled` list of ISO 4217 codes');
        }

        $default = $config['default'] ?? null;
        $enabled = $config['enabled'] ?? null;

        if (! is_string($default) || trim($default) === '' || ! is_array($enabled) || $enabled === []) {
            throw InvalidCurrencyException::invalidSystemConfig('it needs a string `default` and a non-empty `enabled` list');
        }

        $currencies = [];

        foreach ($enabled as $currency) {
            if (! is_string($currency)) {
                throw InvalidCurrencyException::invalidSystemConfig('`enabled` must be a plain list of ISO 4217 codes');
            }

            $currencies[] = strtoupper(trim($currency));
        }

        $currencies = array_values(array_unique($currencies));
        $default = strtoupper(trim($default));

        $iso = new ISOCurrencies;

        foreach ($currencies as $currency) {
            // Currency's constructor rejects anything but three letters before contains() can look.
            if (! preg_match('/^[A-Z]{3}$/', $currency) || ! $iso->contains(new Currency($currency))) {
                throw InvalidCurrencyException::invalidSystemConfig("[{$currency}] is not an ISO 4217 currency");
            }
        }

        if (! in_array($default, $currencies, true)) {
            throw InvalidCurrencyException::defaultNotEnabled($default, 'sn.support.currencies');
        }

        return ['default' => $default, 'enabled' => $currencies];
    }
}
