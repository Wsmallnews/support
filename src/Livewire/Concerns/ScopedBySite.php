<?php

namespace Wsmallnews\Support\Livewire\Concerns;

use Livewire\Attributes\Locked;
use RuntimeException;
use Wsmallnews\Support\Exceptions\InvalidScopeException;
use Wsmallnews\Support\Features\Modules\ModuleRegistry;
use Wsmallnews\Support\Features\Site\Site;
use Wsmallnews\Support\Features\Site\SiteContext;

/**
 * Site-bound component: resolves the frontend site the request is bound to and
 * the data partition it reads from.
 *
 * Every row belongs to (site, partition). The site comes from SiteContext, which
 * the persistent site middleware restores on Livewire updates; the partition
 * defaults to the site's main partition and a component narrows it by passing
 * `partition`, or by declaring getDefaultPartition() when the class is the
 * partition's owner (footer navigation, a category tree, ...).
 *
 * A class that declares its own partition is bound to it: passing a different
 * partition fails instead of silently retargeting the component.
 */
trait ScopedBySite
{
    /** Partition of the bound site; null follows the site's main partition. */
    #[Locked]
    public ?string $partition = null;

    /** Related resources keyed by relation name; each value is a partition. */
    #[Locked]
    public array $relatedPartition = [];

    /** The site bound to the current request. */
    public function site(): Site
    {
        return app(SiteContext::class)->requireSite();
    }

    public function siteKey(): string
    {
        return $this->site()->key;
    }

    /**
     * Effective frontend option: frontend override, then the module's config default.
     *
     * $owner selects the module:
     * - null: this component's own module (getOwnerModule())
     * - false: no module lookup, $default wins
     * - string: that module's frontend
     */
    public function getFrontendOption(string $path, mixed $default = null, string | false | null $owner = null): mixed
    {
        if ($owner === false) {
            return $default;
        }

        $module = $owner ?? $this->getOwnerModule();

        return $this->site()->getFrontendOption($module, $path, $default);
    }

    /** Owner module of this component, detected from ModuleRegistry by namespace. */
    public function getOwnerModule(): string
    {
        return ModuleRegistry::moduleOf(static::class)
            ?? throw new RuntimeException(sprintf(
                'Component [%s] belongs to no registered module; register one in the package ServiceProvider.',
                static::class
            ));
    }

    /**
     * Effective partition for reads and writes: the instance selection, else the
     * class declaration, else the site's main partition.
     */
    public function partition(): string
    {
        return $this->resolvePartition() ?? 'main';
    }

    /**
     * Partition of one related resource: the declared partition for that
     * relation, else this component's own partition.
     */
    public function partitionOf(string $related): string
    {
        $declared = $this->relatedPartition[$related] ?? null;

        return filled($declared) ? (string) $declared : $this->partition();
    }

    /**
     * Effective partition: the instance selection, or the class declaration.
     *
     * A declared partition is the component identity, so an instance may only
     * repeat it — selecting another partition is a wiring error, not an override.
     */
    protected function resolvePartition(): ?string
    {
        $declared = method_exists(static::class, 'getDefaultPartition') ? static::getDefaultPartition() : null;
        $declared = filled($declared) ? (string) $declared : null;
        $given = filled($this->partition) ? (string) $this->partition : null;

        if ($declared !== null && $given !== null && $given !== $declared) {
            throw InvalidScopeException::partitionConflict(static::class, $declared, $given);
        }

        return $given ?? $declared;
    }
}
