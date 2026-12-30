# Ma trận phân quyền của SportShop Online

**Cơ sở dữ liệu** `QL_SportShop_Online` · **Mô hình** RBAC (phân quyền theo vai trò)

Website có năm nhóm người dùng. PHP dùng thêm kết nối kỹ thuật `AUTH` để đăng ký, xác thực và kiểm tra lại tài khoản nhân viên. Người dùng không chọn được `AUTH` trên giao diện.

## 1. Chức năng trên website

“Có” nghĩa là được thực hiện khi đáp ứng điều kiện nghiệp vụ. “Cá nhân” giới hạn dữ liệu theo mã khách hàng trong phiên. Dấu “—” nghĩa là vai trò không có chức năng đó.

| Chức năng | Admin | Sales | Warehouse | Guest | Member |
|---|:---:|:---:|:---:|:---:|:---:|
| Xem trang chủ, tìm sản phẩm, xem biến thể | Có | Có | Có | Có | Có |
| Đăng ký thành viên, đăng nhập | — | — | — | Có | — |
| Đăng xuất | Có | Có | Có | — | Có |
| Thêm, sửa số lượng, xóa và tích chọn dòng trong giỏ | — | — | — | Có | Có |
| Xem và cập nhật hồ sơ khách hàng | — | — | — | — | Cá nhân |
| Xác nhận và tạo đơn trực tuyến | — | — | — | — | Có |
| Chọn thành viên và lập đơn tại quầy | Có | Có | — | — | — |
| Xem danh sách và chi tiết đơn hàng | Có | Có | — | — | Cá nhân |
| Sửa thông tin giao hàng, thanh toán hoặc hủy đơn đang chờ | Có | Có | — | — | Cá nhân |
| Cập nhật trạng thái giao hàng và mã vận đơn | Có | Có | — | — | — |
| Xem tồn, nhập kho, tra cứu lịch sử và chi tiết phiếu | Có | — | Có | — | — |
| Quản lý nhân viên, tra cứu khách hàng trong trang quản trị | Có | — | — | — | — |
| Quản lý danh mục, sản phẩm và biến thể | Có | — | — | — | — |
| Xem doanh thu, chỉ số tổng hợp và nhật ký | Có | — | — | — | — |

### Điều kiện xử lý đơn hàng

- **Guest** có thể chọn mua trước khi đăng nhập. Website yêu cầu đăng nhập thành viên trước khi xác nhận đơn. Thêm vào giỏ chưa làm giảm tồn kho.
- **Member** được đặt trực tuyến từ 1 đến 100 dòng biến thể khác nhau trên một đơn. PHP lấy mã khách hàng từ phiên và SQL Server kiểm tra lại giá, số lượng và tồn kho.
- **Sales và Admin** lập đơn tại quầy cho thành viên, mỗi lần một biến thể. Nhân viên được chọn khách khi bán hàng nhưng chỉ Admin được vào trang quản trị khách hàng.
- **Sửa và hủy** chỉ áp dụng với đơn `CHO_XAC_NHAN`. Hủy đơn chuyển trạng thái sang `DA_HUY` và hoàn kho một lần. Luồng giao hàng là `CHO_XAC_NHAN` → `DANG_GIAO` → `DA_GIAO`.
- **Nhập kho** yêu cầu cả danh mục, sản phẩm và biến thể đang hoạt động. Biến thể có tồn bằng 0 vẫn được nhập nếu thỏa điều kiện này.

## 2. Ánh xạ tài khoản SQL Server

| Ngữ cảnh | SQL Login | Database User | Database Role |
|---|---|---|---|
| Admin | `login_admin` | `user_admin` | `role_admin` |
| Sales | `login_sales` | `user_sales` | `role_sales` |
| Warehouse | `login_warehouse` | `user_warehouse` | `role_warehouse` |
| Guest | `login_web_guest` | `user_web_guest` | `role_web_guest` |
| Member | `login_web_member` | `user_web_member` | `role_web_member` |
| AUTH | `login_web_auth` | `user_web_auth` | `role_web_auth` |

[DbConnection.php](../php/app/libs/DbConnection.php) đọc cấu hình kết nối theo vai trò. [Router.php](../php/app/libs/Router.php) kiểm tra tuyến và phương thức HTTP. Controller kiểm tra phiên, vai trò và mã CSRF cho các thao tác thay đổi dữ liệu. Service giới hạn phạm vi dữ liệu và gọi SQL Server.

**Giới hạn theo từng khách hàng.** Các thành viên dùng chung `login_web_member`. Quyền theo cột trong SQL Server không tự giới hạn theo dòng. [CustomerService.php](../php/app/services/CustomerService.php) dùng mã khách trong phiên cho hồ sơ. [OrderService.php](../php/app/services/OrderService.php) lọc đơn theo `MaKH` và kiểm tra đơn trước khi cho sửa hoặc hủy. Không thể lấy quyền SQL của Member làm bằng chứng rằng một đơn thuộc về người đang đăng nhập.

