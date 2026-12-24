<?php

namespace Wsmallnews\Support\Features\Settlement;

/** Result of returning one settlement leg. */
final readonly class SettlementRefundResult
{
    public function __construct(
        public string $status,
        public ?string $transactionId = null,
        public ?string $reference = null,
        public array $snapshot = [],
        public ?string $failedReason = null,
    ) {}

    public function isSucceeded(): bool
    {
        return in_array($this->status, ['refunded', 'succeeded', 'paid'], true);
    }
}
