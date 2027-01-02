<?php

namespace Modules\Project\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Project\Models\Project;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:40', 'unique:prj_projects,code'],
            'name' => ['required', 'string', 'max:200'],
            'objective' => ['nullable', 'string', 'max:2000'],
            'visibility' => ['nullable', 'string', Rule::in([
                Project::VISIBILITY_PRIVATE,
                Project::VISIBILITY_TEAM,
                Project::VISIBILITY_ORGANIZATION,
            ])],
            'status' => ['nullable', 'string', Rule::in(Project::STATUSES)],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'budget_amount' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'max:10'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Vui lòng nhập mã dự án.',
            'code.unique' => 'Mã dự án này đã tồn tại.',
            'code.max' => 'Mã dự án tối đa 40 ký tự.',
            'name.required' => 'Vui lòng nhập tên dự án.',
            'name.max' => 'Tên dự án tối đa 200 ký tự.',
            'due_date.after_or_equal' => 'Hạn hoàn thành phải sau hoặc bằng ngày bắt đầu.',
            'budget_amount.numeric' => 'Ngân sách phải là số hợp lệ.',
            'budget_amount.min' => 'Ngân sách không được âm.',
        ];
    }
}