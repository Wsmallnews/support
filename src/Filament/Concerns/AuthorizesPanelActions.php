<?php

namespace Wsmallnews\Support\Filament\Concerns;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Illuminate\Auth\Access\Response;

/**
 * Authorizes custom Filament panel actions against the component's permission group.
 *
 * Actions on custom Livewire components do not pass through a resource policy;
 * this trait maps them to package abilities and checks the component's own
 * scope. Components with custom action names override getPanelActionAbility().
 */
trait AuthorizesPanelActions
{
    use ChecksPanelPermission;

    public function getDefaultActionAuthorizationResponse(Action $action): ?Response
    {
        $ability = $this->getPanelActionAbility($action);

        if ($ability === null) {
            return null;
        }

        $allowed = static::canPanelPermission(
            $ability,
            static::class,
            method_exists($this, 'getPanelPermissionOverrides') ? $this->getPanelPermissionOverrides() : [],
        );

        return $allowed ? Response::allow() : Response::deny();
    }

    /**
     * Ability checked for a panel action; custom action names override this.
     */
    protected function getPanelActionAbility(Action $action): ?string
    {
        return match (true) {
            $action instanceof CreateAction => 'create',
            $action instanceof EditAction => 'update',
            $action instanceof DeleteAction => 'delete',
            default => null,
        };
    }
}
