<?php

return [
    'label' => 'Dự án',
    'icon' => '📋',
    'color' => '#6366f1',
    'enabled' => true,
    'sort_order' => 110,
    'group' => 'Vận hành',
    'route' => '/modules/project',

    // Bổ sung cấu hình cho phân hệ Project (Tuần 2)
    'route_prefix' => 'modules/project',
    'middleware' => ['web', 'auth'],

    'ai' => [
        'enabled' => env('PRJ_AI_ENABLED', true),
        'features' => [
            'risk_assessment' => env('PRJ_AI_01_ENABLED', true), // PRJ-AI-01
            'task_suggestion' => env('PRJ_AI_02_ENABLED', true), // PRJ-AI-02
        ],
        'timeout' => (int) env('PRJ_AI_TIMEOUT', 10),
    ],

    'roles' => [
        'viewer' => 'project.viewer',   // chỉ đọc
        'member' => 'project.member',   // tạo/cập nhật
        'manager' => 'project.manager', // duyệt/quản trị
    ],
];