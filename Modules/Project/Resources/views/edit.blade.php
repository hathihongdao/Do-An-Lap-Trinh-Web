@extends('layout')

@php
    $projectId = data_get($project ?? null, 'id', 0);

    $showUrl = match (true) {
        \Illuminate\Support\Facades\Route::has('modules.project.show') => route('modules.project.show', $projectId),
        \Illuminate\Support\Facades\Route::has('projects.show') => route('projects.show', $projectId),
        default => url('/modules/project/' . $projectId),
    };

    $updateUrl = match (true) {
        \Illuminate\Support\Facades\Route::has('modules.project.update') => route('modules.project.update', $projectId),
        \Illuminate\Support\Facades\Route::has('modules.project.items.update') => route('modules.project.items.update', $projectId),
        \Illuminate\Support\Facades\Route::has('projects.update') => route('projects.update', $projectId),
        default => url('/modules/project/items/' . $projectId),
    };

    $memberStoreUrl = match (true) {
        \Illuminate\Support\Facades\Route::has('modules.project.members.store') => route('modules.project.members.store', $projectId),
        \Illuminate\Support\Facades\Route::has('projects.members.store') => route('projects.members.store', $projectId),
        default => url('/modules/project/' . $projectId . '/members'),
    };

    $memberList = $members ?? data_get($project ?? null, 'members', []);
    $userOptions = $availableUsers ?? ($users ?? []);
    $roleLabels = [
        'manager'         => 'Quản lý dự án',
        'project_manager' => 'Quản lý dự án',
        'member'          => 'Thành viên',
        'reviewer'        => 'Người nghiệm thu',
        'acceptor'        => 'Người nghiệm thu',
    ];
@endphp

@section('title', 'Chỉnh sửa: ' . data_get($project ?? null, 'name', 'Dự án') . ' | ERP Core')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold">Chỉnh sửa dự án</h1>
            <p class="text-sm text-slate-500">
                {{ data_get($project ?? null, 'code') ? '[' . data_get($project, 'code') . '] ' : '' }}{{ data_get($project ?? null, 'name', 'Dự án') }}
            </p>
        </div>
        <a href="{{ $showUrl }}" class="rounded-lg border px-3 py-1.5 text-sm hover:bg-slate-50">
            ← Quay lại chi tiết
        </a>
    </div>

    @include('project::partials.flash')

    <div class="rounded-xl border bg-white p-6">
        <form method="POST" action="{{ $updateUrl }}">
            @csrf
            @method('PUT')
            @include('project::partials.project-form', [
                'project' => $project ?? null,
                'submitLabel' => 'Lưu thay đổi',
                'cancelUrl' => $showUrl,
            ])
        </form>
    </div>

    <div class="rounded-xl border bg-white p-6 space-y-4">
        <div>
            <h2 class="text-base font-semibold">Quản lý thành viên (3 vai trò)</h2>
            <p class="text-xs text-slate-500">Quản lý dự án (manager) · Thành viên (member) · Người nghiệm thu (reviewer)</p>
        </div>

        <form method="POST" action="{{ $memberStoreUrl }}" class="grid grid-cols-1 gap-3 md:grid-cols-3">
            @csrf
            <div>
                @if (!empty($userOptions) && count($userOptions) > 0)
                    <select name="user_id" required class="w-full rounded-lg border px-3 py-2 text-sm">
                        <option value="">-- Chọn người dùng --</option>
                        @foreach ($userOptions as $u)
                            <option value="{{ data_get($u, 'id') }}" @selected((string) old('user_id') === (string) data_get($u, 'id'))>
                                {{ data_get($u, 'name', 'User #' . data_get($u, 'id')) }} ({{ data_get($u, 'email', '') }})
                            </option>
                        @endforeach
                    </select>
                @else
                    <input type="number" name="user_id" min="1" required value="{{ old('user_id') }}"
                           placeholder="Nhập User ID..." class="w-full rounded-lg border px-3 py-2 text-sm" />
                @endif
            </div>

            <div>
                <select name="role" required class="w-full rounded-lg border px-3 py-2 text-sm">
                    <option value="member" @selected(old('role', 'member') === 'member')>Thành viên (member)</option>
                    <option value="manager" @selected(old('role') === 'manager')>Quản lý dự án (manager)</option>
                    <option value="reviewer" @selected(old('role') === 'reviewer')>Người nghiệm thu (reviewer)</option>
                </select>
            </div>

            <div>
                <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                    + Thêm thành viên
                </button>
            </div>
        </form>

        @if (empty($memberList) || count($memberList) === 0)
            @include('project::partials.empty-state', [
                'title' => 'Chưa có thành viên nào',
                'description' => 'Thêm thành viên và gán 1 trong 3 vai trò cho dự án này.',
            ])
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-3 py-2">Thành viên</th>
                            <th class="px-3 py-2">Vai trò</th>
                            <th class="px-3 py-2 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($memberList as $m)
                            @php
                                $mUserId = data_get($m, 'user_id', data_get($m, 'id'));
                                $mName = data_get($m, 'user.name', data_get($m, 'name', 'User #' . $mUserId));
                                $mEmail = data_get($m, 'user.email', data_get($m, 'email', ''));
                                $mRoleRaw = data_get($m, 'pivot.role', data_get($m, 'role', 'member'));
                                $mRoleLabel = $roleLabels[$mRoleRaw] ?? $mRoleRaw;

                                $memberDestroyUrl = match (true) {
                                    \Illuminate\Support\Facades\Route::has('modules.project.members.destroy') => route('modules.project.members.destroy', [$projectId, $mUserId]),
                                    \Illuminate\Support\Facades\Route::has('projects.members.destroy') => route('projects.members.destroy', [$projectId, $mUserId]),
                                    default => url('/modules/project/' . $projectId . '/members/' . $mUserId),
                                };
                            @endphp
                            <tr>
                                <td class="px-3 py-2">
                                    <div class="font-medium text-slate-800">{{ $mName }}</div>
                                    @if ($mEmail)
                                        <div class="text-xs text-slate-500">{{ $mEmail }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-2">
                                    <span class="rounded bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">
                                        {{ $mRoleLabel }}
                                    </span>
                                </td>
                                <td class="px-3 py-2 text-right">
                                    <form method="POST" action="{{ $memberDestroyUrl }}" class="inline"
                                          onsubmit="return confirm('Xóa thành viên này khỏi dự án?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-medium text-rose-600 hover:underline">
                                            Gỡ bỏ
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection