<?php

namespace Wsmallnews\Support\Commands;

use Illuminate\Console\Command;
use Throwable;
use Wsmallnews\Support\Features\Exchange\ExchangeRateProviderManager;
use Wsmallnews\Support\Features\Exchange\ExchangeRateSynchronizer;

class SyncExchangeRatesCommand extends Command
{
    protected $signature = 'sn-support:exchange-rate:sync {--provider=} {--force}';

    protected $description = '从配置的汇率来源抓取并更新系统货币之间的汇率';

    public function handle(ExchangeRateSynchronizer $synchronizer, ExchangeRateProviderManager $providers): int
    {
        $name = $this->option('provider') ?: $providers->defaultName();

        try {
            $result = $synchronizer->sync($name, (bool) $this->option('force'));
        } catch (Throwable $e) {
            $this->error("Exchange rate sync via [{$name}] failed: {$e->getMessage()}");

            exception_log($e, 'ExchangeRateSync');

            return self::FAILURE;
        }

        $this->info("Exchange rates synced via [{$result->provider}]: {$result->summary()}");

        $this->table(
            ['Pair', 'Rate', 'Status'],
            array_map(fn (array $line) => [$line['pair'], $line['rate'], $line['status']], $result->lines),
        );

        return self::SUCCESS;
    }
}
