<?php

namespace Wsmallnews\Support\Policies;

use Illuminate\Database\Eloquent\Model;
use Wsmallnews\Support\Features\Permission\PermissionManager;

/**
 * Generic panel resource policy: checks the permission node of the active
 * resource registration (site + partition) instead of letting resources bypass
 * Laravel's policy layer.
 */
class PanelResourcePolicy
{
    public function viewAny($user): bool
    {
        return $this->allows($user, 'viewAny');
    }

    public function view($user, ?Model $record = null): bool
    {
        return $this->allows($user, 'view', $record);
    }

    public function create($user): bool
    {
        return $this->allows($user, 'create');
    }

    public function update($user, ?Model $record = null): bool
    {
        return $this->allows($user, 'update', $record);
    }

    public function delete($user, ?Model $record = null): bool
    {
        return $this->allows($user, 'delete', $record);
    }

    public function deleteAny($user): bool
    {
        return $this->allows($user, 'deleteAny');
    }

    public function export($user): bool
    {
        return $this->allows($user, 'export');
    }

    public function restore($user, ?Model $record = null): bool
    {
        return $this->allows($user, 'restore', $record);
    }

    public function restoreAny($user): bool
    {
        return $this->allows($user, 'restoreAny');
    }

    public function forceDelete($user, ?Model $record = null): bool
    {
        return $this->allows($user, 'forceDelete', $record);
    }

    public function forceDeleteAny($user): bool
    {
        return $this->allows($user, 'forceDeleteAny');
    }

    public function replicate($user, ?Model $record = null): bool
    {
        return $this->allows($user, 'replicate', $record);
    }

    public function reorder($user, ?Model $record = null): bool
    {
        return $this->allows($user, 'reorder', $record);
    }

    public function attach($user, ?Model $record = null): bool
    {
        return $this->allows($user, 'attach', $record);
    }

    public function detach($user, ?Model $record = null): bool
    {
        return $this->allows($user, 'detach', $record);
    }

    public function detachAny($user, ?Model $record = null): bool
    {
        return $this->allows($user, 'detachAny', $record);
    }

    public function associate($user, ?Model $record = null): bool
    {
        return $this->allows($user, 'associate', $record);
    }

    public function dissociate($user, ?Model $record = null): bool
    {
        return $this->allows($user, 'dissociate', $record);
    }

    public function dissociateAny($user, ?Model $record = null): bool
    {
        return $this->allows($user, 'dissociateAny', $record);
    }

    protected function allows(mixed $user, string $ability, ?Model $record = null): bool
    {
        return app(PermissionManager::class)->checkActiveResource($user, $ability, $record ? $record::class : null);
    }
}
