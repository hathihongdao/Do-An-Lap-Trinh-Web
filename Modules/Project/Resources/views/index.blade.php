@extends('layout')

@php
    $authUser = auth()->user();
    $projectRole = 'guest';
    if ($authUser) {
        $projectRole = match (true) {
            $authUser->can('create', \Modules\Project\Models\Project::class) => 'manager',
            $authUser->can('review', \Modules\Project\Models\Project::class) => 'reviewer',
            default => 'member',
        };
    }

    $roleMeta = [
        'manager'  => ['label' => 'Quản lý dự án',   'class' => 'bg-blue-100 text-blue-700'],
        'member'   => ['label' => 'Thành viên',       'class' => 'bg-slate-100 text-slate-700'],
        'reviewer' => ['label' => 'Người nghiệm thu', 'class' => 'bg-amber-100 text-amber-800'],
        'guest'    => ['label' => 'Khách',            'class' => 'bg-gray-100 text-gray-600'],
    ];
    $currentRoleMeta = $roleMeta[$projectRole] ?? $roleMeta['guest'];

    $statusLabels = [
        'draft'  => 'Nháp',
        'active' => 'Đang chạy',
        'review' => 'Chờ nghiệm thu',
        'closed' => 'Đã đóng',
    ];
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
            @if ($projectRole === 'manager' && $authUser?->can('create', \Modules\Project\Models\Project::class))
                <a href="{{ \Illuminate\Support\Facades\Route::has('projects.create') ? route('projects.create') : '#' }}"
                   class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                    Tạo dự án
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

    <form method="GET" class="grid grid-cols-1 gap-3 md:grid-cols-3">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Tìm dự án..." class="rounded border px-3 py-2" />
        <select name="status" class="rounded border px-3 py-2">
            <option value="">Tất cả trạng thái</option>
            <option value="draft" @selected(request('status') === 'draft')>Nháp</option>
            <option value="active" @selected(request('status') === 'active')>Đang chạy</option>
            <option value="review" @selected(request('status') === 'review')>Chờ nghiệm thu</option>
            <option value="closed" @selected(request('status') === 'closed')>Đã đóng</option>
        </select>
        <button type="submit" class="rounded border px-4 py-2">Lọc</button>
    </form>

    @if (empty($projects) || count($projects) === 0)
        @include('project::partials.empty-state', [
            'title' => 'Chưa có dự án nào',
            'description' => 'Hãy tạo dự án đầu tiên hoặc đổi bộ lọc để xem kết quả.',
        ])
    @else
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @foreach ($projects as $project)
                @php
                    $statusKey = $project->status ?? 'draft';
                    $statusText = $statusLabels[$statusKey] ?? $statusKey;
                @endphp
                <div class="rounded-xl border p-4 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <div class="font-semibold">{{ $project->name ?? 'Tên dự án' }}</div>
                        <span class="rounded bg-slate-100 px-2 py-0.5 text-xs text-slate-700">
                            {{ $statusText }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between pt-1 text-sm">
                        <a href="{{ url('/projects/' . ($project->id ?? '')) }}"
                           class="text-blue-600 hover:underline">
                            Xem chi tiết
                        </a>
                        @if ($projectRole === 'reviewer' && $statusKey === 'review')
                            <span class="text-xs font-medium text-amber-700">Cần nghiệm thu</span>
                        @elseif ($projectRole === 'manager')
                            <span class="text-xs text-slate-500">Quản lý</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @include('project::partials.ai-panel')
</div>
@endsection