<?php

namespace Wsmallnews\Support\Features\Settlement;

use Wsmallnews\Support\Contracts\HasSnIdentifiable;

/** Ask a driver to give an asset leg back. */
final readonly class SettlementRefundIntent
{
    public function __construct(
        public string $refundSn,
        public string $orderSn,
        public string $driver,
        public string $assetRef,
        public int $units,
        public string $currency,
        public string $site,
        public string $partition,
        public ?int $tenantId = null,
        public ?HasSnIdentifiable $buyer = null,
        public ?int $moneyAmount = null,
        public array $snapshot = [],
        public array $meta = [],
    ) {}
}
