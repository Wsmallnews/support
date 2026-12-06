<?php

namespace Wsmallnews\Support\Models;

/** Append-only record of every rate value a pair has held. */
class ExchangeRateHistory extends SupportModel
{
    /** Rates are never edited; there is no updated_at column. */
    public const UPDATED_AT = null;

    protected $table = 'sn_exchange_rate_histories';

    protected $casts = [
        'rate' => 'string',
        'effective_at' => 'datetime',
        'fetched_at' => 'datetime',
    ];
}
