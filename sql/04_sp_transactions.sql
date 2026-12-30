-- Sáu thủ tục nghiệp vụ; mỗi lần gọi tự quản lý giao tác.

USE QL_SportShop_Online;
GO
SET ANSI_NULLS ON;
SET QUOTED_IDENTIFIER ON;
GO

-- Model không bọc thêm transaction ngoài các thủ tục này.
-- Member chỉ thao tác đơn thuộc MaKH trong Session. Kiểm tra quyền sở hữu ở MVC.
-- MaNV_Online lấy từ cấu hình backend; phí ship do backend xác định.
-- Tham số và mã lỗi giữ nguyên theo báo cáo.

-- 1. Tạo đơn và trừ tồn theo một biến thể.
CREATE OR ALTER PROCEDURE dbo.sp_TaoDonHangOnline
   @MaKH INT, @MaNV_XuLy INT, @DiaChiGiao NVARCHAR(250),
   @PhuongThucTT VARCHAR(20) = 'COD',
   @PhiShip DECIMAL(18,2) = 0, @MaBienThe INT, @SoLuong INT,
   @MaDHOut INT OUTPUT
AS
BEGIN
   SET NOCOUNT ON;
   SET XACT_ABORT ON;
   SET @MaDHOut = NULL;
   BEGIN TRY
       BEGIN TRAN;
       IF @SoLuong IS NULL OR @SoLuong <= 0
           THROW 50001, N'Số lượng phải lớn hơn 0.', 1;
       IF @PhiShip IS NULL OR @PhiShip < 0
           THROW 50002, N'Phí vận chuyển không hợp lệ.', 1;
       IF @PhuongThucTT IS NULL
          OR @PhuongThucTT NOT IN ('COD', 'CHUYEN_KHOAN')
           THROW 50003, N'Phương thức thanh toán sai.', 1;
       IF NULLIF(LTRIM(RTRIM(@DiaChiGiao)), N'') IS NULL
           THROW 50006, N'Địa chỉ giao hàng không được trống.', 1;
       IF NOT EXISTS (SELECT 1 FROM dbo.KhachHang
           WHERE MaKH = @MaKH AND TenDangNhap IS NOT NULL
                 AND MatKhauHash IS NOT NULL)
           THROW 50007, N'Khách hàng thành viên không hợp lệ.', 1;
       IF NOT EXISTS (SELECT 1 FROM dbo.NguoiDung nd
           JOIN dbo.VaiTro vt ON vt.MaVaiTro = nd.MaVaiTro
           WHERE nd.MaND = @MaNV_XuLy AND nd.TrangThai = 1
             AND vt.MaCode IN ('SALES', 'ADMIN'))
           THROW 50008, N'Nhân viên xử lý không hợp lệ.', 1;
       DECLARE @Ton INT, @Gia DECIMAL(18,2), @MaDH INT;
       SELECT @Ton = bt.SoLuongTon,
              @Gia = sp.GiaBan + bt.ChenhLechGia
       FROM dbo.BienTheSanPham bt WITH (UPDLOCK, HOLDLOCK)
       JOIN dbo.SanPham sp ON sp.MaSP = bt.MaSP
       JOIN dbo.DanhMuc dm ON dm.MaDM = sp.MaDM
       WHERE bt.MaBienThe = @MaBienThe AND bt.TrangThai = 1
         AND sp.TrangThai = 1 AND dm.TrangThai = 1;
       IF @Ton IS NULL
           THROW 50004, N'Biến thể không còn mở bán.', 1;
       IF @Ton < @SoLuong
           THROW 50005, N'Không đủ tồn kho.', 1;
       IF @Gia < 0
           THROW 50009, N'Giá bán biến thể không hợp lệ.', 1;
       INSERT dbo.DonHangOnline
           (MaKH, MaNV_XuLy, DiaChiGiao, PhuongThucTT,
            PhiShip, TongTien, TrangThai)
       VALUES (@MaKH, @MaNV_XuLy, @DiaChiGiao, @PhuongThucTT,
               @PhiShip, @Gia * @SoLuong + @PhiShip, 'CHO_XAC_NHAN');
       SET @MaDH = CONVERT(INT, SCOPE_IDENTITY());
       INSERT dbo.ChiTietDonHang (MaDH, MaBienThe, SoLuong, DonGia)
       VALUES (@MaDH, @MaBienThe, @SoLuong, @Gia);
       UPDATE dbo.BienTheSanPham
       SET SoLuongTon = SoLuongTon - @SoLuong
       WHERE MaBienThe = @MaBienThe;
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

