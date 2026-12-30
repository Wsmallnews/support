<?php

namespace Wsmallnews\Support\Filament\Resources\Roles\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Wsmallnews\Support\Filament\Actions\ActionComponents;

class RolesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable()
                    ->alignCenter()
                    ->toggleable(),
                TextColumn::make('name')
                    ->label(__('sn-support::permission.role.table.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('permissions_count')
                    ->label(__('sn-support::permission.role.table.permissions_count'))
                    ->counts('permissions')
                    ->alignCenter(),
                TextColumn::make('created_at')
                    ->label(__('sn-support::permission.role.table.created_at'))
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('updated_at')
                    ->label(__('sn-support::permission.role.table.updated_at'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->searchPlaceholder(__('sn-support::permission.role.table.search_placeholder'))
            ->filtersFormWidth(Width::Medium)
            ->recordActions([
                ...ActionComponents::recordActions([
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                ...ActionComponents::toolbarActions([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
