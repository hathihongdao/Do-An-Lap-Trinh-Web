\# Khởi động Dự án số 11 — Phân hệ Dự án (Project)



\- \*\*Repository:\*\* `tuanthanh1042k6-cloud/Do-An-Lap-Trinh-Web`

\- \*\*Nhánh gốc:\*\* `main` (khóa, giữ nguyên code gốc của thầy)

\- \*\*Nhánh tích hợp:\*\* `dev` (chỉ Leader merge PR)

\- \*\*Nhánh mở màn:\*\* `feat/prj-kickoff`



\## Phạm vi \& vai trò

\- \*\*5 luồng cốt lõi:\*\* lập dự án, chia việc, theo dõi tiến độ, nghiệm thu, đóng dự án.

\- \*\*3 vai trò:\*\* Quản lý dự án, Thành viên, Người nghiệm thu.

\- \*\*2 chức năng AI nội bộ (không gọi API bên thứ ba):\*\*

&#x20; - `PRJ-AI-01`: Đề xuất phân rã WBS có cấu trúc \& truy vết phạm vi.

&#x20; - `PRJ-AI-02`: Nhận diện rủi ro tiến độ từ snapshot dự án.



\## Quy tắc Git bắt buộc

1\. Không push trực tiếp lên `main` hoặc `dev`.

2\. Tách nhánh từ `dev`: `git checkout dev \&\& git pull origin dev \&\& git checkout -b <ten-nhanh>`.

3\. Mở Pull Request (PR) vào `dev` (chưa chạy ổn thì để Draft PR).

4\. Mỗi PR ghi rõ: mã `FR/MF/RQ` (nếu có), file đã chạm, cách kiểm tra.



\## Phân công Tuần 1

\- \*\*Tuấn Thanh (Leader)\*\* — `feat/prj-kickoff`: rà `Config/config.php`, `Routes/web.php`, `ModuleRegistry`/middleware, file này \& `Modules/Project/CUSTOMIZATION.md`, review \& merge PR vào `dev`.

\- \*\*Gia Bảo\*\* — `feat/prj-data`: đọc `REQUIREMENTS.md` \& `Examples/fixtures.json`, bảng thực thể/trạng thái, draft migration/model/seeder (không đổi tên `training\_\*` giả phân hệ).

\- \*\*Anh Dũng\*\* — `feat/prj-core`: đọc `Examples/Workflow.php`, khung Controller \& Request validation cho CRUD dự án, thành viên, nghiệm thu/đóng dự án, ACL \& 409.

\- \*\*Hồng Sơn\*\* — `feat/prj-task`: khung service task (assignee, deadline, chuyển trạng thái, bộ lọc); để Draft PR nếu chưa chạy ổn.

\- \*\*Hồng Đào\*\* — `feat/prj-ui-ai`: đọc `Examples/ai\_contract.json` \& layout Blade, khung view/empty state, ghi chú `PRJ-AI-01`/`PRJ-AI-02` \& checklist test.



