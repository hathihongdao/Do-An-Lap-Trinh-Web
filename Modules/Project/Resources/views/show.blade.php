@extends('layout')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold">{{ $project->name ?? 'Chi tiết dự án' }}</h1>
        <p class="text-sm text-slate-500">Khung chi tiết dự án, danh sách công việc &amp; khu vực AI</p>
    </div>

    @if (empty($tasks) || count($tasks) === 0)
        @include('project::partials.empty-state', [
            'title' => 'Chưa có công việc nào',
            'description' => 'Chưa có task hoặc milestone nào được gán cho dự án này.',
        ])
    @endif

    @include('project::partials.ai-panel')
</div>
@endsection
