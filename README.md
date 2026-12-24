# Planin — Ứng dụng Quản lý Công việc Kanban

Ứng dụng web quản lý công việc cá nhân và làm việc nhóm theo mô hình Kanban (tương tự Trello), xây dựng trên **Laravel MVC**, **Blade + Tailwind CSS**, **SortableJS** (kéo thả cột/thẻ) và **Toastr** (thông báo).

---

## 1. Tính năng chính

- **Tài khoản & Xác thực:** Đăng ký, đăng nhập (chống brute-force), đăng xuất, quên/đặt lại mật khẩu, cập nhật hồ sơ (tên, ảnh đại diện), đổi mật khẩu.
- **Không gian làm việc (Workspace) & Phân quyền:**
  - Tạo, sửa, xóa Workspace (Riêng tư / Công khai).
  - Mời thành viên bằng email, đổi vai trò (`Quản trị viên`, `Thành viên`, `Người xem`), xóa thành viên, tự rời Workspace.
  - Phân quyền chặt chẽ bằng Laravel Middleware & Policy chống IDOR.
- **Bảng công việc (Board):**
  - Tạo, sửa (tên, phông nền, quyền xem `Riêng tư` / `Không gian làm việc` / `Công khai`), sao chép bảng, lưu trữ & khôi phục, xóa mềm, gắn sao & danh sách bảng mở gần đây.
- **Bảng Kanban trực quan:**
  - Tạo, đổi tên, đặt giới hạn WIP, sao chép, lưu trữ, khôi phục, xóa **Cột** và **Thẻ**.
  - Kéo thả sắp xếp Cột và chuyển Thẻ giữa các cột.
  - Chi tiết Thẻ: đánh dấu **Hoàn thành**, chọn **Độ ưu tiên** (`Thấp`, `Trung bình`, `Cao`, `Khẩn cấp`), đặt **Hạn chót**, **Mô tả**, **Nhãn màu**, **Giao người phụ trách**, **Checklist** (kèm tiến độ), **Tệp đính kèm** riêng tư, **Bình luận** (thêm/sửa/xóa), **Nhật ký hoạt động**.
- **Thông báo & Tìm kiếm:**
  - Chuông thông báo trên thanh điều hướng khi được giao thẻ công việc (đánh dấu đã đọc / đọc tất cả).
  - Tìm kiếm & lọc toàn cục (từ khóa, nhãn, người được giao, hạn chót) kèm phân trang.

---

## 2. Yêu cầu môi trường

- **PHP** >= 8.3 (bật các extension: `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `gd`)
- **Composer** >= 2.x
- **Node.js** >= 20.x & **npm**
- **MySQL / MariaDB** (có thể dùng XAMPP)

---

## 3. Hướng dẫn cài đặt và chạy hệ thống

### Bước 1: Tải mã nguồn và cài đặt thư viện

```bash
git clone <đường-dẫn-repo>
cd Planin
composer install
npm install
```

### Bước 2: Cấu hình môi trường (`.env`)

Sao chép file mẫu và tạo khóa ứng dụng:

```bash
cp .env.example .env
php artisan key:generate
```

Mở file `.env` và kiểm tra thông số kết nối MySQL (XAMPP mặc định dùng cổng `3306`, user `root`, mật khẩu trống):

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=planin
DB_USERNAME=root
DB_PASSWORD=
```

Tạo cơ sở dữ liệu tên `planin` trong phpMyAdmin (hoặc MySQL CLI).

### Bước 3: Chạy Migration, Seeder dữ liệu mẫu và Storage link

```bash
php artisan migrate --seed
php artisan storage:link
```

### Bước 4: Build giao diện và khởi chạy server

```bash
npm run build
php artisan serve
```

Mở trình duyệt tại: **http://127.0.0.1:8000**

*(Khi phát triển muốn tự động tải lại CSS/JS, có thể chạy song song `npm run dev` và `php artisan serve`.)*

---

## 4. Tài khoản mẫu (sau khi chạy `--seed`)

| Vai trò | Email | Mật khẩu |
|---|---|---|
| Quản trị viên | `admin@example.com` | `password123` |
| Thành viên | `member@example.com` | `password123` |

*(Ngoài ra seeder còn tạo thêm 9 tài khoản thành viên ngẫu nhiên với cùng mật khẩu `password123` và 3 Workspace mẫu đầy đủ bảng, cột, thẻ, nhãn, checklist, bình luận.)*

---

## 5. Cấu trúc thư mục chính (Laravel MVC tinh gọn)

```text
app/
├── Http/
│   ├── Controllers/    # 14 Controller MVC (Auth, Account, Workspace, Member, Board, TaskList, Task, Label, Assignee, Checklist, Comment, Attachment, Search, Notification)
│   └── Middleware/     # 3 Middleware (CheckLogin, RedirectIfAuthenticated, EnsureWorkspaceMember)
├── Models/             # 11 Eloquent Model & Relationship
├── Policies/           # 4 Policy phân quyền cốt lõi (Workspace, Board, TaskList, Task)
└── Providers/          # AppServiceProvider (mặc định của Laravel)
database/
├── migrations/         # 19 file migration định nghĩa toàn bộ CSDL
├── factories/          # Factory sinh dữ liệu mẫu & kiểm thử
└── seeders/            # UserSeeder, PlaninSeeder
resources/
├── views/              # Giao diện Blade chia theo từng trang (home/, auth/, board/, boards/, account/, search/, layouts/, errors/)
└── js/                 # 2 file ngắn gọn: kanban.js (SortableJS kéo thả) & toastr.js (thông báo)
routes/web.php          # Toàn bộ định tuyến web thuần Session + CSRF
tests/                  # Bộ kiểm thử tự động PHPUnit (Unit & Feature)
```

---

## 6. Chạy kiểm thử tự động

```bash
php artisan test
```
