# SportShop Online

Bài tập lớn môn Hệ quản trị cơ sở dữ liệu và Công nghệ Web của nhóm 7, lớp 66KTPM2, Trường Đại học Thủy lợi.

Website quản lý bán đồ thể thao theo màu sắc và kích cỡ. Nhóm sử dụng PHP theo mô hình MVC có tầng Service, Bootstrap, JavaScript và SQL Server.

## Chức năng

| Vai trò | Chức năng chính |
|---|---|
| Guest | Tra cứu sản phẩm, chọn biến thể, quản lý giỏ và đăng ký |
| Member | Cập nhật hồ sơ, mua nhiều biến thể, theo dõi đơn cá nhân, sửa hoặc hủy đơn đang chờ |
| Sales | Lập đơn tại quầy cho thành viên, quản lý đơn và cập nhật giao hàng |
| Warehouse | Xem tồn, nhập hàng, tra cứu lịch sử và chi tiết phiếu nhập |
| Admin | Quản lý nhân viên, hàng hóa, tra cứu khách hàng, bán hàng, nhập kho, xem doanh thu và nhật ký |

AUTH là kết nối kỹ thuật phục vụ xác thực và đăng ký. Website có năm vai trò người dùng và sáu kết nối SQL Server.

## Cấu trúc

- `php/app/config/` chứa cấu hình kết nối.
- `php/app/libs/` chứa Router, Controller cơ sở, Session, DbConnection và ProductImage.
- `php/app/controllers/`, `models/`, `services/`, `views/` lần lượt xử lý yêu cầu, biểu diễn dữ liệu, thực hiện nghiệp vụ và hiển thị giao diện.
- `php/public/` chứa điểm vào index.php, CSS, JavaScript và hình ảnh.
- `sql/` chứa bảy tệp T-SQL.
- `docs/` chứa [sơ đồ dữ liệu](docs/erd.png) và [ma trận phân quyền](docs/ma_tran_phan_quyen.md).

## Môi trường thực hành

- Apache và PHP 8.3 trên XAMPP, có trình điều khiển PDO_SQLSRV và ODBC cho SQL Server.
- SQL Server cho phép SQL Login, cơ sở dữ liệu có mức tương thích từ 130 để sử dụng OPENJSON.
- SQL Server Management Studio (SSMS) và PowerShell.

## Nếu máy đã chạy được website

Giữ nguyên `php/app/config/config.php` và cơ sở dữ liệu hiện tại. Không chạy lại bộ cài chỉ để cập nhật GitHub. Khi chuyển sang thư mục dự án mới trên cùng máy, sao chép riêng cấu hình đang hoạt động sang đúng đường dẫn.

## Cài mới trên máy cá nhân

### 1. Tạo các bản cục bộ

Mở PowerShell tại thư mục gốc của dự án. Các lệnh sau chỉ tạo bản cục bộ nếu chưa có.

```powershell
if (-not (Test-Path '.\php\app\config\config.php')) {
    Copy-Item '.\php\app\config\config.example.php' '.\php\app\config\config.php'
}
if (-not (Test-Path '.\sql\02_seed_data.local.sql')) {
    Copy-Item '.\sql\02_seed_data.sql' '.\sql\02_seed_data.local.sql'
}
if (-not (Test-Path '.\sql\06_security_roles.local.sql')) {
    Copy-Item '.\sql\06_security_roles.sql' '.\sql\06_security_roles.local.sql'
}
```

### 2. Chuẩn bị tài khoản mẫu trên website

Chạy lệnh dưới đây để tạo mật khẩu ngẫu nhiên và chuỗi bcrypt cho dữ liệu demo. Điều chỉnh đường dẫn PHP nếu XAMPP được cài ở vị trí khác. Giữ kết quả trên máy cá nhân.

```powershell
& 'D:\CN-WEB\php\php.exe' -r '$p = bin2hex(random_bytes(12)); echo $p, PHP_EOL, password_hash($p, PASSWORD_BCRYPT), PHP_EOL;'
```

- Dòng đầu là mật khẩu đăng nhập website mẫu. Chỉ dùng trên máy thực hành.
- Dòng thứ hai là chuỗi băm bắt đầu bằng `$2y$`. Trong `sql/02_seed_data.local.sql`, thay `REPLACE_BCRYPT_HASH` bằng toàn bộ dòng thứ hai, giữ nguyên dấu nháy đơn bao quanh.
- Các tài khoản mẫu gồm `admin`, `sales`, `warehouse`, `member01`, `member02` và `member03`. Tài khoản `sales_locked` dùng để thử trường hợp bị khóa.

### 3. Chuẩn bị sáu kết nối SQL Server

Trong `sql/06_security_roles.local.sql`, tìm khối `INSERT @NewLogins`. Thay NULL ở từng dòng Login còn thiếu bằng mật khẩu riêng trong dấu nháy theo dạng `N'...'`. Mỗi mật khẩu mới cần từ 12 đến 128 ký tự, đáp ứng chính sách máy chủ. Với Login đã tồn tại và hợp lệ, giữ NULL. Tệp 06 giữ nguyên mật khẩu của Login đó.

Trong `php/app/config/config.php`, sửa tên máy chủ theo SSMS và điền mật khẩu thực tế tương ứng cho từng Login. Không dùng mật khẩu web ở bước 2 làm mật khẩu SQL. Tùy chọn tin chứng chỉ máy chủ trong mẫu chỉ dành cho môi trường cục bộ.

### 4. Chạy SQL trong SSMS

Chạy lần lượt các tệp dưới đây trên môi trường mới, dừng nếu có lỗi. Tệp 06 cần tài khoản có quyền tạo Login và cấp quyền. Chạy toàn bộ tệp 06 trong một lần, không cần SQLCMD Mode.

| Bước | Tệp trong sql/ | Nội dung |
|---|---|---|
| 01 | 01_schema.sql | Tạo QL_SportShop_Online và 11 bảng |
| 02 | 02_seed_data.local.sql | Nạp dữ liệu mẫu trước khi cài trigger |
| 03 | 03_views_functions.sql | Tạo 4 View và 1 Function |
| 04 | 04_sp_transactions.sql | Tạo 6 thủ tục xử lý nghiệp vụ |
| 05 | 05_triggers.sql | Tạo 2 trigger kiểm soát giá, tồn và ghi nhật ký |
| 06 | 06_security_roles.local.sql | Thiết lập Login, User, Role và quyền |
| 07 | 07_upgrade_checkout.sql | Cập nhật thủ tục đặt nhiều biến thể, hai View quản lý và quyền liên quan |

Kiểm tra mã nhân viên xử lý đơn trực tuyến từ kết quả tệp 02. Hằng `MA_NV_ONLINE` trong OrderController đang dùng mã 2, cần trỏ đến một Sales hoặc Admin hoạt động.

### 5. Mở website

Cấu hình Apache để đường dẫn `/sport-shop-online/` trỏ đến `php/public/`. Chỉ công khai thư mục public. Khởi động Apache và mở http://localhost/sport-shop-online/.

Thử tìm sản phẩm khi chưa đăng nhập, đặt hàng bằng Member, xử lý đơn bằng Sales, nhập hàng bằng Warehouse và xem nhật ký bằng Admin.

## Trước khi commit

Không đưa config.php, các tệp *.local.sql, mật khẩu, bản sao cơ sở dữ liệu hoặc ảnh chứa thông tin đăng nhập lên GitHub. Kiểm tra bằng `git status --short` và `git diff --cached --name-only`. Nếu thông tin đăng nhập từng bị công khai, hãy đổi mật khẩu bị lộ.