## 3. Quyền trực tiếp trong SQL Server

Các bảng dưới đây ghi lại câu lệnh trong [06_security_roles.sql](../sql/06_security_roles.sql) và [07_upgrade_checkout.sql](../sql/07_upgrade_checkout.sql). Mỗi cột ứng với Database Role ở mục 2. Quyền thực tế trên máy có thể khác nếu đã cấp quyền riêng hoặc thêm người dùng vào vai trò khác.

| Ký hiệu | Ý nghĩa |
|---|---|
| S, I, U, D, X | SELECT, INSERT, UPDATE, DELETE, EXECUTE |
| S*, U* | Chỉ cấp trên các cột liệt kê ở mục 3.2 |
| ! | DENY tường minh, ví dụ `!S` là chặn SELECT, `!U*` là chặn UPDATE trên cột cụ thể |
| — | Hai tệp không khai báo GRANT hoặc DENY trực tiếp cho vai trò trên đối tượng này |

### 3.1. Bảng dữ liệu

| Đối tượng | Admin | Sales | Warehouse | Guest | Member | AUTH |
|---|---|---|---|---|---|---|
| `VaiTro` | S | S | S | — | — | S* |
| `NguoiDung` | S*, I, U*, !S* | !S | !S | !S | !S | S* |
| `DanhMuc` | S, I, U | S | S | — | — | — |
| `SanPham` | S, I, U | !S | !S | — | — | — |
| `BienTheSanPham` | S, I, U*, !U* | S | S | — | — | — |
| `KhachHang` | S*, !S* | S*, !S* | !S | — | !S*, S*, U* | S*, I |
| `DonHangOnline` | S | S | !S | !S | S* | — |
| `ChiTietDonHang` | S | S | !S | !S | S* | — |
| `PhieuNhap` | S | !S | S | !S | !S | — |
| `ChiTietPhieuNhap` | S | !S | S | !S | !S | — |
| `AuditLog` | S, !I, !U, !D | !I, !U, !D, !S | !I, !U, !D, !S | !I, !U, !D, !S | !I, !U, !D, !S | !I, !U, !D, !S |

### 3.2. Quyền theo cột

| Bảng | Vai trò | Quyền | Cột |
|---|---|---|---|
| `BienTheSanPham` | Admin | !U* | `SoLuongTon` |
| `BienTheSanPham` | Admin | U* | `SKU_BienThe`, `Size`, `MauSac`, `ChenhLechGia`, `TrangThai` |
| `ChiTietDonHang` | Member | S* | `MaDH`, `MaBienThe`, `SoLuong`, `DonGia` |
| `DonHangOnline` | Member | S* | `MaDH`, `MaKH`, `NgayDat`, `DiaChiGiao`, `PhuongThucTT`, `PhiShip`, `MaVanDon`, `TongTien`, `TrangThai` |
| `KhachHang` | AUTH | S* | `MaKH`, `TenDangNhap`, `MatKhauHash` |
| `KhachHang` | Admin, Sales | S* | `MaKH`, `HoTen`, `SoDienThoai`, `DiaChiMacDinh` |
| `KhachHang` | Member | S* | `MaKH`, `HoTen`, `SoDienThoai`, `DiaChiMacDinh`, `TenDangNhap` |
| `KhachHang` | Member | U* | `HoTen`, `SoDienThoai`, `DiaChiMacDinh` |
| `KhachHang` | Sales, Admin, Member | !S* | `MatKhauHash` |
| `NguoiDung` | AUTH | S* | `MaND`, `TenDangNhap`, `MatKhauHash`, `MaVaiTro`, `TrangThai` |
| `NguoiDung` | Admin | !S* | `MatKhauHash` |
| `NguoiDung` | Admin | S* | `MaND`, `TenDangNhap`, `HoTen`, `LuongCoBan`, `MaVaiTro`, `SqlLoginName`, `TrangThai` |
| `NguoiDung` | Admin | U* | `TenDangNhap`, `MatKhauHash`, `HoTen`, `LuongCoBan`, `MaVaiTro`, `SqlLoginName`, `TrangThai` |
| `VaiTro` | AUTH | S* | `MaVaiTro`, `MaCode` |

Admin được đặt lại mật khẩu nhân viên nhưng bị chặn đọc `NguoiDung.MatKhauHash`. Admin cũng bị chặn cập nhật trực tiếp `SoLuongTon`. Thay đổi tồn kho trong ứng dụng đi qua thủ tục đặt, hủy hoặc nhập hàng.

### 3.3. Khung nhìn

| Đối tượng | Admin | Sales | Warehouse | Guest | Member | AUTH |
|---|---|---|---|---|---|---|
| `vw_SanPham_CongKhai` | S | S | S | S | S | — |
| `vw_DoanhThu_DonOnline` | S | !S | !S | !S | !S | — |
| `vw_KhachHang_ThanhVien` | S | S | — | — | — | — |
| `vw_TonKho_QuanLy` | S | — | S | — | — | — |

