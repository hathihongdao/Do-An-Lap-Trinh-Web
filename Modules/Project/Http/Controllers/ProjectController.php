<?php

namespace Modules\Project\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\Project\Http\Requests\StoreProjectRequest;
use Modules\Project\Http\Requests\UpdateProjectRequest;
use Modules\Project\Models\Project;
use Modules\Project\Models\ProjectMember;

class ProjectController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Project::query()
            ->with(['owner:id,name,email', 'memberships.user:id,name,email'])
            ->readable($user);

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        if ($search = trim($request->string('search')->toString())) {
            $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%"));
        }

        if ($role = $request->string('role')->toString()) {
            $query->whereHas('memberships', fn ($m) => $m
                ->where('user_id', $user->id)
                ->where('role', $role));
        }

        $projects = $query->orderByDesc('id')->get();

        return response()->json([
            'message' => 'Danh sách dự án',
            'filters' => $request->only(['status', 'search', 'role']),
            'data' => $projects,
        ]);
    }

    public function store(StoreProjectRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $project = DB::transaction(function () use ($data, $user) {
            $project = Project::create([
                'code' => $data['code'],
                'name' => $data['name'],
                'objective' => $data['objective'] ?? null,
                'owner_id' => $user->id,
                'visibility' => $data['visibility'] ?? Project::VISIBILITY_PRIVATE,
                'status' => $data['status'] ?? Project::STATUS_DRAFT,
                'start_date' => $data['start_date'] ?? null,
                'due_date' => $data['due_date'] ?? null,
                'budget_amount' => $data['budget_amount'] ?? 0,
                'currency' => $data['currency'] ?? 'VND',
                'progress_percent' => 0,
                'version' => 1,
            ]);

            ProjectMember::create([
                'project_id' => $project->id,
                'user_id' => $user->id,
                'role' => ProjectMember::ROLE_MANAGER,
                'is_external' => false,
                'can_view_all_tasks' => true,
                'joined_at' => now(),
            ]);

            return $project->load(['owner:id,name,email', 'memberships.user:id,name,email']);
        });

        return response()->json([
            'message' => 'Tạo dự án thành công.',
            'data' => $project,
        ], 201);
    }

    public function show(Request $request, int $projectId): JsonResponse
    {
        $project = Project::with([
            'owner:id,name,email',
            'memberships.user:id,name,email',
            'milestones',
            'tasks',
        ])->findOrFail($projectId);

        $project->authorizeRead($request->user());

        return response()->json([
            'message' => 'Chi tiết dự án',
            'data' => $project,
        ]);
    }

    public function update(UpdateProjectRequest $request, int $projectId): JsonResponse
    {
        $project = Project::findOrFail($projectId);
        $project->authorizeManage($request->user());

        $data = $request->validated();
        $data['version'] = $project->version + 1;

        if (($data['status'] ?? null) === Project::STATUS_COMPLETED && ! $project->closed_at) {
            $data['closed_at'] = now();
            $data['closed_by'] = $request->user()->id;
        }

        $project->update($data);

        return response()->json([
            'message' => 'Cập nhật dự án thành công.',
            'data' => $project->fresh(['owner:id,name,email', 'memberships.user:id,name,email']),
        ]);
    }

    public function destroy(Request $request, int $projectId): JsonResponse
    {
        $project = Project::findOrFail($projectId);
        $project->authorizeManage($request->user());

        // Chuyển sang cancelled thay vì xóa cứng để giữ toàn vẹn khóa ngoại (restrictOnDelete)
        $project->update([
            'status' => Project::STATUS_CANCELLED,
            'closed_at' => now(),
            'closed_by' => $request->user()->id,
            'version' => $project->version + 1,
        ]);

        return response()->json([
            'message' => 'Đã hủy/lưu trữ dự án thành công.',
            'data' => $project->fresh(),
        ]);
    }
}