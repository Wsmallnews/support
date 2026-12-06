<?php

namespace Wsmallnews\Support\Features\Money\Pricing;

use Wsmallnews\Support\Exceptions\SupportException;

/**
 * Priceable subjects registered by the packages that own them. Support reads it to build the
 * currency pricing page and to convert base columns when a site's default currency changes.
 *
 * Static by design (written while packages register, read afterwards): packages may register
 * their subjects before this package binds its singleton, so the store must not live on one
 * container instance. flush() resets it in tests.
 */
class PriceableRegistry
{
    /** @var array<class-string, Priceable> */
    protected static array $subjects = [];

    /** Register or replace the definition of a subject model. */
    public function register(Priceable $priceable): void
    {
        static::$subjects[$priceable->model] = $priceable;
    }

    /** @return array<class-string, Priceable> */
    public function all(): array
    {
        return static::$subjects;
    }

    public function has(string $model): bool
    {
        return isset(static::$subjects[$model]);
    }

    /** @throws SupportException when the model was never registered */
    public function for(string $model): Priceable
    {
        return static::$subjects[$model]
            ?? throw new SupportException("Model [{$model}] is not registered as a priceable subject.");
    }

    public function flush(): void
    {
        static::$subjects = [];
    }
}
