<?php

namespace Wsmallnews\Support\Filament\Concerns;

use Closure;
use Filament\Pages\PageConfiguration;
use Filament\Panel;
use Filament\Resources\ResourceConfiguration;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Wsmallnews\Support\Exceptions\InvalidSiteException;
use Wsmallnews\Support\Features\Modules\ModuleRegistry;
use Wsmallnews\Support\Features\Site\FrontendConfig;
use Wsmallnews\Support\Features\Site\FrontendRegistry;
use Wsmallnews\Support\Features\Site\Site;
use Wsmallnews\Support\Features\Site\SiteRegistry;
use Wsmallnews\Support\Filament\Resources\ResourceBundle;
use Wsmallnews\Support\Support\Utils as SupportUtils;

/**
 * Registers a plugin's admin components on the panel's site and its frontends.
 *
 * The panel already owns the data space, so components are registered exactly
 * once; what a plugin may declare here is how it is reached over HTTP
 * (frontend) and which partition of the site each component writes to.
 */
trait RegistersSites
{
    protected ?FrontendConfig $frontendConfig = null;

    /** @var array<class-string|string, mixed> */
    protected array $siteResources = [];

    /** @var array<class-string|string, mixed> */
    protected array $sitePages = [];

    /** @var array<class-string<string>, bool> */
    protected array $bundles = [];

    /**
     * Declare this plugin's frontend entry. The data space is not chosen here:
     * it is the panel's site. Omitted prefix means the plugin's short name; an
     * empty prefix serves the host root.
     * A plugin has at most one frontend per site; module behavior options can
     * be set on the same builder with option()/options().
     */
    public function frontend(?Closure $configure = null): static
    {
        if ($this->frontendConfig !== null) {
            throw new InvalidArgumentException(
                "Plugin [{$this->getId()}] may declare only one frontend."
            );
        }

        $config = new FrontendConfig($this->getId());

        if ($configure !== null) {
            $configure($config);
        }

        $this->frontendConfig = $config;

        return $this;
    }

    public function getFrontendConfig(): ?FrontendConfig
    {
        return $this->frontendConfig;
    }

    /**
     * @param  array<int|string, mixed>  $resources
     */
    public function resources(array $resources): static
    {
        $this->siteResources = array_merge($this->siteResources, $resources);

        return $this;
    }

    /**
     * @param  array<int|string, mixed>  $pages
     */
    public function pages(array $pages): static
    {
        $this->sitePages = array_merge($this->sitePages, $pages);

        return $this;
    }

    /** Register a package's components as one unit (see ResourceBundle). */
    public function bundle(ResourceBundle $bundle): static
    {
        $this->bundles[$bundle::class] = true;

        $entries = $bundle->toArray();

        return $this->resources($entries['resources'])->pages($entries['pages']);
    }

    public function hasBundle(string $bundleClass): bool
    {
        return isset($this->bundles[$bundleClass]);
    }

    /** Register the plugin's frontends and its components on the panel's site. */
    protected function registerSiteComponents(Panel $panel): void
    {
        $site = app(SiteRegistry::class)->forPanel($panel);

        $this->registerFrontends($site);

        $resources = [];
        $pages = [];
        $seen = [];
        $seenPartitions = [];

        foreach ([...$this->resourceEntries(), ...$this->pageEntries()] as [$class, $overrides]) {
            $key = $this->configurationKey($class, $overrides);
            $partition = $this->declaredPartition($class, $overrides);

            $this->assertUniqueConfiguration($class, $key, $seen);
            $this->assertUniquePartition($class, $partition ?? 'main', $seenPartitions);

            $configuration = $this->buildConfiguration($class, $key, $overrides, $partition);
            $this->assertSlugAvailable($panel, $configuration, $resources, $pages);

            if ($configuration instanceof ResourceConfiguration) {
                $resources[] = $configuration;
            } else {
                $pages[] = $configuration;
            }
        }

        if ($resources !== []) {
            $panel->resources($resources);
        }

        if ($pages !== []) {
            $panel->pages($pages);
        }
    }

