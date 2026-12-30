<?php

namespace Wsmallnews\Support\Observers\ActivityLog;

use Filament\Facades\Filament;
use Spatie\Activitylog\Models\Activity;
use Wsmallnews\Support\Features\Site\SiteContext;

class ActivityObserver
{
    public function creating(Activity $activity): void
    {
        $activity->team_id = current_tenant()?->id;

        $siteContext = app(SiteContext::class);

        if (blank($activity->site) && $siteContext->has()) {
            $activity->site = $siteContext->siteKey();
        }

        $channel = 'frontend';
        if ($panel = Filament::getCurrentPanel()) {
            // Inside a panel
            $channel = 'panel-' . $panel->getId();
        }

        $activity->properties = $activity->properties->merge(array_filter([
            'channel' => $channel,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]));
    }
}
