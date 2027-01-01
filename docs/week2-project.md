@"
# Tuần 2 — Tích hợp phân hệ Project (Dự án)

- **Nhánh tích hợp:** `feat/prj-week2-integration` (tách từ `dev`)
- **Mục tiêu Tuần 2:** Chốt cấu hình module, routes, phân quyền, kiểm tra chạy E2E trên Docker local và tổng hợp PR của cả nhóm vào `dev` để đẩy lên nhánh lớp `012012103106-ca1`.

## 1. Phạm vi tích hợp & cấu hình (Leader)
- `Modules/Project/Config/config.php`: giữ metadata ERP.Core + bổ sung `route_prefix`, `middleware`, `ai` (`PRJ-AI-01`, `PRJ-AI-02`), `roles`.
- `Modules/Project/Providers/ModuleServiceProvider.php`: `mergeConfigFrom`, `loadMigrationsFrom`, `loadRoutesFrom`, `loadViewsFrom` (`project`).
- `Modules/Project/Routes/web.php`: giữ `ExampleRoutes::register('Project', 'project')` + RBAC theo `auth` & `can:`.
- `.env.example`: bổ sung biến mẫu `PRJ_AI_*` (không lưu secret thật; `.env` local được ignore trong `.gitignore`).

## 2. Phân công thành viên (Tuần 2)
- **Tuấn Thanh (Leader):** Tích hợp `Config`, `Routes`, `ModuleServiceProvider`, `.env.example`; kiểm tra `ModuleRegistry` & middleware 3 vai trò; cập nhật `docs/week2-project.md`, review/merge PR vào `dev`, test E2E local và đẩy nhánh lớp `012012103106-ca1`.
- **Anh Dũng:** *(điền ngắn gọn đầu việc / PR Tuần 2)*
- **Hồng Sơn:** *(điền ngắn gọn đầu việc / PR Tuần 2)*
- **Gia Bảo:** Frontend Blade views cho phân hệ Project.
- **Hồng Đào:** Database & AI contract (giảm tải theo điều chỉnh Tuần 2).

## 3. Smoke test Docker local (E2E)
- Container stack (`--profile mysql`): 6/6 container `Up` (`app`, `db_mysql` healthy, `scheduler`, `worker`, `ai-graph-worker`, `examples-worker`).
- Kết nối DB: `DB_HOST=db_mysql`, `DB_DATABASE=erp_core`, `DB_USERNAME=root` (mật khẩu cấu hình tại `.env` local).
- `migrate --force` / `migrate:status`: `2026_12_25_010000_create_project_tables` — `Ran`.
- `modules:list`: `Project` — `enabled`.
- `route:list --path=project`: `13` routes.
- HTTP test: `curl -I http://localhost:8080/modules/project` → `302 Found` (`/login`).

## 4. Lưu ý tích hợp tiếp theo
- Kiểm tra lại `ProjectController`, middleware/gate 3 vai trò (`project.member`, `project.manager`) và 2 luồng AI nội bộ (`PRJ-AI-01`, `PRJ-AI-02`) sau khi merge đủ PR thành viên vào `dev`.
"@ | Set-Content -Encoding UTF8 docs/week2-project.md