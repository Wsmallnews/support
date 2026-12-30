<?php

namespace Wsmallnews\Support\Features\Permission;

use Filament\Facades\Filament;
use Spatie\Permission\Exceptions\PermissionAlreadyExists;

/**
 * Creates the Spatie permission rows for every registered panel component.
 */
class PermissionSynchronizer
{
    public function __construct(
        protected PermissionRegistry $registry,
        protected PermissionManager $manager,
    ) {}

    /**
     * @return array{created: int, existing: int, permissions: array<string, list<string>>}
     */
    public function sync(?string $panelId = null): array
    {
        $created = 0;
        $existing = 0;
        $permissions = [];

        foreach ($this->panelNodes($panelId) as $guard => $nodes) {
            $permissions[$guard] = array_keys($nodes);

            foreach ($nodes as $name => $_) {
                if ($this->findPermission($name, $guard) !== null) {
                    $existing++;

                    continue;
                }

                $this->createPermission($name, $guard);
                $created++;
            }
        }

        return [
            'created' => $created,
            'existing' => $existing,
            'permissions' => $permissions,
        ];
    }

    /**
     * Ensure the selected permission names exist for the guard before assigning them.
     *
     * @param  array<int, string>  $names
     */
    public function ensurePermissions(array $names, string $guard): void
    {
        foreach (array_unique($names) as $name) {
            if (blank($name) || $this->findPermission($name, $guard) !== null) {
                continue;
            }

            $this->createPermission($name, $guard);
        }
    }

    /**
     * @return array<string, array<string, true>> guard => node => true
     */
    public function panelNodes(?string $panelId = null): array
    {
        $panels = Filament::getPanels();

        if (filled($panelId)) {
            $panels = array_filter($panels, fn ($panel): bool => $panel->getId() === $panelId);
        }

        $nodes = [];

        foreach ($panels as $panel) {
            $guard = $panel->getAuthGuard();

            if (blank($guard)) {
                continue;
            }

            $site = $this->manager->siteKey($panel);

            foreach ($this->manager->panelComponents($panel) as $component) {
                $componentClass = $component['class'];

                if (! class_exists($componentClass)) {
                    continue;
                }

                $scope = $this->manager->scopeForComponent($componentClass, $component['config'], ['site' => $site]);
                $group = $scope['group'];

                foreach (array_keys($group->getAbilities()) as $ability) {
                    $name = $group->node($ability, $scope['site'], $scope['partition']);
                    $nodes[$guard][$name] = true;
                }
            }
        }

        return $nodes;
    }

    protected function findPermission(string $name, string $guard): mixed
    {
        $permissionModel = config('permission.models.permission');

        return $permissionModel::query()
            ->where('name', $name)
            ->where('guard_name', $guard)
            ->first();
    }

    protected function createPermission(string $name, string $guard): mixed
    {
        $permissionModel = config('permission.models.permission');

        try {
            return $permissionModel::findOrCreate($name, $guard);
        } catch (PermissionAlreadyExists) {
            return $this->findPermission($name, $guard);
        }
    }
}
