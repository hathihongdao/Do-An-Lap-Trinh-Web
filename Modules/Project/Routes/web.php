<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:Project; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/project', '/modules/project/examples')
    ->middleware(['auth', 'can:access Project'])->name('modules.project.index');
ExampleRoutes::register('Project', 'project');

// Nhóm route phân quyền 3 vai trò cho phân hệ Project (Tuần 2)
Route::prefix('modules/project')
    ->name('modules.project.')
    ->middleware(['auth', 'module.active:Project'])
    ->group(function () {
        // Vai trò 1: Viewer (đọc) — đồng thời khớp quyền truy cập module
        Route::middleware(['can:access Project'])->group(function () {
            Route::get('/board', [\Modules\Project\Http\Controllers\ProjectController::class, 'index'])
                ->name('board');
        });

        // Vai trò 2: Member (tạo/cập nhật + AI nội bộ PRJ-AI-01/02)
        Route::middleware(['can:project.member'])->group(function () {
            Route::post('/items', [\Modules\Project\Http\Controllers\ProjectController::class, 'store'])
                ->name('items.store');
            Route::put('/items/{id}', [\Modules\Project\Http\Controllers\ProjectController::class, 'update'])
                ->name('items.update');
        });

        // Vai trò 3: Manager (duyệt/quản trị)
        Route::middleware(['can:project.manager'])->group(function () {
            Route::post('/items/{id}/approve', [\Modules\Project\Http\Controllers\ProjectController::class, 'approve'])
                ->name('items.approve');
        });
    });
