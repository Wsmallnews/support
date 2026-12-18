<?php

namespace Wsmallnews\Support\Filament\Concerns;

use Wsmallnews\Support\Exceptions\InvalidScopeException;

/**
 * Defaults for a Filament component that only works when it was registered with
 * a configuration (a site's resources()/pages() entry, or a panel registration).
 *
 * The real implementation lives in CanBeConfigured, which reads the injected
 * configuration and overrides every method here. A consumer-built component that
 * forgets to use it hits these defaults and fails with a readable exception
 * instead of an undefined-method fatal — and never with a made-up partition that
 * would silently read another data space.
 */
trait RequiresConfiguration
{
    /** @throws InvalidScopeException */
    public static function getPartition(): string
    {
        throw InvalidScopeException::missingComponentConfiguration(static::class, 'partition');
    }

    /** No partition declared by default; a component or its registration may declare one. */
    public static function getDefaultPartition(): ?string
    {
        return null;
    }

    /**
     * @throws InvalidScopeException
     */
    public static function getRelatedPartition(string $related): string
    {
        throw InvalidScopeException::missingComponentConfiguration(static::class, "related partition [{$related}]");
    }

    /**
     * Module owning this component, used to address module-level registries.
     *
     * @throws InvalidScopeException
     */
    public static function getModuleId(): ?string
    {
        throw InvalidScopeException::missingComponentConfiguration(static::class, 'module id');
    }
}
