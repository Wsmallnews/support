<?php

namespace Wsmallnews\Support\Features\Settlement;

/** Result of collecting one settlement leg. */
final readonly class SettlementResult
{
    public function __construct(
        public string $status,
        public ?string $transactionId = null,
        public ?string $reference = null,
        public array $snapshot = [],
        public ?string $failedReason = null,
    ) {}

    public function isSettled(): bool
    {
        return in_array($this->status, ['settled', 'paid', 'succeeded'], true);
    }
}
