-- 07_upgrade_checkout.sql | QL_SportShop_Online
-- Nâng cấp đặt hàng nhiều biến thể, POS và quản lý tồn kho.
-- Chạy bằng tài khoản triển khai sau khi đã tạo CSDL và các Role từ file 01-06.
-- Có thể chạy lại: CREATE OR ALTER và GRANT không tạo thêm đơn hoặc sửa tồn kho.
-- Không chạy lại 01/02/06 nếu CSDL đã có dữ liệu.
USE QL_SportShop_Online;
GO
SET ANSI_NULLS ON;
SET QUOTED_IDENTIFIER ON;
GO
IF (SELECT compatibility_level FROM sys.databases WHERE name = DB_NAME()) < 130
    THROW 52100, N'Cần compatibility level >= 130 để sử dụng OPENJSON.', 1;
GO
-- Tạo một đơn online cho nhiều biến thể. Yêu cầu compatibility level >= 130.
-- JSON: [{"MaBienThe":1,"SoLuong":2},{"MaBienThe":3,"SoLuong":1}]
-- Toàn bộ chi tiết, tồn kho và phí ship nằm trong một giao tác.
CREATE OR ALTER PROCEDURE dbo.sp_TaoDonHangOnline_NhieuBienThe
    @MaKH INT,
    @MaNV_XuLy INT,
    @DiaChiGiao NVARCHAR(250),
    @PhuongThucTT VARCHAR(20),
    @ItemsJson NVARCHAR(MAX),
    @MaDHOut INT OUTPUT
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;
    SET @MaDHOut = NULL;

    BEGIN TRY
        BEGIN TRAN;

        IF NULLIF(LTRIM(RTRIM(@DiaChiGiao)), N'') IS NULL
            THROW 50006, N'Địa chỉ giao hàng không được trống.', 1;
        IF @PhuongThucTT IS NULL OR @PhuongThucTT NOT IN ('COD', 'CHUYEN_KHOAN')
            THROW 50003, N'Phương thức thanh toán sai.', 1;
        IF NOT EXISTS (
            SELECT 1 FROM dbo.KhachHang
            WHERE MaKH = @MaKH AND TenDangNhap IS NOT NULL AND MatKhauHash IS NOT NULL
        )
            THROW 50007, N'Khách hàng thành viên không hợp lệ.', 1;
        IF NOT EXISTS (
            SELECT 1 FROM dbo.NguoiDung nd
            JOIN dbo.VaiTro vt ON vt.MaVaiTro = nd.MaVaiTro
            WHERE nd.MaND = @MaNV_XuLy AND nd.TrangThai = 1
              AND vt.MaCode IN ('ADMIN', 'SALES')
        )
            THROW 50008, N'Nhân viên xử lý không hợp lệ.', 1;

        IF @ItemsJson IS NULL OR ISJSON(@ItemsJson) <> 1
            OR LEFT(LTRIM(@ItemsJson), 1) <> '['
            THROW 50010, N'Danh sách sản phẩm không hợp lệ.', 1;

        DECLARE @Items TABLE (MaBienThe INT, SoLuong INT);
        INSERT @Items (MaBienThe, SoLuong)
        SELECT MaBienThe, SoLuong
        FROM OPENJSON(@ItemsJson)
        WITH (MaBienThe INT '$.MaBienThe', SoLuong INT '$.SoLuong');

        IF (SELECT COUNT(*) FROM @Items) NOT BETWEEN 1 AND 100
            OR EXISTS (SELECT 1 FROM @Items WHERE MaBienThe IS NULL OR MaBienThe <= 0)
            OR EXISTS (SELECT MaBienThe FROM @Items GROUP BY MaBienThe HAVING COUNT(*) > 1)
            THROW 50010, N'Danh sách biến thể không hợp lệ.', 1;
        IF EXISTS (SELECT 1 FROM @Items WHERE SoLuong IS NULL OR SoLuong <= 0)
            THROW 50001, N'Số lượng phải lớn hơn 0.', 1;

        DECLARE @Lines TABLE (
            MaBienThe INT PRIMARY KEY, SoLuong INT, SoLuongTon INT,
            DonGia DECIMAL(19,2)
        );

        -- Khóa tồn kho cho tất cả dòng trước khi tạo bất kỳ chi tiết nào.
        INSERT @Lines (MaBienThe, SoLuong, SoLuongTon, DonGia)
        SELECT bt.MaBienThe, i.SoLuong, bt.SoLuongTon, sp.GiaBan + bt.ChenhLechGia
        FROM @Items i
        JOIN dbo.BienTheSanPham bt WITH (UPDLOCK, HOLDLOCK)
            ON bt.MaBienThe = i.MaBienThe
        JOIN dbo.SanPham sp WITH (HOLDLOCK) ON sp.MaSP = bt.MaSP
        JOIN dbo.DanhMuc dm WITH (HOLDLOCK) ON dm.MaDM = sp.MaDM
        WHERE bt.TrangThai = 1 AND sp.TrangThai = 1 AND dm.TrangThai = 1;

        IF (SELECT COUNT(*) FROM @Lines) <> (SELECT COUNT(*) FROM @Items)
            THROW 50004, N'Có biến thể không còn mở bán.', 1;
        IF EXISTS (SELECT 1 FROM @Lines WHERE SoLuongTon < SoLuong)
            THROW 50005, N'Không đủ tồn kho cho một hoặc nhiều sản phẩm.', 1;
        IF EXISTS (SELECT 1 FROM @Lines WHERE DonGia < 0 OR DonGia > 9999999999999999.99)
            THROW 50009, N'Giá bán biến thể không hợp lệ.', 1;

        -- Một phí vận chuyển cho cả đơn: 25.000 + 5.000/sp tiếp theo, tối đa 50.000.
        DECLARE @TotalQty BIGINT = (SELECT SUM(CAST(SoLuong AS BIGINT)) FROM @Lines);
        DECLARE @PhiShip DECIMAL(18,2) =
            CASE WHEN @TotalQty >= 6 THEN 50000 ELSE 25000 + 5000 * (@TotalQty - 1) END;
        DECLARE @Total DECIMAL(38,2) =
            (SELECT SUM(DonGia * SoLuong) FROM @Lines) + @PhiShip;
        IF @Total > 9999999999999999.99
            THROW 50010, N'Tổng tiền vượt giới hạn lưu trữ.', 1;

        INSERT dbo.DonHangOnline (
            MaKH, MaNV_XuLy, DiaChiGiao, PhuongThucTT, PhiShip, TongTien, TrangThai
        )
        VALUES (
            @MaKH, @MaNV_XuLy, @DiaChiGiao, @PhuongThucTT, @PhiShip, @Total, 'CHO_XAC_NHAN'
        );
        DECLARE @MaDH INT = CONVERT(INT, SCOPE_IDENTITY());

        INSERT dbo.ChiTietDonHang (MaDH, MaBienThe, SoLuong, DonGia)
        SELECT @MaDH, MaBienThe, SoLuong, DonGia FROM @Lines;

        UPDATE bt SET SoLuongTon = bt.SoLuongTon - l.SoLuong
        FROM dbo.BienTheSanPham bt
        JOIN @Lines l ON l.MaBienThe = bt.MaBienThe;

        COMMIT;
        SET @MaDHOut = @MaDH;
    END TRY
    BEGIN CATCH
        IF XACT_STATE() <> 0 ROLLBACK;
        SET @MaDHOut = NULL;
        THROW;
    END CATCH;
