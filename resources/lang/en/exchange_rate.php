<?php

// translations for Wsmallnews/Support
return [

    'resource' => [
        'model_label' => 'Exchange Rate',
        'plural_model_label' => 'Exchange Rates',
        'navigation_label' => 'Exchange Rates',
        'navigation_group' => 'System',
    ],

    'table' => [
        'source_currency' => 'Source Currency',
        'target_currency' => 'Target Currency',
        'rate' => 'Rate',
        'is_manual' => 'Manual',
        'provider' => 'Provider',
        'effective_at' => 'Effective At',
        'fetched_at' => 'Fetched At',
        'created_at' => 'Created At',
        'updated_at' => 'Updated At',
        'search_placeholder' => 'Search exchange rates...',
    ],

    'form' => [
        'source_currency' => 'Source Currency',
        'source_currency_helper' => 'Three-letter ISO 4217 code; a currency pair can only exist once',
        'target_currency' => 'Target Currency',
        'target_currency_helper' => 'Three-letter ISO 4217 code',
        'rate' => 'Rate',
        'rate_helper' => '1 source unit = ? target units, e.g. 1 USD = 7.2 CNY is entered as 7.2',
        'is_manual' => 'Manual',
        'is_manual_helper' => 'On: the automatic sync never overwrites this rate. Off: the next sync owns it again',
    ],

    'actions' => [
        'sync' => 'Sync now',
        'sync_done' => 'Exchange rates synced',
        'sync_failed' => 'Exchange rate sync failed',
    ],

    'histories' => [
        'title' => 'Rate History',
        'rate' => 'Rate',
        'provider' => 'Provider',
        'effective_at' => 'Effective At',
        'fetched_at' => 'Fetched At',
        'created_at' => 'Recorded At',
    ],

];
