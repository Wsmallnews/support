<?php

namespace Wsmallnews\Support\Commands;

use Filament\Facades\Filament;
use Illuminate\Console\Command;
use Wsmallnews\Support\Features\Permission\PermissionSynchronizer;

class SyncPermissionsCommand extends Command
{
    protected $signature = 'sn-permission:sync {--panel= : Only sync one panel id}';

    protected $description = 'Create permission nodes for every registered panel component';

    public function handle(PermissionSynchronizer $synchronizer): int
    {
        $panel = $this->option('panel');

        if (filled($panel) && Filament::getPanel($panel) === null) {
            $this->error("Panel [{$panel}] not found.");

            return self::FAILURE;
        }

        $summary = $synchronizer->sync($panel);

        $this->info("Created {$summary['created']} permission(s), kept {$summary['existing']} existing.");

        foreach ($summary['permissions'] as $guard => $permissions) {
            $this->line("[{$guard}] " . count($permissions) . ' node(s)');
        }

        return self::SUCCESS;
    }
}
