<?php

namespace Wsmallnews\Support\Filament\Resources\ActivityLogs\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ExportAction as FilamentExportAction;
use Filament\Actions\ExportBulkAction as FilamentExportBulkAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Wsmallnews\Support\Enums\ActivityLogEvent;
use Wsmallnews\Support\Filament\Actions\ActionComponents;
use Wsmallnews\Support\Filament\Concerns\ChecksPanelPermission;
use Wsmallnews\Support\Filament\Filters\FilterComponents;
use Wsmallnews\Support\Filament\Resources\ActivityLogs\ActivityLogResource;
use Wsmallnews\Support\Filament\Resources\ActivityLogs\Concerns\SubjectTimelineAction;
use Wsmallnews\Support\Filament\Resources\ActivityLogs\Exports\ActivityLogExporter;
use Wsmallnews\Support\Filament\Tables\ColumnComponents;
use Wsmallnews\Support\Helpers\FilamentModelHelper;

class ActivityLogTable
{
    use ChecksPanelPermission;

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                static::IDColumn(),
                static::eventColumn(),
                static::subjectTypeColumn(),
                static::causerColumn(),
                static::descriptionColumn(),
                static::ipAddressColumn(),
                static::userAgentColumn(),
                static::createdAtColumn(),
            ])
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with([
                'causer', 'subject',
            ]))
            ->searchPlaceholder(__('sn-support::activity.table.filter.search_placeholder'))
            ->filtersFormWidth(Width::Medium)
            ->filters([
                static::onlyPanelFilter(),
                static::eventFilter(),
                static::subjectTypeFilter(),
                static::causerFilter(),
                FilterComponents::dateTimeRangeFilter('created_at', __('sn-support::activity.table.column.created_filter_label')),
            ])
            ->headerActions([
                static::exportHeaderAction(),
            ])
            ->recordActions([
                ...ActionComponents::recordActions([
                    SubjectTimelineAction::make()->color('info'),
                    ViewAction::make(),
                    static::revertAction(),
                    static::deleteAction(),
                ]),
            ])
            ->toolbarActions([
                ...ActionComponents::toolbarActions([
                    static::exportBulkAction(),
                    static::deleteBulkAction(),
                    static::revertBulkAction(),
                ]),
            ]);
    }

    // ---------------------------- Columns --------------------------------

    protected static function IDColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('id')
            ->label('ID')
            ->searchable()
            ->sortable()
            ->alignCenter()
            ->toggleable();
    }

    /** if config/activitylog.php activity_model is Wsmallnews\Support\Models\Activity，you can not use formatStateUsing、color、icon method */
    protected static function eventColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('event')
            ->label(__('sn-support::activity.table.column.event'))
            ->badge()
            // ->formatStateUsing(fn ($state) => ActivityLogEvent::tryFrom($state)?->getLabel() ?? ucfirst((string) $state))
            // ->color(fn ($state) => ActivityLogEvent::tryFrom($state)?->getColor() ?? 'gray')
            // ->icon(fn ($state) => ActivityLogEvent::tryFrom($state)?->getIcon())
            ->searchable()
            ->sortable()
            ->toggleable();
    }

    protected static function subjectTypeColumn(): Tables\Columns\TextColumn
    {
        return ColumnComponents::morphColumn(
            'subject_type',
            __('sn-support::activity.table.column.subject_info'),
            fn ($record) => $record->subject,
            fn ($record) => $record->subject_type,
            fn ($record) => $record->subject_id,
        );
    }

    protected static function causerColumn(): Tables\Columns\TextColumn
    {
        return ColumnComponents::morphColumn(
            'causer_type',
            __('sn-support::activity.table.column.causer_info'),
            fn ($record) => $record->causer,
            fn ($record) => $record->causer_type,
            fn ($record) => $record->causer_id,
        );
    }

    protected static function ipAddressColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('properties.ip_address')
            ->label(__('sn-support::activity.table.column.ip_address'))
            ->searchable()
            ->toggleable();
    }

    protected static function userAgentColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('properties.user_agent')
            ->label(__('sn-support::activity.table.column.browser'))
            ->limit(50)
            ->tooltip(function (Tables\Columns\TextColumn $column): ?string {
                $state = $column->getState();
                if (strlen($state) <= 50) {
                    return null;
                }

                return $state;
            })
            ->searchable()
            ->toggleable();
    }

    protected static function descriptionColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('description')
            ->label(__('sn-support::activity.table.column.description'))
            ->limit(50)
            ->tooltip(function (Tables\Columns\TextColumn $column): ?string {
                $state = $column->getState();
                if (strlen($state) <= 50) {
                    return null;
                }

                return $state;
            })
            ->searchable()
            ->toggleable();
    }

    protected static function createdAtColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('created_at')
            ->label(__('sn-support::activity.table.column.created_at'))
            ->sortable()
            ->toggleable();
    }

    // ---------------------------- Filters --------------------------------

    protected static function onlyPanelFilter(): Tables\Filters\Filter
    {
        return Tables\Filters\Filter::make('only_panel')
            ->label(__('sn-support::activity.table.filter.only_panel'))
            ->query(function (Builder $query): Builder {
                $panel = Filament::getCurrentPanel();
                $channel = 'panel-' . $panel->getId();

                return $query->where('properties->channel', $channel);
            });
    }

    protected static function eventFilter(): Tables\Filters\SelectFilter
    {
        return Tables\Filters\SelectFilter::make('event')
            ->label(__('sn-support::activity.table.filter.event'))
            ->options(ActivityLogEvent::class);
    }

    protected static function causerFilter(): Tables\Filters\Filter
    {
        return FilterComponents::morphFilter(
            type: 'causer',
            label: __('sn-support::activity.table.filter.causer'),
            options: function () {
                $causerTypes = ActivityLogResource::getEloquentQuery()
                    ->distinct()
                    ->whereNotNull('causer_type')
                    ->pluck('causer_type', 'causer_type');

                return FilamentModelHelper::getTypeOptions($causerTypes);
            },
            morphKeywordPlaceholder: __('sn-support::activity.table.filter.causer_keyword.placeholder')
        );
    }

    protected static function subjectTypeFilter(): Tables\Filters\Filter
    {
        return FilterComponents::morphFilter(
            type: 'subject',
            label: __('sn-support::activity.table.filter.subject'),
            options: function () {
                $subjectTypes = ActivityLogResource::getEloquentQuery()
                    ->distinct()
                    ->whereNotNull('subject_type')
                    ->pluck('subject_type', 'subject_type');

                return FilamentModelHelper::getTypeOptions($subjectTypes);
            },
            morphKeywordPlaceholder: __('sn-support::activity.table.filter.subject_keyword.placeholder')
        );
    }

    protected static function canExport(): bool
    {
        return ActivityLogResource::can('export');
    }

    protected static function canRevert(): bool
    {
        return static::canPanelPermission('revert', ActivityLogResource::class);
    }

    // ---------------------------- Actions --------------------------------

    protected static function exportHeaderAction()
    {
        return FilamentExportAction::make()
            ->exporter(ActivityLogExporter::class)
            ->icon(Heroicon::ArrowDownTray)
            ->color('gray')
            ->authorize(fn (): bool => static::canExport());
    }

    protected static function revertAction()
    {
        return Action::make('revert')
            ->label(__('sn-support::activity.action.revert.label'))
            ->icon(Heroicon::ArrowUturnLeft)
            ->color('warning')
            ->authorize(fn (): bool => static::canRevert())
            ->schema(function ($record) {
                $old = $record->attribute_changes['old'] ?? [];
                $attributes = $record->attribute_changes['attributes'] ?? [];

                $fields = [];
                foreach ($old as $key => $value) {
                    $currentValue = data_get($attributes, $key);
                    $fields[] = Forms\Components\Checkbox::make("revert_attributes.{$key}")
                        ->label($key)
                        ->helperText(__('sn-support::activity.action.revert.helper_text', [
                            'old' => $value,
                            'new' => $currentValue,
                        ]));
                }

                return $fields;
            })
            ->action(function ($record, array $data) {
                $subject = $record->subject;
                if (! $subject) {
                    Notification::make()->danger()->title(__('sn-support::activity.action.revert.subject_not_found'))->send();

                    return;
                }

                $revertData = [];
                $old = $record->attribute_changes['old'] ?? [];
                foreach ($data['revert_attributes'] ?? [] as $key => $shouldRevert) {
                    if ($shouldRevert && isset($old[$key])) {
                        $revertData[$key] = $old[$key];
                    }
                }

                if (empty($revertData)) {
                    Notification::make()->warning()->title(__('sn-support::activity.action.revert.nothing_selected'))->send();

                    return;
                }

                $subject->update($revertData);
                Notification::make()->success()->title(__('sn-support::activity.action.revert.success'))->send();
            })
            ->visible(
                fn ($record) => $record->event === 'updated' &&
                    $record->attribute_changes->has('old') &&
                    $record->subject !== null
            );
    }

    protected static function deleteAction()
    {
        return DeleteAction::make()
            ->requiresConfirmation()
            ->modalHeading(__('sn-support::activity.action.delete.heading'))
            ->modalDescription(__('sn-support::activity.action.delete.confirmation'))
            ->modalSubmitActionLabel(__('sn-support::activity.action.delete.button'));
        // ->visible(fn ($record) => Gate::allows('delete', $record))
    }

    protected static function deleteBulkAction()
    {
        return DeleteBulkAction::make()
            ->modalDescription(__('sn-support::activity.action.bulk.delete.confirmation'));
        // ->visible(config('filament-activity-log.table.bulk_actions.delete', true))
    }

    protected static function revertBulkAction()
    {
        return BulkAction::make('revert_selected')
            ->label(__('sn-support::activity.action.bulk.revert.label'))
            ->icon(Heroicon::ArrowUturnLeft)
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading(__('sn-support::activity.action.bulk.revert.label'))
            ->modalDescription(__('sn-support::activity.action.bulk.revert.confirmation'))
            ->authorize(fn (): bool => static::canRevert())
            ->action(function ($records) {
                $revertedCount = 0;

                foreach ($records as $record) {
                    if ($record->event !== 'updated' || ! $record->attribute_changes->has('old') || ! $record->subject) {
                        continue;
                    }

                    $record->subject->update($record->attribute_changes['old']);
                    $revertedCount++;
                }

                if ($revertedCount > 0) {
                    Notification::make()
                        ->success()
                        ->title(__('sn-support::activity.action.bulk.revert.success', ['count' => $revertedCount]))
                        ->send();
                }
            });
    }

    protected static function exportBulkAction()
    {
        return FilamentExportBulkAction::make()
            ->exporter(ActivityLogExporter::class)
            ->icon(Heroicon::ArrowDownTray)
            ->color('gray')
            ->authorize(fn (): bool => static::canExport());
    }
}
