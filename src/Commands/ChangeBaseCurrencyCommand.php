<?php

namespace Wsmallnews\Support\Commands;

use Illuminate\Console\Command;
use Wsmallnews\Support\Features\Money\BaseCurrencyConverter;
use Wsmallnews\Support\Features\Money\CurrencyResolver;
use Wsmallnews\Support\Features\Site\SiteRegistry;

/**
 * After a site's default currency was changed in the plugin registration: convert the base
 * prices that were stored in the old one to the new one.
 *
 * Nothing detects the change automatically — pass --from with the currency the amounts were
 * stored in. The target is the site's current default currency. The command is not idempotent:
 * run it once per change, before the site serves requests again.
 */
class ChangeBaseCurrencyCommand extends Command
{
    protected $signature = 'sn-support:change-base-currency {--site=} {--all} {--from=}';

    protected $description = '按汇率把站点登记的基准价格列从 --from 指定的旧默认币种换算为当前默认币种（--site=站点ID 或 --all 二选一）';

    public function handle(SiteRegistry $sites, BaseCurrencyConverter $converter): int
    {
        $siteId = $this->option('site');
        $siteId = filled($siteId) ? (string) $siteId : null;
        $all = (bool) $this->option('all');

        if (($siteId !== null) === $all) {
            $this->error('Pass exactly one of --site={site id} or --all.');

            return self::INVALID;
        }

        $from = strtoupper(trim((string) $this->option('from')));

        if ($from === '') {
            $this->error('Pass --from={currency} with the default currency the base prices were stored in.');

            return self::INVALID;
        }

        if (! CurrencyResolver::isSystemCurrency($from)) {
            $this->error("[{$from}] is not an enabled currency.");

            return self::INVALID;
        }

        $targets = $all ? $sites->all() : [$sites->get((string) $siteId)];

        if (in_array(null, $targets, true)) {
            $this->error("Site [{$siteId}] is not registered.");

            return self::INVALID;
        }

        foreach ($targets as $site) {
            if ($site->isReadOnly()) {
                $this->line("Skipped [{$site->id()}]: an aggregate site owns no prices.");

                continue;
            }

            $to = CurrencyResolver::forSite($site)['default'];

            if ($from === $to) {
                $this->line("Skipped [{$site->id()}]: base prices are already in [{$to}].");

                continue;
            }

            $count = $converter->convert($site, $from, $to);

            $this->info("Converted {$count} row(s) of [{$site->id()}] from [{$from}] to [{$to}].");
        }

        $this->newLine();
        $this->comment('Run once per currency change: the command does not detect that a conversion already happened.');
        $this->comment('Amounts written in code or in site options (freight fees, thresholds, ...) are not registered and were left as typed: review them by hand.');

        return self::SUCCESS;
    }
}