-- 2. Sửa thông tin giao hàng/thanh toán khi chờ xác nhận.
CREATE OR ALTER PROCEDURE dbo.sp_SuaDonHang
   @MaDH INT, @DiaChiGiao NVARCHAR(250),
   @PhuongThucTT VARCHAR(20), @PhiShip DECIMAL(18,2)
AS
BEGIN
   SET NOCOUNT ON;
   SET XACT_ABORT ON;
   BEGIN TRY
       BEGIN TRAN;
       IF NULLIF(LTRIM(RTRIM(@DiaChiGiao)), N'') IS NULL
           THROW 50031, N'Địa chỉ giao hàng không hợp lệ.', 1;
       IF @PhuongThucTT IS NULL
          OR @PhuongThucTT NOT IN ('COD', 'CHUYEN_KHOAN')
           THROW 50032, N'Phương thức thanh toán sai.', 1;
       IF @PhiShip IS NULL OR @PhiShip < 0
           THROW 50033, N'Phí vận chuyển không hợp lệ.', 1;
       DECLARE @TT VARCHAR(20), @TienHang DECIMAL(18,2);
       SELECT @TT = TrangThai FROM dbo.DonHangOnline
           WITH (UPDLOCK, HOLDLOCK) WHERE MaDH = @MaDH;
       IF @TT IS NULL THROW 50034, N'Không tìm thấy đơn.', 1;
       IF @TT <> 'CHO_XAC_NHAN'
           THROW 50035, N'Chỉ sửa đơn đang chờ xác nhận.', 1;
       SELECT @TienHang = SUM(SoLuong * DonGia)
       FROM dbo.ChiTietDonHang WHERE MaDH = @MaDH;
       IF @TienHang IS NULL
           THROW 50036, N'Đơn chưa có chi tiết hợp lệ.', 1;
       UPDATE dbo.DonHangOnline
       SET DiaChiGiao = @DiaChiGiao, PhuongThucTT = @PhuongThucTT,
           PhiShip = @PhiShip, TongTien = @TienHang + @PhiShip
       WHERE MaDH = @MaDH;
       COMMIT;
   END TRY
   BEGIN CATCH
       IF XACT_STATE() <> 0 ROLLBACK;
       THROW;
   END CATCH;
END;
GO

-- 3. Hủy đơn chờ xác nhận và hoàn kho đúng một lần.
CREATE OR ALTER PROCEDURE dbo.sp_HuyDonHang_HoanKho
   @MaDH INT
AS
BEGIN
   SET NOCOUNT ON;
   SET XACT_ABORT ON;
   BEGIN TRY
       BEGIN TRAN;
       DECLARE @TT VARCHAR(20);
       SELECT @TT = TrangThai FROM dbo.DonHangOnline
       WITH (UPDLOCK, HOLDLOCK) WHERE MaDH = @MaDH;
       IF @TT IS NULL THROW 50011, N'Không tìm thấy đơn.', 1;
       IF @TT = 'DA_HUY' THROW 50012, N'Đơn đã hủy.', 1;
       IF @TT <> 'CHO_XAC_NHAN'
           THROW 50013, N'Đơn không còn được phép hủy.', 1;
       IF NOT EXISTS (SELECT 1 FROM dbo.ChiTietDonHang
                      WHERE MaDH = @MaDH)
           THROW 50014, N'Đơn chưa có chi tiết hợp lệ.', 1;
       UPDATE bt
       SET SoLuongTon = bt.SoLuongTon + ct.SoLuong
       FROM dbo.BienTheSanPham AS bt
       JOIN dbo.ChiTietDonHang AS ct
           ON ct.MaBienThe = bt.MaBienThe
       WHERE ct.MaDH = @MaDH;
       UPDATE dbo.DonHangOnline SET TrangThai = 'DA_HUY'
       WHERE MaDH = @MaDH;
       COMMIT;
   END TRY
   BEGIN CATCH
       IF XACT_STATE() <> 0 ROLLBACK;
       THROW;
   END CATCH;
END;
GO

-- 4. Nhập kho theo biến thể, cập nhật giá vốn.
CREATE OR ALTER PROCEDURE dbo.sp_NhapKho_BienThe
   @MaNV INT, @NhaCungCap NVARCHAR(150), @MaBienThe INT,
   @SoLuong INT, @DonGiaNhap DECIMAL(18,2), @MaPNOut INT OUTPUT
