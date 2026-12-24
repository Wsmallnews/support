<?php

namespace Wsmallnews\Support\Contracts;

use Wsmallnews\Support\Features\Settlement\SettlementIntent;
use Wsmallnews\Support\Features\Settlement\SettlementRefundIntent;
use Wsmallnews\Support\Features\Settlement\SettlementRefundResult;
use Wsmallnews\Support\Features\Settlement\SettlementResult;

/**
 * A non-money settlement leg (points mall, energy, stored-value card, ...).
 * Drivers live in the package owning the asset so order keeps no dependency on wallet/card packages.
 */
interface SettlementDriver
{
    public function code(): string;

    /**
     * Declared capabilities: ['assets' => ['points', ...], 'currencies' => ['CNY', ...], 'partial_refund' => bool].
     *
     * @return array<string, mixed>
     */
    public function capabilities(): array;

    public function settle(SettlementIntent $intent): SettlementResult;

    public function refund(SettlementRefundIntent $intent): SettlementRefundResult;
}
