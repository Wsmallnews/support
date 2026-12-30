<?php

return [
    'abilities' => [
        'view_any' => 'View list',
        'view' => 'View',
        'create' => 'Create',
        'update' => 'Update',
        'delete' => 'Delete',
        'delete_any' => 'Batch delete',
        'restore' => 'Restore',
        'restore_any' => 'Batch restore',
        'force_delete' => 'Force delete',
        'force_delete_any' => 'Batch force delete',
        'replicate' => 'Replicate',
        'reorder' => 'Reorder',
        'export' => 'Export',
        'revert' => 'Revert',
        'upload' => 'Upload',
        'adjust' => 'Adjust',
    ],

    'role' => [
        'model_label' => 'Role',
        'plural_model_label' => 'Roles',
        'navigation_label' => 'Roles',
        'navigation_group' => 'Permissions',
        'form' => [
            'section' => 'Role',
            'name' => 'Role name',
            'permissions' => 'Permissions',
        ],
        'table' => [
            'name' => 'Role name',
            'permissions_count' => 'Permissions',
            'search_placeholder' => 'Search role name',
            'created_at' => 'Created at',
            'updated_at' => 'Updated at',
        ],
    ],
];