END;
GO
-- Nếu role chưa tồn tại, cần hoàn thành file 06 của bản đã cài đặt trước.
GRANT EXECUTE ON dbo.sp_TaoDonHangOnline_NhieuBienThe TO role_web_member;
GO
SELECT name FROM sys.procedures WHERE name = 'sp_TaoDonHangOnline_NhieuBienThe';
GO

-- ==================================================
-- NÂNG CẤP POS VÀ QUẢN LÝ TỒN KHO (TỪ FILE 08 CŨ)
-- ==================================================

-- Danh sách thành viên dùng cho Admin và Sales, không trả thông tin xác thực.
CREATE OR ALTER VIEW dbo.vw_KhachHang_ThanhVien
AS
SELECT MaKH, HoTen, SoDienThoai, DiaChiMacDinh
FROM dbo.KhachHang
WHERE TenDangNhap IS NOT NULL AND MatKhauHash IS NOT NULL;
GO

-- Tồn kho nội bộ: lý do không được nhập khớp sp_NhapKho_BienThe.
-- Không trả giá vốn hoặc mật khẩu.
CREATE OR ALTER VIEW dbo.vw_TonKho_QuanLy
AS
SELECT bt.MaBienThe, bt.MaSP, bt.SKU_BienThe, bt.Size, bt.MauSac,
       bt.SoLuongTon, sp.TenSP, dm.TenDM, bt.TrangThai,
       CASE WHEN bt.TrangThai = 1 AND sp.TrangThai = 1 AND dm.TrangThai = 1
            THEN 1 ELSE 0 END AS CoTheNhap,
       CASE WHEN bt.TrangThai = 0 THEN N'Biến thể ngừng hoạt động'
            WHEN sp.TrangThai = 0 THEN N'Sản phẩm ngừng hoạt động'
            WHEN dm.TrangThai = 0 THEN N'Danh mục ngừng hoạt động'
            ELSE N'' END AS LyDoKhongNhap
FROM dbo.BienTheSanPham AS bt
JOIN dbo.SanPham AS sp ON sp.MaSP = bt.MaSP
JOIN dbo.DanhMuc AS dm ON dm.MaDM = sp.MaDM;
GO

GRANT SELECT ON dbo.vw_KhachHang_ThanhVien TO role_admin, role_sales;
GRANT SELECT ON dbo.vw_TonKho_QuanLy TO role_admin, role_warehouse;
GO

-- Kiểm tra điều kiện nhập kho của 2 biến thể trong dữ liệu mẫu.
SELECT MaBienThe, SKU_BienThe, TenSP, TenDM,
       TrangThai, SoLuongTon, CoTheNhap, LyDoKhongNhap
FROM dbo.vw_TonKho_QuanLy
WHERE MaBienThe IN (24, 25);
GO
