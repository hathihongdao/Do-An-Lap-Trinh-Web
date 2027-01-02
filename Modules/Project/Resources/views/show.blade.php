@extends('layout')

@php
    $authUser = auth()->user();
    $projectId = data_get($project ?? null, 'id', 0);
    $memberList = $members ?? data_get($project ?? null, 'members', []);
    $taskList = $tasks ?? data_get($project ?? null, 'tasks', []);
    $milestoneList = $milestones ?? data_get($project ?? null, 'milestones', []);
    $riskList = $risks ?? data_get($project ?? null, 'aiPredictions', []);

    $memberRole = $currentRole ?? 'guest';
    if ($memberRole === 'guest' && $authUser && isset($project)) {
        $member = collect($memberList)->first(function ($m) use ($authUser) {
            return (int) data_get($m, 'user_id', data_get($m, 'id')) === (int) $authUser->id;
        });
        $memberRole = data_get($member, 'pivot.role', data_get($member, 'role'))
            ?? ($authUser->can('project.manager') ? 'manager' : ($authUser->role ?? 'member'));
    }

    $memberRole = match ($memberRole) {
        'project_manager' => 'manager',
        'acceptor'        => 'reviewer',
        default           => $memberRole,
    };

    $memberRoleMeta = [
        'manager'  => ['label' => 'Quản lý dự án',   'class' => 'bg-blue-100 text-blue-700'],
        'member'   => ['label' => 'Thành viên',       'class' => 'bg-slate-100 text-slate-700'],
        'reviewer' => ['label' => 'Người nghiệm thu', 'class' => 'bg-amber-100 text-amber-800'],
        'guest'    => ['label' => 'Khách',            'class' => 'bg-gray-100 text-gray-600'],
    ];
    $currentMemberMeta = $memberRoleMeta[$memberRole] ?? $memberRoleMeta['guest'];

    $taskStatusOptions = [
        'todo'        => 'Chưa làm',
        'in_progress' => 'Đang làm',
        'in_review'   => 'Chờ duyệt',
        'blocked'     => 'Bị chặn',
        'done'        => 'Hoàn thành',
    ];

    $taskCollection = collect($taskList);
    $totalTasks = $taskCollection->count();
    $doneTasks = $taskCollection->filter(fn ($t) => in_array(data_get($t, 'status'), ['done', 'completed'], true))->count();
    $progressPercent = isset($progress)
        ? round((float) $progress, 1)
        : ($totalTasks > 0 ? round(($doneTasks / $totalTasks) * 100, 1) : 0);

    $backUrl = match (true) {
        \Illuminate\Support\Facades\Route::has('modules.project.board') => route('modules.project.board'),
        \Illuminate\Support\Facades\Route::has('projects.index') => route('projects.index'),
        default => url('/modules/project/board'),
    };

    $editUrl = match (true) {
        \Illuminate\Support\Facades\Route::has('modules.project.edit') => route('modules.project.edit', $projectId),
        \Illuminate\Support\Facades\Route::has('projects.edit') => route('projects.edit', $projectId),
        default => url('/modules/project/' . $projectId . '/edit'),
    };

    $approveUrl = match (true) {
        \Illuminate\Support\Facades\Route::has('modules.project.items.approve') => route('modules.project.items.approve', $projectId),
        default => url('/modules/project/items/' . $projectId . '/approve'),
    };

    $taskStoreUrl = match (true) {
        \Illuminate\Support\Facades\Route::has('modules.project.tasks.store') => route('modules.project.tasks.store', $projectId),
        \Illuminate\Support\Facades\Route::has('projects.tasks.store') => route('projects.tasks.store', $projectId),
        default => url('/modules/project/' . $projectId . '/tasks'),
    };
@endphp

