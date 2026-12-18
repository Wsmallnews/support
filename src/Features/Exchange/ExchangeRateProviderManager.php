<?php

namespace Wsmallnews\Support\Features\Exchange;

use Closure;
use Wsmallnews\Support\Exceptions\SupportException;
use Wsmallnews\Support\Features\Exchange\Providers\EcbProvider;
use Wsmallnews\Support\Features\Exchange\Providers\ExchangeRateProvider;
use Wsmallnews\Support\Features\Exchange\Providers\OpenErApiProvider;
use Wsmallnews\Support\Support\Utils as SupportUtils;

/** Picks the configured exchange-rate provider; applications register extra ones with extend(). */
class ExchangeRateProviderManager
{
    /** @var array<class-string<ExchangeRateProvider>> */
    protected const BUILT_IN = [
        'ecb' => EcbProvider::class,
        'open_er_api' => OpenErApiProvider::class,
    ];

    /** @var array<string, Closure(array<string, mixed>): ExchangeRateProvider> */
    protected array $customCreators = [];

    /** @param  Closure(array<string, mixed>): ExchangeRateProvider  $creator  Receives the provider's config block */
    public function extend(string $name, Closure $creator): void
    {
        $this->customCreators[$name] = $creator;
    }

    /** The provider `sn.support.exchange.default` names, for callers that must pass a name explicitly. */
    public function defaultName(): string
    {
        return (string) SupportUtils::getExchangeConfig('default', 'ecb');
    }

    /** The provider named, else `sn.support.exchange.default`; its config block is passed to it. */
    public function provider(?string $name = null): ExchangeRateProvider
    {
        $name ??= $this->defaultName();

        $config = SupportUtils::getExchangeConfig("providers.{$name}");

        if (! is_array($config)) {
            throw new SupportException("Exchange rate provider [{$name}] is not configured under sn.support.exchange.providers.");
        }

        if (isset($this->customCreators[$name])) {
            return ($this->customCreators[$name])($config);
        }

        $class = static::BUILT_IN[$name] ?? null;

        if ($class === null) {
            throw new SupportException("Exchange rate provider [{$name}] is unknown; register it with ExchangeRateProviderManager::extend().");
        }

        return new $class($config);
    }
}