    /** Turn the declared frontend into a registry entry bound to the panel's site. */
    protected function registerFrontends(Site $site): void
    {
        if ($this->frontendConfig === null) {
            return;
        }

        app(FrontendRegistry::class)->register($this->frontendConfig->toFrontend($site->key));
    }

    /**
     * A class registered several times needs a distinct key per extra instance.
     *
     * @param  array<string, class-string>  $seen
     */
    protected function assertUniqueConfiguration(string $class, string $key, array &$seen): void
    {
        $identity = "{$class}|{$key}";

        if (isset($seen[$identity])) {
            throw InvalidSiteException::duplicateConfiguration('panel', $class, $key);
        }

        $seen[$identity] = $class;
    }

    /**
     * Partition a registration writes to; null means the implicit site base scope
     * and is left unset on the configuration. Components using HasPartition can
     * only resolve to main.
     */
    protected function declaredPartition(string $class, array $overrides): ?string
    {
        $partition = filled($overrides['partition'] ?? null)
            ? (string) $overrides['partition']
            : $this->defaultPartition($class);

        if (! $this->usesPartition($class)) {
            if ($partition !== null && $partition !== 'main') {
                throw InvalidSiteException::unsupportedPartition($class, $partition);
            }

            return 'main';
        }

        return $partition;
    }

    protected function defaultPartition(string $class): ?string
    {
        if (! method_exists($class, 'getDefaultPartition')) {
            return null;
        }

        $partition = $class::getDefaultPartition();

        return filled($partition) ? (string) $partition : null;
    }

    /** A class using HasPartition declares that it has no partition of its own. */
    protected function usesPartition(string $class): bool
    {
        return ! method_exists($class, 'hasPartition') || $class::hasPartition() !== false;
    }

    /**
     * The same component class may be mounted in several partitions, never twice
     * in the same one on a site: those registrations would share the same data
     * space and permission nodes.
     *
     * @param  array<class-string, array<string, bool>>  $seen
     */
    protected function assertUniquePartition(string $class, string $partition, array &$seen): void
    {
        if (isset($seen[$class][$partition])) {
            throw InvalidSiteException::duplicatePartition('panel', $class, $partition);
        }

        $seen[$class][$partition] = true;
    }

    /**
     * One route per slug: two registrations sharing one would silently leave a
     * single page, and two classes with the same default slug collide too.
     *
     * @param  list<ResourceConfiguration|PageConfiguration>  $resources
     * @param  list<ResourceConfiguration|PageConfiguration>  $pages
     */
    protected function assertSlugAvailable(Panel $panel, ResourceConfiguration | PageConfiguration $configuration, array $resources, array $pages): void
    {
        $slug = $configuration->getSlug();

        if (blank($slug)) {
            return;
        }

        $registered = [];

        foreach ([...$panel->getResourceConfigurations(), ...$panel->getPageConfigurations(), ...$resources, ...$pages] as $existing) {
            if (filled($existing->getSlug())) {
                $registered[$existing->getSlug()] = $existing->getKey();
            }
        }

        if (isset($registered[$slug])) {
            throw InvalidSiteException::duplicateSlug(
                $configuration->resource ?? $configuration->page,
                $slug,
                $registered[$slug],
                $configuration->getKey(),
            );
        }
    }

    /**
     * Configuration key: explicit keys win, otherwise a deterministic key is
     * derived from the plugin and class so two plugins mounting one class never
     * share "default".
     */
    protected function configurationKey(string $class, array $overrides): string
    {
        return filled($overrides['key'] ?? null)
            ? (string) $overrides['key']
            : Str::slug("{$this->getId()}-" . Str::kebab(class_basename($class)));
    }

    /** Base slug of a class as this plugin registers it. */
    protected function ownedSlug(string $class): string
    {
        $slug = $class::getDefaultSlug();

        if (ModuleRegistry::moduleOf($class) === $this->getId()) {
            return $slug;
        }

        $plugin = Str::slug(Str::after($this->getId(), 'sn-')) ?: Str::slug($this->getId());

        return "{$plugin}-{$slug}";
    }

