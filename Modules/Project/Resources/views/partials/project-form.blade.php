@php
    $prj = $project ?? null;
    $statusOptions = [
        'draft'     => 'Nháp',
        'active'    => 'Đang chạy',
        'on_hold'   => 'Tạm dừng',
        'review'    => 'Chờ nghiệm thu',
        'completed' => 'Hoàn thành',
        'closed'    => 'Đã đóng',
        'archived'  => 'Lưu trữ',
    ];

    $formatDate = static function ($value): string {
        if (empty($value)) {
            return '';
        }
        return $value instanceof \DateTimeInterface
            ? $value->format('Y-m-d')
            : substr((string) $value, 0, 10);
    };

    $currentStatus = old('status', data_get($prj, 'status', 'draft'));
    $startDateVal = old('start_date', $formatDate(data_get($prj, 'start_date')));
    $endDateVal = old('end_date', $formatDate(data_get($prj, 'end_date')));
@endphp

<div class="space-y-4">
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div>
            <label for="prj_name" class="block text-sm font-medium text-slate-700">
                Tên dự án <span class="text-rose-600">*</span>
            </label>
            <input id="prj_name"
                   type="text"
                   name="name"
                   required
                   maxlength="255"
                   value="{{ old('name', data_get($prj, 'name', '')) }}"
                   placeholder="VD: Triển khai ERP phân hệ Dự án"
                   class="mt-1 w-full rounded-lg border px-3 py-2 text-sm @error('name') border-rose-500 @enderror" />
            @error('name')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="prj_code" class="block text-sm font-medium text-slate-700">
                Mã dự án
            </label>
            <input id="prj_code"
                   type="text"
                   name="code"
                   maxlength="50"
                   value="{{ old('code', data_get($prj, 'code', '')) }}"
                   placeholder="VD: PRJ-2026-01"
                   class="mt-1 w-full rounded-lg border px-3 py-2 text-sm @error('code') border-rose-500 @enderror" />
            @error('code')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div>
            <label for="prj_status" class="block text-sm font-medium text-slate-700">
                Trạng thái
            </label>
            <select id="prj_status"
                    name="status"
                    class="mt-1 w-full rounded-lg border px-3 py-2 text-sm @error('status') border-rose-500 @enderror">
                @foreach ($statusOptions as $value => $label)
                    <option value="{{ $value }}" @selected($currentStatus === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('status')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="prj_start_date" class="block text-sm font-medium text-slate-700">
                Ngày bắt đầu
            </label>
            <input id="prj_start_date"
                   type="date"
                   name="start_date"
                   value="{{ $startDateVal }}"
                   class="mt-1 w-full rounded-lg border px-3 py-2 text-sm @error('start_date') border-rose-500 @enderror" />
            @error('start_date')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="prj_end_date" class="block text-sm font-medium text-slate-700">
                Ngày kết thúc
            </label>
            <input id="prj_end_date"
                   type="date"
                   name="end_date"
                   value="{{ $endDateVal }}"
                   class="mt-1 w-full rounded-lg border px-3 py-2 text-sm @error('end_date') border-rose-500 @enderror" />
            @error('end_date')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label for="prj_description" class="block text-sm font-medium text-slate-700">
            Mô tả dự án
        </label>
        <textarea id="prj_description"
                  name="description"
                  rows="4"
                  maxlength="2000"
                  placeholder="Mục tiêu, phạm vi và ghi chú chính của dự án..."
                  class="mt-1 w-full rounded-lg border px-3 py-2 text-sm @error('description') border-rose-500 @enderror">{{ old('description', data_get($prj, 'description', '')) }}</textarea>
        @error('description')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    @if (!is_null(data_get($prj, 'version')))
        <input type="hidden" name="version" value="{{ data_get($prj, 'version') }}" />
    @endif

    <div class="flex flex-wrap items-center gap-2 pt-2">
        <button type="submit"
                class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
            {{ $submitLabel ?? 'Lưu dự án' }}
        </button>
        <a href="{{ $cancelUrl ?? '#' }}"
           class="rounded-lg border px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
            Hủy
        </a>
    </div>
</div>