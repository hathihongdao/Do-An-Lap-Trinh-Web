<?php

namespace Modules\Project\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Project\Http\Requests\ManageProjectMemberRequest;
use Modules\Project\Models\Project;
use Modules\Project\Models\ProjectMember;

class ProjectMemberController extends Controller
{
    public function index(Request $request, int $projectId): JsonResponse
    {
        $project = Project::findOrFail($projectId);
        $project->authorizeRead($request->user());

        $members = $project->memberships()
            ->with('user:id,name,email')
            ->orderBy('role')
            ->get();

        return response()->json([
            'message' => 'Danh sách thành viên dự án',
            'project_id' => $project->id,
            'data' => $members,
        ]);
    }

    public function store(ManageProjectMemberRequest $request, int $projectId): JsonResponse
    {
        $project = Project::findOrFail($projectId);
        $project->authorizeManage($request->user());

        $data = $request->validated();

        $member = ProjectMember::updateOrCreate(
            [
                'project_id' => $project->id,
                'user_id' => $data['user_id'],
            ],
            [
                'role' => $data['role'],
                'is_external' => $data['is_external'] ?? false,
                'can_view_all_tasks' => $data['can_view_all_tasks'] ?? true,
                'joined_at' => now(),
            ]
        );

        return response()->json([
            'message' => 'Thêm thành viên dự án thành công.',
            'project_id' => $project->id,
            'data' => $member->load('user:id,name,email'),
        ], 201);
    }

    public function update(ManageProjectMemberRequest $request, int $projectId, int $userId): JsonResponse
    {
        $project = Project::findOrFail($projectId);
        $project->authorizeManage($request->user());

        $member = ProjectMember::where('project_id', $project->id)
            ->where('user_id', $userId)
            ->firstOrFail();

        $data = $request->validated();
        $member->update([
            'role' => $data['role'],
            'is_external' => $data['is_external'] ?? $member->is_external,
            'can_view_all_tasks' => $data['can_view_all_tasks'] ?? $member->can_view_all_tasks,
        ]);

        return response()->json([
            'message' => 'Cập nhật vai trò thành viên thành công.',
            'project_id' => $project->id,
            'user_id' => $userId,
            'data' => $member->fresh('user:id,name,email'),
        ]);
    }

    public function destroy(Request $request, int $projectId, int $userId): JsonResponse
    {
        $project = Project::findOrFail($projectId);
        $project->authorizeManage($request->user());

        $member = ProjectMember::where('project_id', $project->id)
            ->where('user_id', $userId)
            ->firstOrFail();

        if ($project->owner_id === $userId) {
            return response()->json([
                'message' => 'Không thể xóa chủ sở hữu (owner) khỏi dự án.',
            ], 422);
        }

        $member->delete();

        return response()->json([
            'message' => 'Đã xóa thành viên khỏi dự án.',
            'project_id' => $project->id,
            'user_id' => $userId,
        ]);
    }
}