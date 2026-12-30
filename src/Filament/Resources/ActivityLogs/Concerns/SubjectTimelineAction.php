<?php

namespace Wsmallnews\Support\Filament\Resources\ActivityLogs\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Support\Config as ActivitylogConfig;
use Wsmallnews\Support\Features\Site\SiteContext;

class SubjectTimelineAction extends CauserTimelineAction
{
    /** Query the activity records. */
    protected function getActivities(?Model $record): Collection
    {
        if (! $record) {
            return collect();
        }

        // Get activitiesAsSubject where the record is the subject
        if ($record instanceof Activity) {
            $subject = $record->subject;
            $query = $subject?->activitiesAsSubject();
        } elseif (method_exists($record, 'activitiesAsSubject')) {
            $query = $record->activitiesAsSubject();
        } else {
            $query = $record->morphMany(ActivitylogConfig::activityModel(), 'subject');
        }

        if (blank($query)) {
            return collect();
        }

        if ($this->modifyQueryUsing) {
            $query = $this->evaluate($this->modifyQueryUsing, [
                'query' => $query,
            ]) ?? $query;
        }

        $query = app(SiteContext::class)->applySiteScope($query instanceof Relation ? $query->getQuery() : $query);

        $activities = $query->with([
            'causer',
            'subject',
        ])->latest()->limit(50)->get();

        return $activities;
    }

    /** Create a new timeline action instance. */
    public static function make(?string $name = null): static
    {
        return parent::make($name ?? 'subjectTimeline');
    }
}
