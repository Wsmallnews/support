<?php

namespace Wsmallnews\Support\Features\Permission;

use Illuminate\Support\Str;
use Wsmallnews\Support\Features\Modules\ModuleRegistry;

/**
 * Startup registry of package-declared permission groups.
 *
 * Packages register their own groups; callers only mount components with a
 * site/partition. Components without a declared group fall back to a standard
 * CRUD group derived from the component identity.
 */
class PermissionRegistry
{
    /** @var array<string, array<string, PermissionGroup>> module => key => group */
    protected array $groups = [];

    public function register(PermissionGroup $group): void
    {
        $this->groups[$group->module][$group->key] = $group;
    }

    public function get(string $module, string $key): ?PermissionGroup
    {
        return $this->groups[$module][$key] ?? null;
    }

    public function has(string $module, string $key): bool
    {
        return isset($this->groups[$module][$key]);
    }

    /** @return array<string, PermissionGroup> keyed by "module:key" */
    public function all(): array
    {
        $groups = [];

        foreach ($this->groups as $module => $moduleGroups) {
            foreach ($moduleGroups as $key => $group) {
                $groups["{$module}:{$key}"] = $group;
            }
        }

        return $groups;
    }

    public function forComponent(string $componentClass): PermissionGroup
    {
        $module = ModuleRegistry::moduleOf($componentClass)
            ?? config('sn.support.permission.application_module', 'app');

        $key = $this->groupKeyForComponent($componentClass);

        return $this->get($module, $key) ?? $this->defaultGroup($module, $key);
    }

    public function groupKeyForComponent(string $componentClass): string
    {
        if (method_exists($componentClass, 'getPermissionGroup')) {
            return (string) $componentClass::getPermissionGroup();
        }

        $name = Str::of(class_basename($componentClass))
            ->replaceEnd('Resource', '')
            ->replaceEnd('Page', '')
            ->replaceEnd('Widget', '')
            ->toString();

        return Str::snake($name);
    }

    protected function defaultGroup(string $module, string $key): PermissionGroup
    {
        return new PermissionGroup(
            module: $module,
            key: $key,
            label: Str::headline($key),
            abilities: [
                'viewAny' => fn (): string => __('sn-support::permission.abilities.view_any'),
                'view' => fn (): string => __('sn-support::permission.abilities.view'),
                'create' => fn (): string => __('sn-support::permission.abilities.create'),
                'update' => fn (): string => __('sn-support::permission.abilities.update'),
                'delete' => fn (): string => __('sn-support::permission.abilities.delete'),
                'deleteAny' => fn (): string => __('sn-support::permission.abilities.delete_any'),
                'restore' => fn (): string => __('sn-support::permission.abilities.restore'),
                'restoreAny' => fn (): string => __('sn-support::permission.abilities.restore_any'),
            ],
        );
    }

    /** Reset declared groups (tests only); the built-in role group is re-registered by the provider. */
    public function flush(): void
    {
        $this->groups = [];
    }
}
