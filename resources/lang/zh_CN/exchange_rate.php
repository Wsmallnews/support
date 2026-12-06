<?php

// translations for Wsmallnews/Support
return [

    'resource' => [
        'model_label' => '汇率',
        'plural_model_label' => '汇率',
        'navigation_label' => '汇率',
        'navigation_group' => '系统',
    ],

    'table' => [
        'source_currency' => '源币种',
        'target_currency' => '目标币种',
        'rate' => '汇率',
        'is_manual' => '手工维护',
        'provider' => '来源',
        'effective_at' => '生效时间',
        'fetched_at' => '抓取时间',
        'created_at' => '创建时间',
        'updated_at' => '更新时间',
        'search_placeholder' => '搜索汇率...',
    ],

    'form' => [
        'source_currency' => '源币种',
        'source_currency_helper' => 'ISO 4217 三位字母，同一币种对只能有一条',
        'target_currency' => '目标币种',
        'target_currency_helper' => 'ISO 4217 三位字母',
        'rate' => '汇率',
        'rate_helper' => '1 源币种 = ? 目标币种，如 1 USD = 7.2 CNY 填 7.2',
        'is_manual' => '手工维护',
        'is_manual_helper' => '开启后自动同步不会覆盖这条汇率；关闭则交还给下一次同步',
    ],

    'actions' => [
        'sync' => '立即同步',
        'sync_done' => '汇率已同步',
        'sync_failed' => '汇率同步失败',
    ],

    'histories' => [
        'title' => '汇率历史',
        'rate' => '汇率',
        'provider' => '来源',
        'effective_at' => '生效时间',
        'fetched_at' => '抓取时间',
        'created_at' => '记录时间',
    ],

];
