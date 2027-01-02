@extends('layout')

@php
    $backUrl = match (true) {
        \Illuminate\Support\Facades\Route::has('modules.project.board') => route('modules.project.board'),
        \Illuminate\Support\Facades\Route::has('projects.index') => route('projects.index'),
        default => url('/modules/project/board'),
    };

    $storeUrl = match (true) {
        \Illuminate\Support\Facades\Route::has('modules.project.store') => route('modules.project.store'),
        \Illuminate\Support\Facades\Route::has('modules.project.items.store') => route('modules.project.items.store'),
        \Illuminate\Support\Facades\Route::has('projects.store') => route('projects.store'),
        default => url('/modules/project/items'),
    };
@endphp

@section('title', 'Tạo dự án mới | ERP Core')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold">Tạo dự án mới</h1>
            <p class="text-sm text-slate-500">Khởi tạo dự án và thiết lập thông tin cơ bản</p>
        </div>
        <a href="{{ $backUrl }}" class="rounded-lg border px-3 py-1.5 text-sm hover:bg-slate-50">
            ← Quay lại danh sách
        </a>
    </div>

    @include('project::partials.flash')

    <div class="rounded-xl border bg-white p-6">
        <form method="POST" action="{{ $storeUrl }}">
            @csrf
            @include('project::partials.project-form', [
                'project' => null,
                'submitLabel' => 'Tạo dự án',
                'cancelUrl' => $backUrl,
            ])
        </form>
    </div>
</div>
@endsection