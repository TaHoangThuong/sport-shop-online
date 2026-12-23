USE [QL_SportShop_Online];


GO
-- =========================================================================
-- 1. sp_TaoDonHangOnline: Tạo đơn hàng online & trừ tồn kho theo biến thể
--    Dùng BEGIN TRAN, TRY...CATCH, ROLLBACK, UPDLOCK chống bán âm size/màu
-- =========================================================================
CREATE OR ALTER PROCEDURE dbo.sp_TaoDonHangOnline
@MaKH INT=NULL, @MaNV_XuLy INT, @DiaChiGiao NVARCHAR (250), @PhuongThucTT VARCHAR (20)='COD', @PhiShip DECIMAL (18, 2)=0, @MaBienThe INT, @SoLuong INT, @MaDHOut INT OUTPUT
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;
    IF @SoLuong <= 0
        THROW 50001, N'Số lượng đặt mua phải lớn hơn 0.', 1;
    IF @PhiShip < 0
        THROW 50002, N'Phí vận chuyển không được âm.', 1;
    IF @PhuongThucTT NOT IN ('COD', 'CHUYEN_KHOAN')
        THROW 50003, N'Phương thức thanh toán không hợp lệ (chỉ chấp nhận COD hoặc CHUYEN_KHOAN).', 1;
    IF LEN(LTRIM(RTRIM(ISNULL(@DiaChiGiao, N'')))) = 0
        THROW 50006, N'Địa chỉ giao hàng không được để trống.', 1;
    BEGIN TRY
        BEGIN TRANSACTION;
        DECLARE @TonHienTai AS INT;
        DECLARE @GiaBan AS DECIMAL (18, 2);
        DECLARE @ChenhLechGia AS DECIMAL (18, 2);
        DECLARE @DonGia AS DECIMAL (18, 2);
        DECLARE @TongTien AS DECIMAL (18, 2);
        -- Khóa dòng biến thể để chống bán âm tồn kho khi nhiều giao dịch diễn ra đồng thời
        SELECT @TonHienTai = bt.SoLuongTon,
               @GiaBan = sp.GiaBan,
               @ChenhLechGia = ISNULL(bt.ChenhLechGia, 0)
        FROM   dbo.BienTheSanPham AS bt WITH (UPDLOCK, HOLDLOCK)
               INNER JOIN
               dbo.SanPham AS sp
               ON bt.MaSP = sp.MaSP
        WHERE  bt.MaBienThe = @MaBienThe
               AND bt.TrangThai = 1
               AND sp.TrangThai = 1;
        IF @TonHienTai IS NULL
            THROW 50004, N'Biến thể sản phẩm không tồn tại hoặc đã ngừng kinh doanh.', 1;
        IF @TonHienTai < @SoLuong
            THROW 50005, N'Không đủ tồn kho cho size/màu đã chọn! Giao dịch đã được ROLLBACK.', 1;
        SET @DonGia = @GiaBan + @ChenhLechGia;
        SET @TongTien = (@DonGia * @SoLuong) + @PhiShip;
        -- 1. Thêm đơn hàng online
        INSERT  INTO dbo.DonHangOnline (
            MaKH,
            MaNV_XuLy,
            NgayDat,
            DiaChiGiao,
            PhuongThucTT,
            PhiShip,
            TongTien,
            TrangThai
        )
        VALUES                         (@MaKH, @MaNV_XuLy, GETDATE(), @DiaChiGiao, @PhuongThucTT, @PhiShip, @TongTien, 'CHO_XAC_NHAN');
        SET @MaDHOut = CAST (SCOPE_IDENTITY() AS INT);
        -- 2. Thêm chi tiết đơn hàng
        INSERT  INTO dbo.ChiTietDonHang (
            MaDH,
            MaBienThe,
            SoLuong,
            DonGia
        )
        VALUES                          (@MaDHOut, @MaBienThe, @SoLuong, @DonGia);
        -- 3. Trừ tồn kho đúng biến thể (Size/Màu)
        UPDATE dbo.BienTheSanPham
        SET    SoLuongTon = SoLuongTon - @SoLuong
        WHERE  MaBienThe = @MaBienThe;
        COMMIT TRANSACTION;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0
            ROLLBACK;
        DECLARE @ErrMsg AS NVARCHAR (4000) = ERROR_MESSAGE();
        DECLARE @ErrState AS INT = ERROR_STATE();
        IF @ErrState NOT BETWEEN 1 AND 127
            SET @ErrState = 1;
        THROW 50000, @ErrMsg, @ErrState;
    END CATCH
END


