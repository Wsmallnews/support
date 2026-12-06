<?php

return [
    'breadcrumb_nav' => 'Breadcrumb Navigation',
    'expand_all' => 'Expand All',
    'collapse' => 'Collapse',
    'loading_more' => 'Loading more',
    'no_more_data' => 'No more data',
    'reached_bottom' => 'You have reached the bottom',
    'load_more' => 'Load More',
    'province' => 'Province',
    'city' => 'City',
    'district' => 'District',
    'date_filter' => [
        'from' => 'Start Time',
        'until' => 'End Time',
        'created' => 'Created',
        'updated' => 'Updated',
    ],
    'content_type' => [
        'textarea' => 'Plain Text',
        'richtext' => 'Rich Text',
        'markdown' => 'Markdown',
        'images' => 'Images',
    ],
    'form_components' => [
        'content' => [
            'type_label' => 'Editor Type',
            'detail_label' => 'Content Detail',
            'placeholder' => 'Please enter content...',
            'markdown_placeholder' => 'Please enter content detail (Markdown supported)',
            'preview' => 'Preview',
        ],
        'status' => [
            'label' => 'Status',
        ],
        'order_column' => [
            'label' => 'Order',
            'helper' => 'Leave blank to assign to the end automatically',
        ],
        'money' => [
            'label' => 'Amount',
        ],
        'table_repeater' => [
            'toggle_columns' => 'Columns',
            'toggle_columns_tooltip' => 'Choose the columns to show',
            'hidden_columns' => 'Hidden Columns',
            'hidden_columns_helper' => 'Ticked columns are hidden; values already entered are kept',
        ],
    ],
    'status_filter' => [
        'label' => 'Status',
    ],
    'scheduled_task' => [
        'label' => 'Scheduled Tasks',
        'status' => [
            'pending' => 'Pending',
            'executed' => 'Executed',
            'cancelled' => 'Cancelled',
            'failed' => 'Failed',
        ],
    ],
    'sms' => [
        'content_template' => 'Your verification code is: {code}, valid for {minutes} minutes. Do not share with others',
        'code_incorrect' => 'Verification code is incorrect',
        'send_failed' => 'Failed to send SMS',
    ],
    'feed' => [
        'name_invalid' => 'Feed name only allows lowercase letters, digits and hyphens (received :name)',
        'items_missing' => 'Feed must include an items closure (:module.:name)',
        'name_duplicated' => 'Feed name :name has already been registered by module :module (feed names are globally unique)',
    ],
    'table' => [
        'column' => [
            'view_content' => 'View Content',
            'content_close' => 'Close',
            'model_deleted' => 'Deleted',
            'money' => 'Amount',
        ],
    ],
    'morph_filter' => [
        'type_indicator' => ':type: :value',
        'keyword_indicator' => ':type keyword: :value',
    ],
    'action' => [
        'delete_failed' => 'Failed to delete',
        'bulk_success' => 'Bulk operation completed',
        'bulk_partial_failure' => ':count of :total records processed',
        'bulk_total_failure' => 'Failed to process all :count records',
        'toggle_status' => 'Set to :label',
        'toggle_status_description' => 'Are you sure you want to set to :label?',
        'toggle_success' => 'Setting successful',
        'toggle_failure' => 'Setting failed',
        'switch_status' => 'Switch Status',
        'switch_success' => 'Switch successful',
        'switch_failure' => 'Switch failed',
    ],
    'team_status' => [
        'enabled' => 'Enabled',
        'disabled' => 'Disabled',
    ],
];
