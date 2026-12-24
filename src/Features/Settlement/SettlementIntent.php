<?php

namespace Wsmallnews\Support\Features\Settlement;

use Illuminate\Database\Eloquent\Model;
use Wsmallnews\Support\Contracts\HasSnIdentifiable;

/** One asset leg to collect before (or at) order confirmation. */
final readonly class SettlementIntent
{
    public function __construct(
        public string $orderSn,
        public string $driver,
        public string $assetRef,
        public int $units,
        public string $currency,
        public string $site,
        public string $partition,
        public ?int $tenantId = null,
        public ?HasSnIdentifiable $buyer = null,
        public ?Model $subject = null,
        public int $moneyAmount = 0,
        public array $rateSnapshot = [],
        public array $snapshot = [],
        public array $meta = [],
    ) {}
}