GO
-- =========================================================================
-- 2. sp_HuyDonHang_HoanKho: Hủy đơn online & hoàn lại tồn kho theo biến thể
-- =========================================================================
CREATE OR ALTER PROCEDURE dbo.sp_HuyDonHang_HoanKho
@MaDH INT
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;
    BEGIN TRY
        BEGIN TRANSACTION;
        DECLARE @TrangThaiHienTai AS VARCHAR (20);
        -- Khóa dòng đơn hàng để tránh 2 nhân viên hủy trùng 1 đơn (hoàn kho 2 lần)
        SELECT @TrangThaiHienTai = TrangThai
        FROM   dbo.DonHangOnline WITH (UPDLOCK, HOLDLOCK)
        WHERE  MaDH = @MaDH;
        IF @TrangThaiHienTai IS NULL
            THROW 50011, N'Đơn hàng không tồn tại.', 1;
        IF @TrangThaiHienTai = 'DA_HUY'
            THROW 50012, N'Đơn hàng này đã bị hủy trước đó.', 1;
        IF @TrangThaiHienTai = 'DA_GIAO'
            THROW 50013, N'Không thể hủy đơn hàng đã giao thành công.', 1;
        -- 1. Hoàn lại tồn kho cho toàn bộ biến thể trong đơn hàng
        UPDATE bt
        SET    bt.SoLuongTon = bt.SoLuongTon + ct.SoLuong
        FROM   dbo.BienTheSanPham AS bt
               INNER JOIN
               dbo.ChiTietDonHang AS ct
               ON bt.MaBienThe = ct.MaBienThe
        WHERE  ct.MaDH = @MaDH;
        -- 2. Cập nhật trạng thái đơn hàng thành DA_HUY
        UPDATE dbo.DonHangOnline
        SET    TrangThai = 'DA_HUY'
        WHERE  MaDH = @MaDH;
        COMMIT TRANSACTION;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0
            ROLLBACK;
        DECLARE @ErrMsg AS NVARCHAR (4000) = ERROR_MESSAGE();
        DECLARE @ErrState AS INT = ERROR_STATE();
        IF @ErrState NOT BETWEEN 1 AND 127
            SET @ErrState = 1;
        THROW 50010, @ErrMsg, @ErrState;
    END CATCH
END


GO
-- =========================================================================
-- 3. sp_NhapKho_BienThe: Nhập kho theo biến thể (gọi từ import.php của TV4)
-- =========================================================================
CREATE OR ALTER PROCEDURE dbo.sp_NhapKho_BienThe
@MaNV INT, @NhaCungCap NVARCHAR (150), @MaBienThe INT, @SoLuong INT, @DonGiaNhap DECIMAL (18, 2), @MaPNOut INT OUTPUT
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;
    IF @SoLuong <= 0
       OR @DonGiaNhap < 0
        THROW 50021, N'Số lượng nhập phải > 0 và đơn giá nhập không được âm.', 1;
    BEGIN TRY
        BEGIN TRANSACTION;
        DECLARE @MaSP AS INT;
        SELECT @MaSP = MaSP
        FROM   dbo.BienTheSanPham WITH (UPDLOCK, HOLDLOCK)
        WHERE  MaBienThe = @MaBienThe;
        IF @MaSP IS NULL
            THROW 50022, N'Biến thể sản phẩm không tồn tại.', 1;
        DECLARE @TongTien AS DECIMAL (18, 2) = @DonGiaNhap * @SoLuong;
        -- 1. Tạo phiếu nhập kho
        INSERT  INTO dbo.PhieuNhap (
            MaNV,
            NhaCungCap,
            NgayNhap,
            TongTien
        )
        VALUES                     (@MaNV, @NhaCungCap, GETDATE(), @TongTien);
        SET @MaPNOut = CAST (SCOPE_IDENTITY() AS INT);
        -- 2. Thêm chi tiết phiếu nhập theo biến thể
        INSERT  INTO dbo.ChiTietPhieuNhap (
            MaPN,
            MaBienThe,
            SoLuong,
            DonGiaNhap
        )
        VALUES                            (@MaPNOut, @MaBienThe, @SoLuong, @DonGiaNhap);
        -- 3. Cộng tồn kho biến thể & cập nhật giá vốn cho sản phẩm gốc
        UPDATE dbo.BienTheSanPham
        SET    SoLuongTon = SoLuongTon + @SoLuong
        WHERE  MaBienThe = @MaBienThe;
        UPDATE dbo.SanPham
        SET    GiaVon = @DonGiaNhap
        WHERE  MaSP = @MaSP;
        COMMIT TRANSACTION;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0
            ROLLBACK;
        DECLARE @ErrMsg AS NVARCHAR (4000) = ERROR_MESSAGE();
        DECLARE @ErrState AS INT = ERROR_STATE();
        IF @ErrState NOT BETWEEN 1 AND 127
            SET @ErrState = 1;
        THROW 50020, @ErrMsg, @ErrState;
    END CATCH
END