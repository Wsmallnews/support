<?php

return [
    'breadcrumb_nav' => '面包屑导航',
    'expand_all' => '展开全部',
    'collapse' => '收起',
    'loading_more' => '正在加载更多',
    'no_more_data' => '暂没有更多数据',
    'reached_bottom' => '已经到底啦',
    'load_more' => '展开更多',
    'province' => '省',
    'city' => '市',
    'district' => '区/县',
    'date_filter' => [
        'from' => '开始时间',
        'until' => '结束时间',
        'created' => '创建',
        'updated' => '更新',
    ],
    'content_type' => [
        'textarea' => '纯文本',
        'richtext' => '富文本',
        'markdown' => 'Markdown',
        'images' => '纯图',
    ],
    'form_components' => [
        'content' => [
            'type_label' => '编辑器类型',
            'detail_label' => '内容详情',
            'placeholder' => '请输入内容...',
            'markdown_placeholder' => '请输入内容详情（支持Markdown）',
            'preview' => '预览',
        ],
        'status' => [
            'label' => '状态',
        ],
        'order_column' => [
            'label' => '排序',
            'helper' => '留空自动分配到末尾',
        ],
        'money' => [
            'label' => '金额',
        ],
        'table_repeater' => [
            'toggle_columns' => '列设置',
            'toggle_columns_tooltip' => '选择要显示的列',
            'hidden_columns' => '隐藏列',
            'hidden_columns_helper' => '勾选的列将不再显示，已填写的值会保留',
        ],
    ],
    'status_filter' => [
        'label' => '状态',
    ],
    'scheduled_task' => [
        'label' => '定时任务',
        'status' => [
            'pending' => '待处理',
            'executed' => '已处理',
            'cancelled' => '已取消',
            'failed' => '处理失败',
        ],
    ],
    'sms' => [
        'content_template' => '您的短信验证码为：{code}, {minutes}分钟有效，请勿告诉他人',
        'code_incorrect' => '验证码不正确',
        'send_failed' => '短信发送失败',
    ],
    'feed' => [
        'name_invalid' => 'Feed name 只允许小写字母、数字与连字符（收到 :name）',
        'items_missing' => 'Feed 必须包含 items 闭包（:module.:name）',
        'name_duplicated' => 'Feed name :name 已被模块 :module 注册（feed 名全局唯一）',
    ],
    'table' => [
        'column' => [
            'view_content' => '查看内容',
            'content_close' => '关闭',
            'model_deleted' => '已删除',
            'money' => '金额',
        ],
    ],
    'morph_filter' => [
        'type_indicator' => ':type：:value',
        'keyword_indicator' => ':type 关键词：:value',
    ],
    'action' => [
        'delete_failed' => '删除失败',
        'bulk_success' => '批量操作完成',
        'bulk_partial_failure' => ':total 条记录中已处理 :count 条',
        'bulk_total_failure' => '全部 :count 条记录处理失败',
        'toggle_status' => '设置为 :label',
        'toggle_status_description' => '确定要设置为 :label 吗？',
        'toggle_success' => '设置成功',
        'toggle_failure' => '设置失败',
        'switch_status' => '切换状态',
        'switch_success' => '切换成功',
        'switch_failure' => '切换失败',
    ],
    'team_status' => [
        'enabled' => '启用',
        'disabled' => '停用',
    ],
];