    protected function buildConfiguration(string $class, string $key, array $overrides, ?string $partition = null): ResourceConfiguration | PageConfiguration
    {
        $configuration = $class::make($key);

        $slug = filled($overrides['slug'] ?? null) ? (string) $overrides['slug'] : $this->ownedSlug($class);
        $configuration->slug(filled($overrides['key'] ?? null) ? "{$slug}/{$overrides['key']}" : $slug);

        foreach ($overrides as $name => $value) {
            if (in_array($name, ['key', 'slug', 'partition', 'navigation_group'], true)) {
                continue;
            }

            $configuration = $this->applyConfigurationValue($configuration, $name, $value);
        }

        // A component names the slice of the site it writes to; the site itself
        // is never passed in, it is the panel's.
        if ($partition !== null && method_exists($configuration, 'partition')) {
            $configuration->partition($partition);
        }

        if (method_exists($configuration, 'moduleId') && blank($configuration->getModuleId())) {
            $configuration->moduleId($this->getId());
        }

        if (method_exists($configuration, 'navigationGroup')) {
            $group = $overrides['navigation_group'] ?? $this->defaultNavigationGroup();

            if ($group !== null) {
                $configuration->navigationGroup(
                    $group instanceof Closure
                        ? $group
                        : (is_string($group) && str_contains($group, '::') ? fn () => __($group) : $group)
                );
            }
        }

        return $configuration;
    }

    protected function applyConfigurationValue(ResourceConfiguration | PageConfiguration $configuration, string $name, mixed $value): ResourceConfiguration | PageConfiguration
    {
        if ($value instanceof Closure) {
            $value = $value();
        }

        if (is_string($value) && str_contains($value, '::')) {
            $value = fn () => __($value);
        }

        if ($name === 'custom_properties') {
            if (is_array($value) && method_exists($configuration, 'customProperties')) {
                $configuration->customProperties($value);
            }

            return $configuration;
        }

        $setter = Str::camel($name);

        if (! method_exists($configuration, $setter)) {
            $component = $configuration->resource ?? $configuration->page;

            throw new InvalidArgumentException(
                "Unknown configuration key [{$name}] for component [{$component}]. Check the entry overrides."
            );
        }

        $configuration->{$setter}($value);

        return $configuration;
    }

    /** Module-wide navigation group. */
    protected function defaultNavigationGroup(): mixed
    {
        return config($this->configKey() . '.panel_register.global_default.navigation_group');
    }

    /**
     * Config key of the plugin; package and host configs share the file/key
     * `sn-{name}` (plugin id "sn-cms" reads "sn-cms").
     */
    protected function configKey(): string
    {
        return SupportUtils::moduleConfigKey($this->getId());
    }

    /**
     * @return list<array{0: class-string, 1: array<string, mixed>}>
     */
    protected function resourceEntries(): array
    {
        return $this->mergeEntries((array) config($this->configKey() . '.panel_register.resources', []), $this->siteResources);
    }

    /**
     * @return list<array{0: class-string, 1: array<string, mixed>}>
     */
    protected function pageEntries(): array
    {
        return $this->mergeEntries((array) config($this->configKey() . '.panel_register.pages', []), $this->sitePages);
    }

    /**
     * Normalise the list/map form into [class, overrides] tuples; a later map
     * entry for the same class merges into the first, a tuple is a second instance.
     *
     * @param  array<int|string, mixed>  $entries
     * @return list<array{0: class-string, 1: array<string, mixed>}>
     */
    protected function mergeEntries(array $defaults, array $custom): array
    {
        $merged = [];
        $instances = 0;

        foreach ([$defaults, $custom] as $entries) {
            foreach ($entries as $key => $value) {
                $instance = false;

                if (is_int($key)) {
                    $instance = is_array($value);
                    [$class, $overrides] = is_array($value)
                        ? [$value[0], (array) ($value[1] ?? [])]
                        : [$value, []];
                } else {
                    [$class, $overrides] = [$key, is_array($value) ? $value : []];
                }

                $identity = $instance ? $class . '|#' . $instances++ : $class;

                if (isset($merged[$identity])) {
                    $merged[$identity][1] = array_merge($merged[$identity][1], $overrides);
                } else {
                    $merged[$identity] = [$class, $overrides];
                }
            }
        }

        return array_values($merged);
    }
}
