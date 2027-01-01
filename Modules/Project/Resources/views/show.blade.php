@extends('layout')

@php
    $authUser = auth()->user();
    $memberRole = 'guest';

    if ($authUser && isset($project)) {
        $member = (is_object($project) && method_exists($project, 'relationLoaded') && $project->relationLoaded('members'))
            ? $project->members->firstWhere('user_id', $authUser->id)
            : null;
        $memberRole = $member->role ?? ($authUser->role ?? 'member');
    }

    $memberRoleMeta = [
        'manager'  => ['label' => 'Quản lý dự án',   'class' => 'bg-blue-100 text-blue-700'],
        'member'   => ['label' => 'Thành viên',       'class' => 'bg-slate-100 text-slate-700'],
        'reviewer' => ['label' => 'Người nghiệm thu', 'class' => 'bg-amber-100 text-amber-800'],
        'guest'    => ['label' => 'Khách',            'class' => 'bg-gray-100 text-gray-600'],
    ];
    $currentMemberMeta = $memberRoleMeta[$memberRole] ?? $memberRoleMeta['guest'];
@endphp

@section('title', ($project->name ?? 'Chi tiết dự án') . ' | ERP Core')

@section('content')
<div class="space-y-6">
    <!-- Tiêu đề, badge vai trò và nút quay lại -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl font-bold">{{ $project->name ?? 'Chi tiết dự án' }}</h1>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $currentMemberMeta['class'] }}">
                    {{ $currentMemberMeta['label'] }}
                </span>
            </div>
            <p class="text-sm text-slate-500">Khung chi tiết dự án, cấu trúc WBS, tiến độ &amp; khu vực AI</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($memberRole === 'manager')
                <a href="{{ \Illuminate\Support\Facades\Route::has('projects.edit') ? route('projects.edit', $project->id ?? 0) : '#' }}"
                   class="rounded border border-blue-200 bg-blue-50 px-3 py-1.5 text-sm font-medium text-blue-700 hover:bg-blue-100">
                    Chỉnh sửa / Thành viên
                </a>
            @endif
            <a href="{{ url('/projects') }}" class="rounded border px-3 py-1.5 text-sm hover:bg-slate-50">
                ← Quay lại danh sách
            </a>
        </div>
    </div>

    <!-- Chia 2 cột trên màn hình lớn, 1 cột trên điện thoại -->
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <!-- Cột 1: Công việc & WBS -->
        <div class="rounded-xl border bg-white p-4 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-semibold">Công việc &amp; WBS</h2>
                @if (in_array($memberRole, ['manager', 'member'], true))
                    <span class="text-xs font-medium text-slate-500">Cập nhật tiến độ</span>
                @endif
            </div>
            @if (empty($tasks) || count($tasks) === 0)
                @include('project::partials.empty-state', [
                    'title' => 'Chưa có công việc nào',
                    'description' => 'Chưa có task hoặc milestone nào được gán cho dự án này.',
                ])
            @else
                <ul class="space-y-2 text-sm">
                    @foreach ($tasks as $task)
                        <li class="rounded border p-2">{{ $task->title ?? 'Task' }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        <!-- Cột 2: Mốc tiến độ & Rủi ro -->
        <div class="rounded-xl border bg-white p-4 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-semibold">Mốc tiến độ &amp; Rủi ro</h2>
                @if ($memberRole === 'reviewer')
                    <span class="rounded bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">
                        Quyền duyệt nghiệm thu
                    </span>
                @endif
            </div>
            @if (empty($risks) || count($risks) === 0)
                @include('project::partials.empty-state', [
                    'title' => 'Chưa có snapshot tiến độ',
                    'description' => 'Cần dữ liệu actual time/expense và mốc baseline để theo dõi rủi ro.',
                ])
            @else
                <ul class="space-y-2 text-sm">
                    @foreach ($risks as $risk)
                        <li class="rounded border p-2">{{ $risk->title ?? 'Rủi ro tiến độ' }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    <!-- Nhúng khung AI (hiển thị trạng thái not_implemented) -->
    @include('project::partials.ai-panel')
</div>
@endsection