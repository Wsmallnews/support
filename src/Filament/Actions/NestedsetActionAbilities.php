<?php

namespace Wsmallnews\Support\Filament\Actions;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;

/**
 * Standard ability mapping for filament-nestedset page and widget actions.
 */
final class NestedsetActionAbilities
{
    public static function resolve(Action $action): ?string
    {
        return match (true) {
            $action instanceof CreateAction => 'create',
            $action instanceof EditAction => 'update',
            $action instanceof DeleteAction => 'delete',
            default => match ($action->getName()) {
                'moveNode' => 'reorder',
                'fixNestedset' => 'update',
                default => null,
            },
        };
    }
}
