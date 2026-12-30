<?php

namespace Wsmallnews\Support\Features\Permission;

use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Resources\Resource;
use Illuminate\Support\Facades\Gate;
use RuntimeException;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\Exceptions\RoleDoesNotExist;
use Spatie\Permission\PermissionRegistrar;
use Throwable;
use Wsmallnews\Support\Features\Site\SiteContext;
use Wsmallnews\Support\Features\Site\SiteRegistry;
use Wsmallnews\Support\Filament\Concerns\AuthorizesPanelWidget;

/**
 * Resolves panel/site/partition permission scopes and performs guard-aware checks.
 */
class PermissionManager
{
    public function __construct(protected PermissionRegistry $registry) {}

    public function registry(): PermissionRegistry
    {
        return $this->registry;
    }

    public function guard(?Panel $panel = null): string
    {
        $panel ??= Filament::getCurrentPanel();

        return $panel?->getAuthGuard() ?? (string) config('auth.defaults.guard');
    }

    public function siteKey(?Panel $panel = null): ?string
    {
        $panel ??= Filament::getCurrentPanel();

        if ($panel === null) {
            return app(SiteContext::class)->siteKey();
        }

        return app(SiteRegistry::class)->forPanel($panel)->key;
    }

    /**
     * Spatie team id of a panel.
     *
     * Tenant panels use the active Filament tenant; non-tenant panels must be
     * declared explicitly in sn.support.permission.panel_team_ids. There is no
     * shared fallback id: a missing mapping is a configuration error.
     */
    public function teamId(?Panel $panel = null): int | string | null
    {
        if (! config('permission.teams')) {
            return null;
        }

        $panel ??= Filament::getCurrentPanel();

        if ($panel === null) {
            throw new RuntimeException('Cannot resolve a permission team without an active Filament panel.');
        }

        if ($panel->hasTenancy()) {
            return Filament::getTenant()?->getKey();
        }

        $teamIds = (array) config('sn.support.permission.panel_team_ids', []);

        if (! array_key_exists($panel->getId(), $teamIds) || blank($teamIds[$panel->getId()])) {
            throw new RuntimeException(
                "Panel [{$panel->getId()}] has no permission team id. Add it to sn.support.permission.panel_team_ids."
            );
        }

        return $teamIds[$panel->getId()];
    }

    public function applyTeam(int | string | null $teamId, mixed $user = null): void
    {
        if (! config('permission.teams')) {
            return;
        }

        $registrar = app(PermissionRegistrar::class);

        if ((string) $registrar->getPermissionsTeamId() === (string) $teamId) {
            return;
        }

        $registrar->setPermissionsTeamId($teamId);

        if ($user !== null && method_exists($user, 'unsetRelation')) {
            $user->unsetRelation('roles');
            $user->unsetRelation('permissions');
        }
    }

