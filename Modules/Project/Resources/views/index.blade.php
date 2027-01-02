@extends('layout')

@php
    $authUser = auth()->user();
    $projectRole = $currentRole ?? 'guest';
    if ($projectRole === 'guest' && $authUser) {
        $projectRole = match (true) {
            $authUser->can('project.manager') || $authUser->can('create', \Modules\Project\Models\Project::class) => 'manager',
            $authUser->can('review', \Modules\Project\Models\Project::class) => 'reviewer',
            default => 'member',
        };
    }

    $projectRole = match ($projectRole) {
        'project_manager' => 'manager',
        'acceptor'        => 'reviewer',
        default           => $projectRole,
    };

    $roleMeta = [
        'manager'  => ['label' => 'Quản lý dự án',   'class' => 'bg-blue-100 text-blue-700'],
        'member'   => ['label' => 'Thành viên',       'class' => 'bg-slate-100 text-slate-700'],
        'reviewer' => ['label' => 'Người nghiệm thu', 'class' => 'bg-amber-100 text-amber-800'],
        'guest'    => ['label' => 'Khách',            'class' => 'bg-gray-100 text-gray-600'],
    ];
    $currentRoleMeta = $roleMeta[$projectRole] ?? $roleMeta['guest'];

    $statusLabels = [
        'draft'     => 'Nháp',
        'active'    => 'Đang chạy',
        'on_hold'   => 'Tạm dừng',
        'review'    => 'Chờ nghiệm thu',
        'completed' => 'Hoàn thành',
        'closed'    => 'Đã đóng',
        'archived'  => 'Lưu trữ',
    ];

    $indexUrl = match (true) {
        \Illuminate\Support\Facades\Route::has('modules.project.board') => route('modules.project.board'),
        \Illuminate\Support\Facades\Route::has('projects.index') => route('projects.index'),
        default => url()->current(),
    };

    $createUrl = match (true) {
        \Illuminate\Support\Facades\Route::has('modules.project.create') => route('modules.project.create'),
        \Illuminate\Support\Facades\Route::has('projects.create') => route('projects.create'),
        default => url('/modules/project/create'),
    };

    $searchVal = request('search', request('q', ''));
    $statusVal = request('status', '');
    $canCreate = $projectRole === 'manager'
        || ($authUser && ($authUser->can('project.manager') || $authUser->can('project.member') || $authUser->can('create', \Modules\Project\Models\Project::class)));
