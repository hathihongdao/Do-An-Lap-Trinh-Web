<?php

namespace Modules\Project\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Project\Models\ProjectMember;

class ManageProjectMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('put') || $this->isMethod('patch');

        return [
            'user_id' => $isUpdate
                ? ['sometimes', 'integer', 'exists:users,id']
                : ['required', 'integer', 'exists:users,id'],
            'role' => ['required', 'string', Rule::in(ProjectMember::ROLES)],
            'is_external' => ['sometimes', 'boolean'],
            'can_view_all_tasks' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required' => 'Vui lòng chọn người dùng.',
            'user_id.exists' => 'Người dùng không tồn tại trong hệ thống.',
            'role.required' => 'Vui lòng chọn vai trò.',
            'role.in' => 'Vai trò chỉ nhận: project_manager, member, hoặc acceptor.',
        ];
    }
}