    public function isSuperAdmin(mixed $user, ?string $guard = null, int | string | null $teamId = null): bool
    {
        $role = config('sn.support.permission.super_admin_role');

        if (blank($role) || ! method_exists($user, 'hasRole')) {
            return false;
        }

        $this->applyTeam($teamId ?? $this->teamId(), $user);

        try {
            return (bool) $user->hasRole($role, $guard ?? $this->guard());
        } catch (RoleDoesNotExist | PermissionDoesNotExist) {
            return false;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Resolve the permission scope of one component registration.
     *
     * @param  array{site?: string, module?: string, partition?: string, config?: object}  $overrides
     * @return array{site: string, module: string, partition: string, group: PermissionGroup, groupKey: string}
     */
    public function scopeForComponent(string $componentClass, ?object $config = null, array $overrides = []): array
    {
        $scope = $this->resolveScopeForComponent($componentClass, $config, $overrides);

        if ($scope === null) {
            throw new RuntimeException("Cannot resolve a complete permission scope for component [{$componentClass}].");
        }

        return $scope;
    }

    /**
     * @param  array{site?: string, module?: string, partition?: string, config?: object}  $overrides
     * @return array{site: string, module: string, partition: string, group: PermissionGroup, groupKey: string}|null
     */
    protected function resolveScopeForComponent(string $componentClass, ?object $config = null, array $overrides = []): ?array
    {
        $panel = Filament::getCurrentPanel();
        $group = $this->registry->forComponent($componentClass);

        $config ??= $this->ownConfiguration($componentClass);
        $supportsPartition = $this->componentHasPartition($componentClass);

        // A component declaring HasPartition has no partition of its own: its
        // permission nodes always belong to main, regardless of host config.
        if (! $supportsPartition) {
            $config = null;
        }

        $site = $overrides['site'] ?? $this->siteKey($panel);

        if (blank($site)) {
            return null;
        }

        $partition = ! $supportsPartition
            ? 'main'
            : (filled($overrides['partition'] ?? null)
                ? (string) $overrides['partition']
                : $this->partitionFor($componentClass, $config));

        return [
            'site' => (string) $site,
            'module' => $group->module,
            'partition' => $partition,
            'group' => $group,
            'groupKey' => $group->key,
        ];
    }

    public function partitionFor(string $componentClass, ?object $config = null): string
    {
        if (! $this->componentHasPartition($componentClass)) {
            return 'main';
        }

        if ($config !== null && method_exists($config, 'getPartition') && filled($config->getPartition())) {
            return (string) $config->getPartition();
        }

        if (method_exists($componentClass, 'getDefaultPartition')) {
            try {
                $default = $componentClass::getDefaultPartition();

                if (filled($default)) {
                    return (string) $default;
                }
            } catch (Throwable) {
            }
        }

        return 'main';
    }

    /** A class using HasPartition declares that it has no partition of its own. */
    public function componentHasPartition(string $componentClass): bool
    {
        return ! method_exists($componentClass, 'hasPartition') || $componentClass::hasPartition() !== false;
    }

    public function nodeForComponent(string $componentClass, string $ability, array $overrides = []): string
    {
        $scope = $this->scopeForComponent($componentClass, $overrides['config'] ?? null, $overrides);

        return $scope['group']->node($ability, $scope['site'], $scope['partition']);
    }

    /**
     * Check one ability through the Gate (honouring host before hooks) with an explicit guard.
     */
    public function check(mixed $user, string $ability, string $componentClass, array $overrides = []): bool
    {
        if ($user === null) {
            return false;
        }

        $scope = $this->resolveScopeForComponent($componentClass, $overrides['config'] ?? null, $overrides);

        if ($scope === null) {
            return false;
        }

        return $this->checkGroup($user, $ability, $scope['group'], $scope['site'], $scope['partition'], $overrides);
    }

    /**
     * Check one ability against a declared permission group and explicit scope.
     */
    protected function checkGroup(mixed $user, string $ability, PermissionGroup $group, string $site, string $partition, array $overrides = []): bool
    {
        if ($user === null || ! $group->hasAbility($ability)) {
            return false;
        }

        $guard = $overrides['guard'] ?? $this->guard();
        $teamId = $overrides['team_id'] ?? $this->teamId();

        if (config('permission.teams') && $teamId === null) {
            return false;
        }

        $this->applyTeam($teamId, $user);

        if ($this->isSuperAdmin($user, $guard, $teamId)) {
            return true;
        }

        $node = $group->node($ability, $site, $partition);

        try {
            return (bool) Gate::forUser($user)->allows($node, [$guard]);
        } catch (PermissionDoesNotExist) {
            return false;
        }
    }

    /**
     * Check an ability for the active resource registration of a model.
     *
     * Policies do not receive the resource class, so the exact registration is
     * taken from Filament's current resource configuration key. Missing or
     * mismatched registrations fail closed; there is no model-based fallback.
     */
    public function checkActiveResource(mixed $user, string $ability, ?string $modelClass = null, array $overrides = []): bool
    {
        if ($user === null) {
            return false;
        }

        $panel = Filament::getCurrentPanel();

        if ($panel === null) {
            return false;
        }

        $config = $this->activeResourceConfiguration($panel);

        if ($config === null) {
            return false;
        }

        if ($modelClass !== null && $config->getResource()::getModel() !== $modelClass) {
            return false;
        }

        return $this->check($user, $ability, $config->getResource(), array_merge($overrides, [
            'config' => $config,
        ]));
    }

    public function activeComponentClass(?Panel $panel = null): ?string
    {
        $config = $this->activeConfiguration($panel);

        if ($config === null) {
            return null;
        }

        return $config->resource ?? $config->page ?? null;
    }

    public function activeResourceConfiguration(?Panel $panel = null): ?object
    {
        $panel ??= Filament::getCurrentPanel();

        if ($panel === null) {
            return null;
        }

        $resourceKey = Filament::getCurrentResourceConfigurationKey();

        if (blank($resourceKey)) {
            return null;
        }

        foreach ($panel->getResourceConfigurations() as $configuration) {
            if ($configuration->getKey() === $resourceKey) {
                return $configuration;
            }
        }

        return null;
    }

    public function activePageConfiguration(?Panel $panel = null): ?object
    {
        $panel ??= Filament::getCurrentPanel();

        if ($panel === null) {
            return null;
        }

        $pageKey = Filament::getCurrentPageConfigurationKey();

        if (blank($pageKey)) {
            return null;
        }

        foreach ($panel->getPageConfigurations() as $configuration) {
            if ($configuration->getKey() === $pageKey) {
                return $configuration;
            }
        }

        return null;
    }

    public function activeConfiguration(?Panel $panel = null): ?object
    {
        return $this->activeResourceConfiguration($panel) ?? $this->activePageConfiguration($panel);
    }

    protected function ownConfiguration(string $componentClass): ?object
    {
        if (! method_exists($componentClass, 'getConfiguration')) {
            return null;
        }

        if (! is_subclass_of($componentClass, Resource::class) && ! is_subclass_of($componentClass, Page::class)) {
            return null;
        }

        try {
            return $componentClass::getConfiguration();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Every component the panel exposes, keeping every configured registration (same class may be
     * mounted in several partitions) and adding plain panel resources/pages once each.
     *
     * @return array<int, array{class: string, config: ?object}>
     */
    public function panelComponents(?Panel $panel = null): array
    {
        $panel ??= Filament::getCurrentPanel();

        if ($panel === null) {
            return [];
        }

        $components = [];
        $configuredResources = [];
        $configuredPages = [];
        $widgetClasses = [];

        $appendWidgets = static function (string $ownerClass) use (&$widgetClasses): void {
            if (! method_exists($ownerClass, 'getWidgets')) {
                return;
            }

            try {
                $widgets = $ownerClass::getWidgets();
            } catch (Throwable) {
                return;
            }

            foreach ($widgets as $widget) {
                $widgetClass = is_string($widget) ? $widget : ($widget->widget ?? null);

                if (! is_string($widgetClass) || ! class_exists($widgetClass) || ! static::isPermissionWidget($widgetClass)) {
                    continue;
                }

                $widgetClasses[$widgetClass] = true;
            }
        };

        foreach ($panel->getResourceConfigurations() as $configuration) {
            $class = $configuration->getResource();
            $configuredResources[$class] = true;
            $components[] = ['class' => $class, 'config' => $configuration];
            $appendWidgets($class);
        }

        foreach ($panel->getResources() as $class) {
            if (! isset($configuredResources[$class])) {
                $components[] = ['class' => $class, 'config' => null];
                $appendWidgets($class);
            }
        }

        foreach ($panel->getPageConfigurations() as $configuration) {
            $class = $configuration->getPage();
            $configuredPages[$class] = true;
            $components[] = ['class' => $class, 'config' => $configuration];
            $appendWidgets($class);
        }

        foreach ($panel->getPages() as $class) {
            if (! isset($configuredPages[$class])) {
                $components[] = ['class' => $class, 'config' => null];
                $appendWidgets($class);
            }
        }

        foreach ($panel->getWidgets() as $class) {
            if (is_string($class) && class_exists($class) && static::isPermissionWidget($class)) {
                $widgetClasses[$class] = true;
            }
        }

        foreach (array_keys($widgetClasses) as $widgetClass) {
            $components[] = ['class' => $widgetClass, 'config' => null];
        }

        return $components;
    }

    protected static function isPermissionWidget(string $widgetClass): bool
    {
        return method_exists($widgetClass, 'getPermissionGroup')
            || in_array(AuthorizesPanelWidget::class, class_uses_recursive($widgetClass), true);
    }

    /**
     * Permission options of the current panel's registered components.
     *
     * @return array<string, string> node => label
     */
    public function panelPermissionOptions(?Panel $panel = null): array
    {
        $options = [];

        foreach ($this->panelPermissionGroups($panel) as $group) {
            foreach ($group['options'] as $name => $label) {
                $options[$name] = $label;
            }
        }

        return $options;
    }

    /**
     * Permission groups of the current panel, for role forms and lists.
     *
     * @return array<int, array{label: string, module: string, partition: string, options: array<string, string>}>
     */
    public function panelPermissionGroups(?Panel $panel = null): array
    {
        $panel ??= Filament::getCurrentPanel();

        if ($panel === null) {
            return [];
        }

        $site = $this->siteKey($panel);
        $groups = [];

        foreach ($this->panelComponents($panel) as $component) {
            $componentClass = $component['class'];

            if (! class_exists($componentClass)) {
                continue;
            }

            $scope = $this->scopeForComponent($componentClass, $component['config'], ['site' => $site]);
            $group = $scope['group'];
            $key = "{$group->module}:{$group->key}:{$scope['partition']}";

            if (! isset($groups[$key])) {
                $partLabel = $scope['partition'] === 'main' ? '' : " [{$scope['partition']}]";
                $groups[$key] = [
                    'label' => $group->getLabel() . $partLabel,
                    'module' => $group->module,
                    'partition' => $scope['partition'],
                    'options' => [],
                ];
            }

            foreach ($group->getAbilities() as $ability => $abilityLabel) {
                $name = $group->node($ability, $scope['site'], $scope['partition']);
                $groups[$key]['options'][$name] = $abilityLabel;
            }
        }

        return array_values($groups);
    }
}
