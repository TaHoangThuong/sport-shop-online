# Báo cáo phần phụ trách Thành viên 4 (TV4)

**Đề tài:** Hệ thống Quản lý bán đồ thể thao Online (SportStock RBAC — `QL_SportShop_Online`)  
**Mục 3.4:** Trigger và AuditLog  
**Tệp bàn giao:** `sql/05_triggers.sql`, `php/warehouse/import.php`

## 3.4. Trigger và AuditLog

TV4 xây dựng hai trigger trên SQL Server. Trigger `dbo.trg_GhiLog_GiaSanPham` theo dõi các lần cập nhật `GiaVon` và `GiaBan` của bảng `SanPham`. Với mỗi giá trị thực sự thay đổi, trigger ghi một dòng vào `AuditLog`, gồm thời điểm, tài khoản SQL thực hiện (`SUSER_SNAME()`), đối tượng/cột, giá trị cũ và giá trị mới. Việc ghi nhật ký nằm trong cùng giao dịch với câu lệnh cập nhật giá.

Trigger `dbo.trg_ChanAmKho_BienThe` kiểm tra các dòng biến thể sau khi thêm/cập nhật, từ chối giá trị tồn kho âm và ghi nhận các thay đổi `SoLuongTon` vào `AuditLog`. Ràng buộc `CHECK (SoLuongTon >= 0)` trong `sql/01_schema.sql` tiếp tục là lớp bảo vệ dữ liệu ở cấp bảng; vì vậy khi kiểm thử trên schema hiện tại, SQL Server có thể trả lỗi vi phạm CHECK (547) trước khi trigger chạy. Dù vậy, tồn kho âm vẫn không thể được lưu vào cơ sở dữ liệu.

Các trigger xử lý theo tập dòng (set-based), nên vẫn ghi nhận đúng khi một câu lệnh cập nhật nhiều sản phẩm hoặc biến thể. Khi nhập hàng, `sp_NhapKho_BienThe` cộng tồn cho biến thể và cập nhật giá vốn sản phẩm; các thay đổi giá/tồn được ghi vào `AuditLog` trong giao dịch nhập kho.

## 3.4.1. Kịch bản kiểm thử: ghi lịch sử thay đổi giá

Chọn một sản phẩm dùng riêng để kiểm thử và lưu lại giá ban đầu trước khi cập nhật. Chạy bằng tài khoản SQL có quyền cập nhật `SanPham`; thay `@MaSPTest` bằng mã sản phẩm thử nghiệm.

```sql
SELECT USER_NAME() AS DbUser, SUSER_SNAME() AS SqlLogin;

DECLARE @MaSPTest INT = 1;

SELECT MaSP, GiaVon, GiaBan
FROM dbo.SanPham
WHERE MaSP = @MaSPTest;

UPDATE dbo.SanPham
SET GiaBan = GiaBan + 1000
WHERE MaSP = @MaSPTest;

SELECT TOP (10) ThoiGian, SqlUser, DoiTuong, HanhDong, GiaTriCu, GiaTriMoi
FROM dbo.AuditLog
WHERE DoiTuong = N'SanPham.GiaBan'
ORDER BY MaLog DESC;
```

**Kết quả mong đợi:** Giá bán sau cập nhật tăng 1.000; `AuditLog` có bản ghi mới với `SqlUser`, `GiaTriCu` và `GiaTriMoi` tương ứng. Chụp ảnh kết quả truy vấn trước/sau và dòng AuditLog để đưa vào báo cáo/slide. Nếu cần trả sản phẩm về giá cũ, ghi nhớ thao tác khôi phục cũng tạo thêm một bản ghi audit.

## 3.4.2. Kịch bản kiểm thử: ngăn tồn kho âm

Thực hiện bằng tài khoản có quyền cập nhật bảng. Chọn mã biến thể thử nghiệm phù hợp; câu lệnh được bọc `TRY...CATCH` để có thể tiếp tục kiểm tra sau khi bị từ chối.

```sql
SELECT USER_NAME() AS DbUser, SUSER_SNAME() AS SqlLogin;

DECLARE @MaBienTheTest INT = 1;

SELECT MaBienThe, Size, MauSac, SoLuongTon
FROM dbo.BienTheSanPham
WHERE MaBienThe = @MaBienTheTest;

BEGIN TRY
    UPDATE dbo.BienTheSanPham
    SET SoLuongTon = -1
    WHERE MaBienThe = @MaBienTheTest;

    SELECT N'Lỗi: thao tác không bị từ chối' AS KetQua;
END TRY
BEGIN CATCH
    SELECT ERROR_NUMBER() AS MaLoi, ERROR_MESSAGE() AS ThongBao;
END CATCH;

SELECT MaBienThe, Size, MauSac, SoLuongTon
FROM dbo.BienTheSanPham
WHERE MaBienThe = @MaBienTheTest;
```

**Kết quả mong đợi:** SQL Server từ chối cập nhật và giá trị tồn kho vẫn giữ nguyên, không âm. Với schema hiện tại, lỗi có thể là vi phạm `CHECK` số 547; đây là lớp bảo vệ dữ liệu có sẵn trong `sql/01_schema.sql`.

## Màn hình nhập kho (`php/warehouse/import.php`)

Màn hình chỉ cho phép vai trò `WAREHOUSE` và `ADMIN`. Kết nối PDO được tạo bằng `get_db_connection()` từ `php/config/db.example.php` theo đúng profile; không dùng `$conn` hay tài khoản `sa`. Nhân viên chọn biến thể theo sản phẩm/size/màu, nhập nhà cung cấp, số lượng và đơn giá; trang gọi `dbo.sp_NhapKho_BienThe` để tạo phiếu nhập, chi tiết phiếu, cộng tồn kho và cập nhật giá vốn trong một giao dịch. Danh sách biến thể chỉ hiển thị giá trị phục vụ nhập kho, không truy vấn/hiển thị `GiaVon`. Kết quả thành công hiển thị mã phiếu nhập; lỗi được thông báo trên màn hình.

**Ảnh minh chứng cần chèn:** (1) trước khi nhập, hiển thị tồn kho biến thể; (2) sau khi nhập, hiển thị tồn mới và mã phiếu; (3) truy vấn `AuditLog` để đối chiếu `SqlUser` cùng giá trị cũ/mới khi giá thay đổi; (4) thao tác cập nhật tồn âm bị từ chối và tồn kho không đổi. Ảnh kiểm thử cần kèm `USER_NAME()` / `SUSER_SNAME()` như quy ước chung của nhóm.