AS
BEGIN
   SET NOCOUNT ON;
   SET XACT_ABORT ON;
   SET @MaPNOut = NULL;
   BEGIN TRY
       BEGIN TRAN;
       IF @SoLuong IS NULL OR @SoLuong <= 0
           OR @DonGiaNhap IS NULL OR @DonGiaNhap < 0
           THROW 50021, N'Số lượng hoặc đơn giá nhập sai.', 1;
       IF NULLIF(LTRIM(RTRIM(@NhaCungCap)), N'') IS NULL
           THROW 50023, N'Nhà cung cấp không được trống.', 1;
       IF NOT EXISTS (SELECT 1 FROM dbo.NguoiDung nd
           JOIN dbo.VaiTro vt ON vt.MaVaiTro = nd.MaVaiTro
           WHERE nd.MaND = @MaNV AND nd.TrangThai = 1
             AND vt.MaCode IN ('WAREHOUSE', 'ADMIN'))
           THROW 50024, N'Nhân viên nhập kho không hợp lệ.', 1;
       DECLARE @MaSP INT, @MaPN INT;
       SELECT @MaSP = bt.MaSP
       FROM dbo.BienTheSanPham bt WITH (UPDLOCK, HOLDLOCK)
       JOIN dbo.SanPham sp ON sp.MaSP = bt.MaSP
       JOIN dbo.DanhMuc dm ON dm.MaDM = sp.MaDM
       WHERE bt.MaBienThe = @MaBienThe
         AND bt.TrangThai = 1 AND sp.TrangThai = 1
         AND dm.TrangThai = 1;
       IF @MaSP IS NULL
           THROW 50022, N'Biến thể không tồn tại hoặc không hoạt động.', 1;
       INSERT dbo.PhieuNhap (MaNV, NhaCungCap, TongTien)
       VALUES (@MaNV, @NhaCungCap, @SoLuong * @DonGiaNhap);
       SET @MaPN = CONVERT(INT, SCOPE_IDENTITY());
       INSERT dbo.ChiTietPhieuNhap
           (MaPN, MaBienThe, SoLuong, DonGiaNhap)
       VALUES (@MaPN, @MaBienThe, @SoLuong, @DonGiaNhap);
       UPDATE dbo.BienTheSanPham
       SET SoLuongTon = SoLuongTon + @SoLuong
       WHERE MaBienThe = @MaBienThe;
       UPDATE dbo.SanPham SET GiaVon = @DonGiaNhap
       WHERE MaSP = @MaSP;
       COMMIT;
       SET @MaPNOut = @MaPN;
   END TRY
   BEGIN CATCH
       IF XACT_STATE() <> 0 ROLLBACK;
       SET @MaPNOut = NULL;
       THROW;
   END CATCH;
END;
GO

-- 5. Chuyển CHO_XAC_NHAN -> DANG_GIAO -> DA_GIAO.
CREATE OR ALTER PROCEDURE dbo.sp_CapNhatTrangThaiDonHang
    @MaDH INT, @TrangThaiMoi VARCHAR(20),
    @MaVanDon VARCHAR(50) = NULL
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;
    BEGIN TRY
        BEGIN TRAN;
        DECLARE @Cu VARCHAR(20);
        SELECT @Cu = TrangThai FROM dbo.DonHangOnline
        WITH (UPDLOCK, HOLDLOCK) WHERE MaDH = @MaDH;
        IF @Cu IS NULL
            THROW 50041, N'Không tìm thấy đơn.', 1;
        IF @TrangThaiMoi IS NULL
           OR NOT ((@Cu = 'CHO_XAC_NHAN'
                    AND @TrangThaiMoi = 'DANG_GIAO')
                OR (@Cu = 'DANG_GIAO'
                    AND @TrangThaiMoi = 'DA_GIAO'))
            THROW 50042, N'Chuyển trạng thái không hợp lệ.', 1;
        UPDATE dbo.DonHangOnline
        SET TrangThai = @TrangThaiMoi,
            MaVanDon = COALESCE(
                NULLIF(LTRIM(RTRIM(@MaVanDon)), ''), MaVanDon)
        WHERE MaDH = @MaDH;
        COMMIT;
    END TRY
    BEGIN CATCH
        IF XACT_STATE() <> 0 ROLLBACK;
        THROW;
    END CATCH;
END;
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

SELECT name, type_desc FROM sys.objects
WHERE schema_id = SCHEMA_ID(N'dbo') AND name IN (
    'sp_TaoDonHangOnline', 'sp_SuaDonHang', 'sp_HuyDonHang_HoanKho',
    'sp_NhapKho_BienThe', 'sp_CapNhatTrangThaiDonHang',
    'sp_TaoDonHangOnline_NhieuBienThe'
);
GO