@endphp

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl font-bold">Dự án</h1>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $currentRoleMeta['class'] }}">
                    {{ $currentRoleMeta['label'] }}
                </span>
            </div>
            <p class="text-sm text-slate-500">Lập dự án, chia việc, theo dõi tiến độ &amp; nghiệm thu</p>
        </div>

        <div class="flex items-center gap-2">
            @if ($canCreate)
                <a href="{{ $createUrl }}"
                   class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                    + Tạo dự án
                </a>
            @elseif ($projectRole === 'reviewer')
                <span class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-800">
                    Chế độ nghiệm thu (chỉ xem &amp; duyệt)
                </span>
            @elseif ($projectRole === 'member')
                <span class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-600">
                    Chế độ thành viên
                </span>
            @endif
        </div>
    </div>

    @include('project::partials.flash')

    <form method="GET" action="{{ $indexUrl }}" class="grid grid-cols-1 gap-3 md:grid-cols-4">
        <input type="text"
               name="search"
               value="{{ $searchVal }}"
               placeholder="Tìm theo tên hoặc mã dự án..."
               class="rounded-lg border px-3 py-2 text-sm md:col-span-2" />
        <select name="status" class="rounded-lg border px-3 py-2 text-sm">
            <option value="">Tất cả trạng thái</option>
            @foreach ($statusLabels as $key => $label)
                <option value="{{ $key }}" @selected($statusVal === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <div class="flex gap-2">
            <button type="submit" class="flex-1 rounded-lg border bg-white px-4 py-2 text-sm font-medium hover:bg-slate-50">
                Lọc
            </button>
            @if ($searchVal !== '' || $statusVal !== '')
                <a href="{{ $indexUrl }}" class="rounded-lg border px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">
                    Xóa lọc
                </a>
            @endif
        </div>
    </form>

    @if (empty($projects) || count($projects) === 0)
        @include('project::partials.empty-state', [
            'title' => 'Chưa có dự án nào',
            'description' => 'Hãy tạo dự án đầu tiên hoặc đổi bộ lọc để xem kết quả.',
            'actionLabel' => $canCreate ? 'Tạo dự án ngay' : null,
            'actionUrl' => $canCreate ? $createUrl : null,
        ])
    @else
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @foreach ($projects as $project)
                @php
                    $pid = data_get($project, 'id');
                    $statusKey = data_get($project, 'status', 'draft');
                    $statusText = $statusLabels[$statusKey] ?? $statusKey;
                    $progressPct = data_get($project, 'progress_percent', data_get($project, 'progress'));

                    $showUrl = match (true) {
                        \Illuminate\Support\Facades\Route::has('modules.project.show') => route('modules.project.show', $pid),
                        \Illuminate\Support\Facades\Route::has('projects.show') => route('projects.show', $pid),
                        default => url('/modules/project/' . $pid),
                    };

                    $editUrl = match (true) {
                        \Illuminate\Support\Facades\Route::has('modules.project.edit') => route('modules.project.edit', $pid),
                        \Illuminate\Support\Facades\Route::has('projects.edit') => route('projects.edit', $pid),
                        default => url('/modules/project/' . $pid . '/edit'),
                    };
                @endphp
                <div class="rounded-xl border bg-white p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            @if (data_get($project, 'code'))
                                <div class="text-xs font-mono text-slate-400">{{ data_get($project, 'code') }}</div>
                            @endif
                            <div class="font-semibold text-slate-900">{{ data_get($project, 'name', 'Tên dự án') }}</div>
                        </div>
                        <span class="shrink-0 rounded bg-slate-100 px-2 py-0.5 text-xs text-slate-700">
                            {{ $statusText }}
                        </span>
                    </div>

                    @if (data_get($project, 'description'))
                        <p class="text-xs text-slate-600 line-clamp-2">{{ \Illuminate\Support\Str::limit(data_get($project, 'description'), 120) }}</p>
                    @endif

                    @if (data_get($project, 'start_date') || data_get($project, 'end_date'))
                        <div class="text-xs text-slate-500">
                            Thời gian: {{ data_get($project, 'start_date') ? substr((string) data_get($project, 'start_date'), 0, 10) : '—' }}
                            → {{ data_get($project, 'end_date') ? substr((string) data_get($project, 'end_date'), 0, 10) : '—' }}
                        </div>
                    @endif

                    @if (!is_null($progressPct))
                        <div class="space-y-1">
                            <div class="flex justify-between text-xs text-slate-500">
                                <span>Tiến độ</span>
                                <span class="font-medium text-slate-700">{{ round((float) $progressPct) }}%</span>
                            </div>
                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                                <div class="h-1.5 rounded-full bg-blue-600" style="width: {{ min(100, max(0, (float) $progressPct)) }}%"></div>
                            </div>
                        </div>
                    @endif

                    <div class="flex items-center justify-between border-t pt-2 text-sm">
                        <a href="{{ $showUrl }}" class="font-medium text-blue-600 hover:underline">
                            Xem chi tiết →
                        </a>
                        <div class="flex items-center gap-3">
                            @if ($projectRole === 'reviewer' && $statusKey === 'review')
                                <span class="text-xs font-medium text-amber-700">Cần nghiệm thu</span>
                            @elseif ($projectRole === 'manager')
                                <a href="{{ $editUrl }}" class="text-xs font-medium text-slate-600 hover:text-blue-600">
                                    Chỉnh sửa
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if (is_object($projects) && method_exists($projects, 'links'))
            <div>{{ $projects->withQueryString()->links() }}</div>
        @endif
    @endif

    @include('project::partials.ai-panel')
</div>
@endsection