Sales và Warehouse có thể xem giá bán qua `vw_SanPham_CongKhai` dù bị chặn đọc bảng `SanPham`. View công khai không trả về giá vốn. Báo cáo doanh thu chỉ lấy đơn `DA_GIAO`.

### 3.4. Hàm và thủ tục lưu trữ

| Đối tượng | Admin | Sales | Warehouse | Guest | Member | AUTH |
|---|---|---|---|---|---|---|
| `fn_KiemTraTonBienThe` | X | X | X | — | X | — |
| `sp_TaoDonHangOnline` | X | X | !X | — | X | — |
| `sp_SuaDonHang` | X | X | !X | — | X | — |
| `sp_HuyDonHang_HoanKho` | X | X | !X | — | X | — |
| `sp_NhapKho_BienThe` | X | !X | X | !X | !X | — |
| `sp_CapNhatTrangThaiDonHang` | X | X | !X | !X | !X | — |
| `sp_TaoDonHangOnline_NhieuBienThe` | — | — | — | — | X | — |

Member có quyền gọi cả hai thủ tục tạo đơn. Trong [OrderController.php](../php/app/controllers/OrderController.php), luồng trực tuyến dùng `sp_TaoDonHangOnline_NhieuBienThe` kể cả khi khách chỉ mua một biến thể. Luồng tại quầy dùng `sp_TaoDonHangOnline`. Tệp 07 cấp lại quyền thực thi thủ tục nhiều biến thể và quyền đọc hai View quản lý đã nêu trong tệp 06.

### 3.5. Trigger và nhật ký

Hai trigger trong [05_triggers.sql](../sql/05_triggers.sql) tự chạy theo sự kiện trên bảng. Website không gọi chúng bằng EXECUTE.

| Trigger | Sự kiện | Xử lý |
|---|---|---|
| `trg_GhiLog_GiaSanPham` | AFTER UPDATE trên `SanPham` | Kiểm tra giá bán biến thể, ghi thay đổi giá vốn và giá bán. |
| `trg_ChanAmKho_BienThe` | AFTER INSERT, UPDATE trên `BienTheSanPham` | Kiểm tra tồn ban đầu, tồn âm và giá bán biến thể, ghi nhật ký tồn kho. |

Trong sáu vai trò, chỉ Admin được đọc `AuditLog`. Cả sáu đều bị chặn thêm, sửa và xóa trực tiếp trên bảng này. Cột `SqlUser` ghi tài khoản kết nối SQL, nên nhiều nhân viên cùng vai trò có thể có cùng giá trị.

## 4. Kiểm tra phân quyền

### 4.1. Kiểm tra trong SSMS

Dùng tài khoản có quyền mô phỏng Database User. Đoạn lệnh sau chỉ kiểm tra quyền của Sales trong cơ sở dữ liệu hiện tại, không thay đổi dữ liệu.

```sql
USE QL_SportShop_Online;
GO
EXECUTE AS USER = N'user_sales';
SELECT
    HAS_PERMS_BY_NAME(N'dbo.vw_SanPham_CongKhai', N'OBJECT', N'SELECT') AS XemSanPham,
    HAS_PERMS_BY_NAME(N'dbo.SanPham', N'OBJECT', N'SELECT') AS DocBangGoc,
    HAS_PERMS_BY_NAME(N'dbo.sp_TaoDonHangOnline', N'OBJECT', N'EXECUTE') AS LapDon,
    HAS_PERMS_BY_NAME(N'dbo.sp_NhapKho_BienThe', N'OBJECT', N'EXECUTE') AS NhapKho;
REVERT;
GO
```

Kết quả dự kiến theo thứ tự các cột là `1, 0, 1, 0`. Giá trị 0 cho biết thiếu quyền hiệu lực. Để phân biệt DENY với quyền chưa cấp, đối chiếu các khai báo ở mục 3.

### 4.2. Tình huống kiểm tra trên website

| Người dùng | Thao tác | Kết quả mong đợi |
|---|---|---|
| Guest | Chọn hàng rồi sang bước xác nhận | Website yêu cầu đăng nhập, chưa tạo đơn. |
| Member | Mở đường dẫn chi tiết đơn của thành viên khác | Không hiển thị đơn hoặc địa chỉ của người khác. |
| Sales | Chọn khách tại quầy rồi mở báo cáo doanh thu | Chọn được thành viên, không xem được báo cáo. |
| Warehouse | Nhập một biến thể còn hoạt động rồi thử mở quản lý đơn | Lập được phiếu nếu dữ liệu hợp lệ, không truy cập được quản lý đơn. |
| Admin | Đổi giá bán hợp lệ rồi xem nhật ký | Xem được bản ghi có giá cũ và mới, không có chức năng sửa nhật ký. |