@section('title', data_get($project ?? null, 'name', 'Chi tiết dự án') . ' | ERP Core')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl font-bold">{{ data_get($project ?? null, 'name', 'Chi tiết dự án') }}</h1>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $currentMemberMeta['class'] }}">
                    {{ $currentMemberMeta['label'] }}
                </span>
            </div>
            <p class="text-sm text-slate-500">
                Mã: <span class="font-mono">{{ data_get($project ?? null, 'code', '—') }}</span>
                · Thời gian: {{ data_get($project ?? null, 'start_date') ? substr((string) data_get($project, 'start_date'), 0, 10) : '—' }}
                → {{ data_get($project ?? null, 'end_date') ? substr((string) data_get($project, 'end_date'), 0, 10) : '—' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($memberRole === 'manager')
                <a href="{{ $editUrl }}"
                   class="rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-sm font-medium text-blue-700 hover:bg-blue-100">
                    Chỉnh sửa / Thành viên
                </a>
            @endif
            @if (in_array($memberRole, ['manager', 'reviewer'], true))
                <form method="POST" action="{{ $approveUrl }}" class="inline">
                    @csrf
                    <button type="submit"
                            class="rounded-lg bg-amber-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-amber-700">
                        Duyệt / Nghiệm thu
                    </button>
                </form>
            @endif
            <a href="{{ $backUrl }}" class="rounded-lg border px-3 py-1.5 text-sm hover:bg-slate-50">
                ← Quay lại danh sách
            </a>
        </div>
    </div>

    @include('project::partials.flash')

    <div class="rounded-xl border bg-white p-4 space-y-3">
        @if (data_get($project ?? null, 'description'))
            <p class="text-sm text-slate-700">{{ data_get($project, 'description') }}</p>
        @endif

        <div class="space-y-1.5">
            <div class="flex items-center justify-between text-sm">
                <span class="font-medium text-slate-700">Tiến độ ({{ $doneTasks }}/{{ $totalTasks }} công việc hoàn thành)</span>
                <span class="font-semibold text-blue-700">{{ $progressPercent }}%</span>
            </div>
            <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                <div class="h-2 rounded-full bg-blue-600" style="width: {{ min(100, max(0, $progressPercent)) }}%"></div>
            </div>
        </div>

        @if (!empty($memberList) && count($memberList) > 0)
            <div class="flex flex-wrap items-center gap-2 border-t pt-3">
                <span class="text-xs font-medium text-slate-500">Thành viên ({{ count($memberList) }}):</span>
                @foreach ($memberList as $m)
                    @php
                        $mUid = data_get($m, 'user_id', data_get($m, 'id'));
                        $mName = data_get($m, 'user.name', data_get($m, 'name', 'User #' . $mUid));
                        $mRaw = data_get($m, 'pivot.role', data_get($m, 'role', 'member'));
                        $mNorm = match ($mRaw) { 'project_manager' => 'manager', 'acceptor' => 'reviewer', default => $mRaw };
                        $mMeta = $memberRoleMeta[$mNorm] ?? $memberRoleMeta['member'];
                    @endphp
                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs">
                        <span>{{ $mName }}</span>
                        <span class="rounded-full px-1.5 py-0.5 text-[11px] font-medium {{ $mMeta['class'] }}">{{ $mMeta['label'] }}</span>
                    </span>
                @endforeach
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div class="rounded-xl border bg-white p-4 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-semibold">Công việc &amp; WBS ({{ $totalTasks }})</h2>
                @if (in_array($memberRole, ['manager', 'member'], true))
                    <span class="text-xs font-medium text-slate-500">Cập nhật tiến độ</span>
                @endif
            </div>

            @if (in_array($memberRole, ['manager', 'member'], true))
                <details class="rounded-lg border bg-slate-50 p-3">
                    <summary class="cursor-pointer text-xs font-semibold text-blue-700">+ Thêm nhanh công việc</summary>
                    <form method="POST" action="{{ $taskStoreUrl }}" class="mt-2.5 grid grid-cols-1 gap-2 sm:grid-cols-2">
                        @csrf
                        <input type="hidden" name="project_id" value="{{ $projectId }}" />
                        <input type="text" name="title" required placeholder="Tên công việc *" class="rounded border bg-white px-2.5 py-1.5 text-xs sm:col-span-2" />
                        <input type="date" name="due_date" class="rounded border bg-white px-2.5 py-1.5 text-xs" />
                        <input type="number" name="estimated_hours" step="0.5" min="0" placeholder="Giờ ước lượng" class="rounded border bg-white px-2.5 py-1.5 text-xs" />
                        <div class="sm:col-span-2">
                            <button type="submit" class="rounded bg-blue-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-blue-700">
                                Lưu công việc
                            </button>
                        </div>
                    </form>
                </details>
            @endif

            @if ($totalTasks === 0)
                @include('project::partials.empty-state', [
                    'title' => 'Chưa có công việc nào',
                    'description' => 'Chưa có task hoặc milestone nào được gán cho dự án này.',
                ])
            @else
                <ul class="space-y-2 text-sm">
                    @foreach ($taskList as $task)
                        @php
                            $tid = data_get($task, 'id');
                            $tStatus = data_get($task, 'status', 'todo');
                            $tAssignee = data_get($task, 'assignee.name', data_get($task, 'assignee_name'));
                            $tDeadline = data_get($task, 'due_date', data_get($task, 'deadline'));
                            $taskUpdateUrl = match (true) {
                                \Illuminate\Support\Facades\Route::has('modules.project.tasks.status') => route('modules.project.tasks.status', [$projectId, $tid]),
                                \Illuminate\Support\Facades\Route::has('modules.project.tasks.update') => route('modules.project.tasks.update', [$projectId, $tid]),
                                \Illuminate\Support\Facades\Route::has('projects.tasks.update') => route('projects.tasks.update', [$projectId, $tid]),
                                default => url('/modules/project/' . $projectId . '/tasks/' . $tid),
                            };
                        @endphp
                        <li class="rounded-lg border p-2.5 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="font-medium text-slate-900">
                                    {{ data_get($task, 'code') ? '[' . data_get($task, 'code') . '] ' : '' }}{{ data_get($task, 'title', 'Task') }}
                                </div>
                                <div class="text-xs text-slate-500">
                                    {{ $tAssignee ?: 'Chưa phân công' }}
                                    @if ($tDeadline) · Hạn: {{ substr((string) $tDeadline, 0, 10) }} @endif
                                </div>
                            </div>

                            @if (in_array($memberRole, ['manager', 'member'], true))
                                <form method="POST" action="{{ $taskUpdateUrl }}" class="flex items-center gap-1.5">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" class="rounded border px-2 py-1 text-xs">
                                        @foreach ($taskStatusOptions as $stKey => $stLabel)
                                            <option value="{{ $stKey }}" @selected($tStatus === $stKey)>{{ $stLabel }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="rounded border bg-slate-50 px-2 py-1 text-xs font-medium hover:bg-slate-100">
                                        Lưu
                                    </button>
                                </form>
                            @else
                                <span class="rounded bg-slate-100 px-2 py-0.5 text-xs text-slate-700">
                                    {{ $taskStatusOptions[$tStatus] ?? $tStatus }}
                                </span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="rounded-xl border bg-white p-4 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-semibold">Mốc tiến độ &amp; Rủi ro</h2>
                @if ($memberRole === 'reviewer')
                    <span class="rounded bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">
                        Quyền duyệt nghiệm thu
                    </span>
                @endif
            </div>

            @if (!empty($milestoneList) && count($milestoneList) > 0)
                <ul class="space-y-2 text-sm">
                    @foreach ($milestoneList as $ms)
                        <li class="rounded-lg border p-2.5 flex items-center justify-between gap-2">
                            <div>
                                <div class="font-medium">{{ data_get($ms, 'code') ? '[' . data_get($ms, 'code') . '] ' : '' }}{{ data_get($ms, 'title', 'Milestone') }}</div>
                                @if (data_get($ms, 'due_date'))
                                    <div class="text-xs text-slate-500">Hạn mốc: {{ substr((string) data_get($ms, 'due_date'), 0, 10) }}</div>
                                @endif
                            </div>
                            <span class="rounded bg-slate-100 px-2 py-0.5 text-xs text-slate-700">{{ data_get($ms, 'status', 'planned') }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if (empty($riskList) || count($riskList) === 0)
                @if (empty($milestoneList) || count($milestoneList) === 0)
                    @include('project::partials.empty-state', [
                        'title' => 'Chưa có snapshot tiến độ',
                        'description' => 'Cần dữ liệu actual time/expense và mốc baseline để theo dõi rủi ro.',
                    ])
                @else
                    <p class="border-t pt-2 text-xs text-slate-500">Chưa có cảnh báo rủi ro tiến độ nào.</p>
                @endif
            @else
                <ul class="space-y-2 text-sm">
                    @foreach ($riskList as $risk)
                        <li class="rounded-lg border p-2">{{ data_get($risk, 'title', data_get($risk, 'task_code', 'Rủi ro tiến độ')) }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    @include('project::partials.ai-panel')
</div>
@endsection