<?php

namespace Modules\Project\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Project\Models\Project;

class UpdateProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $projectId = $this->route('projectId') ?? $this->route('project');

        return [
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:40',
                Rule::unique('prj_projects', 'code')->ignore($projectId),
            ],
            'name' => ['sometimes', 'required', 'string', 'max:200'],
            'objective' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'visibility' => ['sometimes', 'string', Rule::in([
                Project::VISIBILITY_PRIVATE,
                Project::VISIBILITY_TEAM,
                Project::VISIBILITY_ORGANIZATION,
            ])],
            'status' => ['sometimes', 'required', 'string', Rule::in(Project::STATUSES)],
            'status_reason' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'start_date' => ['sometimes', 'nullable', 'date'],
            'due_date' => ['sometimes', 'nullable', 'date', 'after_or_equal:start_date'],
            'budget_amount' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'currency' => ['sometimes', 'nullable', 'string', 'max:10'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Mã dự án không được để trống.',
            'code.unique' => 'Mã dự án này đã tồn tại.',
            'name.required' => 'Tên dự án không được để trống.',
            'due_date.after_or_equal' => 'Hạn hoàn thành phải sau hoặc bằng ngày bắt đầu.',
            'budget_amount.numeric' => 'Ngân sách phải là số hợp lệ.',
            'budget_amount.min' => 'Ngân sách không được âm.',
        ];
    }
}