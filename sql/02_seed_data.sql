/* =============================================================================
   File:        sql/02_seed_data.sql
   Database:    QL_SportShop_Online (SQL Server)
   Tac gia:     TV5 - Nhom SportShop Online
   Mo ta:       Nap du lieu mau cua hang do the thao thuc te VN (11 bang)
                Phuc vu 3 ca test bat buoc:
                  (1) DENY cot nhay cam (GiaVon, LuongCoBan)
                  (2) ROLLBACK khi dat qua ton kho (KM-TA11-TF-42-XANH ton = 2)
                  (3) AuditLog & bao cao Dashboard (du 4 trang thai don hang)
   ============================================================================= */

-- BATCH 1: Chuyen dung database dich
USE QL_SportShop_Online;
GO

-- BATCH 2: Nap du lieu mau theo dung thu tu khoa ngoai (bang cha -> bang con)
SET NOCOUNT ON;

BEGIN TRY
    BEGIN TRAN;

    /* -------------------------------------------------------------------------
       1. VAI TRO (RBAC: ADMIN, SALES, WAREHOUSE)
       ------------------------------------------------------------------------- */
    INSERT INTO VaiTro (MaCode, TenVaiTro)
    VALUES
        ('ADMIN',     N'Quản trị hệ thống'),
        ('SALES',     N'Nhân viên bán hàng Online'),
        ('WAREHOUSE', N'Nhân viên quản lý kho');

    DECLARE @RoleAdmin INT = (SELECT MaVaiTro FROM VaiTro WHERE MaCode = 'ADMIN');
    DECLARE @RoleSales INT = (SELECT MaVaiTro FROM VaiTro WHERE MaCode = 'SALES');
    DECLARE @RoleWh    INT = (SELECT MaVaiTro FROM VaiTro WHERE MaCode = 'WAREHOUSE');

    /* -------------------------------------------------------------------------
       2. NGUOI DUNG (Luu y: cap nhat @MatKhauMau khop voi php/auth/login.php)
       ------------------------------------------------------------------------- */
    DECLARE @MatKhauMau VARCHAR(255) = '123456';

    INSERT INTO NguoiDung (TenDangNhap, MatKhauHash, HoTen, LuongCoBan, MaVaiTro, SqlLoginName, TrangThai)
    VALUES
        ('admin',   @MatKhauMau, N'Nguyễn Hoàng Nam',  28000000, @RoleAdmin, 'login_admin',     1),
        ('sales01', @MatKhauMau, N'Trần Thị Minh Anh', 13500000, @RoleSales, 'login_sales',     1),
        ('sales02', @MatKhauMau, N'Phạm Quốc Bảo',     12000000, @RoleSales, 'login_sales',     1),
        ('wh01',    @MatKhauMau, N'Lê Văn Hùng',       12500000, @RoleWh,    'login_warehouse', 1);

    DECLARE @ND_Admin  INT = (SELECT MaND FROM NguoiDung WHERE TenDangNhap = 'admin');
    DECLARE @ND_Sales1 INT = (SELECT MaND FROM NguoiDung WHERE TenDangNhap = 'sales01');
    DECLARE @ND_Sales2 INT = (SELECT MaND FROM NguoiDung WHERE TenDangNhap = 'sales02');
    DECLARE @ND_Wh     INT = (SELECT MaND FROM NguoiDung WHERE TenDangNhap = 'wh01');

    /* -------------------------------------------------------------------------
       3. DANH MUC (Phu du 3 LoaiNganh: QUAN_AO, GIAY, PHU_KIEN)
       ------------------------------------------------------------------------- */
    INSERT INTO DanhMuc (TenDM, LoaiNganh, TrangThai)
    VALUES
        (N'Áo tập Gym & Chạy bộ',        'QUAN_AO',  1),
        (N'Quần Short thể thao',         'QUAN_AO',  1),
        (N'Giày chạy bộ chính hãng',     'GIAY',     1),
        (N'Giày bóng đá sân cỏ nhân tạo','GIAY',     1),
        (N'Vợt & Phụ kiện Cầu lông',     'PHU_KIEN', 1),
        (N'Balo & Bình nước thể thao',   'PHU_KIEN', 1);

    DECLARE @DM_AoGym    INT = (SELECT MaDM FROM DanhMuc WHERE TenDM = N'Áo tập Gym & Chạy bộ');
    DECLARE @DM_Quan     INT = (SELECT MaDM FROM DanhMuc WHERE TenDM = N'Quần Short thể thao');
    DECLARE @DM_GiayChay INT = (SELECT MaDM FROM DanhMuc WHERE TenDM = N'Giày chạy bộ chính hãng');
    DECLARE @DM_GiayBD   INT = (SELECT MaDM FROM DanhMuc WHERE TenDM = N'Giày bóng đá sân cỏ nhân tạo');
    DECLARE @DM_CauLong  INT = (SELECT MaDM FROM DanhMuc WHERE TenDM = N'Vợt & Phụ kiện Cầu lông');
    DECLARE @DM_PhuKien  INT = (SELECT MaDM FROM DanhMuc WHERE TenDM = N'Balo & Bình nước thể thao');

    /* -------------------------------------------------------------------------
       4. SAN PHAM (Thuong hieu & gia ban le thuc te tai Viet Nam)
       ------------------------------------------------------------------------- */
    INSERT INTO SanPham (MaDM, MaSKU, TenSP, ThuongHieu, GiaVon, GiaBan, TrangThai)
    VALUES
        (@DM_AoGym,    'CM-PROMAX-S1',  N'Áo thun thể thao nam Promax-S1',          N'Coolmate',       115000,  229000, 1),
        (@DM_Quan,     'AD-OWNRUN-01',  N'Quần short chạy bộ Own The Run 7 inch',   N'Adidas',         480000,  850000, 1),
        (@DM_GiayChay, 'NK-PEG-41',     N'Giày chạy bộ Nike Air Zoom Pegasus 41',   N'Nike',          2150000, 3590000, 1),
        (@DM_GiayChay, 'BT-HUNTER-R2',  N'Giày chạy bộ Biti''s Hunter Running 2',   N'Biti''s Hunter',  590000, 1050000, 1),
        (@DM_GiayBD,   'KM-TA11-TF',    N'Giày bóng đá Kamito TA11 Tuấn Anh TF',    N'Kamito',         380000,  690000, 1),
        (@DM_CauLong,  'YN-AX77-PLAY',  N'Vợt cầu lông Yonex Astrox 77 Play',       N'Yonex',          920000, 1450000, 1),
        (@DM_PhuKien,  'DL-BALO-KIP',   N'Túi trống thể thao Kipsta Essential 35L', N'Decathlon',      195000,  349000, 1),
        (@DM_PhuKien,  'LN-BINH-750',   N'Bình nước thể thao Li-Ning 750ml BPA',    N'Li-Ning',         85000,  189000, 1);

    DECLARE @SP_AoCM   INT = (SELECT MaSP FROM SanPham WHERE MaSKU = 'CM-PROMAX-S1');
    DECLARE @SP_QuanAD INT = (SELECT MaSP FROM SanPham WHERE MaSKU = 'AD-OWNRUN-01');
    DECLARE @SP_Peg41  INT = (SELECT MaSP FROM SanPham WHERE MaSKU = 'NK-PEG-41');
    DECLARE @SP_Bitis  INT = (SELECT MaSP FROM SanPham WHERE MaSKU = 'BT-HUNTER-R2');
    DECLARE @SP_Kamito INT = (SELECT MaSP FROM SanPham WHERE MaSKU = 'KM-TA11-TF');
    DECLARE @SP_Yonex  INT = (SELECT MaSP FROM SanPham WHERE MaSKU = 'YN-AX77-PLAY');
    DECLARE @SP_Balo   INT = (SELECT MaSP FROM SanPham WHERE MaSKU = 'DL-BALO-KIP');
    DECLARE @SP_Binh   INT = (SELECT MaSP FROM SanPham WHERE MaSKU = 'LN-BINH-750');

    /* -------------------------------------------------------------------------
       5. BIEN THE SAN PHAM (Dam bao UNIQUE(MaSP, Size, MauSac))
       TEST CASE ROLLBACK: 'KM-TA11-TF-42-XANH' chi con 2 doi -> TV2 dat 3 doi!
       ------------------------------------------------------------------------- */
    INSERT INTO BienTheSanPham (MaSP, SKU_BienThe, Size, MauSac, SoLuongTon, ChenhLechGia, TrangThai)
    VALUES
        -- Ao Coolmate Promax-S1
        (@SP_AoCM,   'CM-PROMAX-M-DEN',     'M',     N'Đen',        35,      0, 1),
        (@SP_AoCM,   'CM-PROMAX-L-XANH',    'L',     N'Xanh navy',  28,      0, 1),
        (@SP_AoCM,   'CM-PROMAX-XL-TRANG',  'XL',    N'Trắng',      15,  10000, 1),
        -- Quan short Adidas
        (@SP_QuanAD, 'AD-OWNRUN-M-DEN',     'M',     N'Đen',        20,      0, 1),
        (@SP_QuanAD, 'AD-OWNRUN-L-XAM',     'L',     N'Xám khói',   14,      0, 1),
        -- Giay Nike Pegasus 41
        (@SP_Peg41,  'NK-PEG41-41-TRANG',   '41',    N'Trắng Volt',  9,      0, 1),
        (@SP_Peg41,  'NK-PEG41-42-DEN',     '42',    N'Đen Carbon',  6, 150000, 1),
        -- Giay Biti's Hunter Running
        (@SP_Bitis,  'BT-HUNTER-40-XAM',    '40',    N'Xám bạc',    16,      0, 1),
        (@SP_Bitis,  'BT-HUNTER-42-DEN',    '42',    N'Đen cam',    11,      0, 1),
        -- Giay bong da Kamito TA11 (Size 42 co tinh de ton = 2 de test ROLLBACK)
        (@SP_Kamito, 'KM-TA11-TF-41-TRANG', '41',    N'Trắng vàng', 12,      0, 1),
        (@SP_Kamito, 'KM-TA11-TF-42-XANH',  '42',    N'Xanh ngọc',   2,  30000, 1), -- <-- TEST ROLLBACK
        -- Vot cau long Yonex
        (@SP_Yonex,  'YN-AX77-4U-DO',       '4U-G5', N'Đỏ đen',     10,      0, 1),
        (@SP_Yonex,  'YN-AX77-4U-XANH',     '4U-G5', N'Xanh dương',  7,      0, 1),
        -- Phu kien
        (@SP_Balo,   'DL-KIPSTA-35L-DEN',   '35L',   N'Đen xám',    22,      0, 1),
        (@SP_Binh,   'LN-BINH-750-DEN',     '750ml', N'Đen nhám',   45,      0, 1);

    DECLARE @BT_AoM      INT = (SELECT MaBienThe FROM BienTheSanPham WHERE SKU_BienThe = 'CM-PROMAX-M-DEN');
    DECLARE @BT_AoL      INT = (SELECT MaBienThe FROM BienTheSanPham WHERE SKU_BienThe = 'CM-PROMAX-L-XANH');
    DECLARE @BT_QuanM    INT = (SELECT MaBienThe FROM BienTheSanPham WHERE SKU_BienThe = 'AD-OWNRUN-M-DEN');
    DECLARE @BT_Peg41    INT = (SELECT MaBienThe FROM BienTheSanPham WHERE SKU_BienThe = 'NK-PEG41-41-TRANG');
    DECLARE @BT_Peg42    INT = (SELECT MaBienThe FROM BienTheSanPham WHERE SKU_BienThe = 'NK-PEG41-42-DEN');
    DECLARE @BT_Bitis42  INT = (SELECT MaBienThe FROM BienTheSanPham WHERE SKU_BienThe = 'BT-HUNTER-42-DEN');
    DECLARE @BT_Kamito41 INT = (SELECT MaBienThe FROM BienTheSanPham WHERE SKU_BienThe = 'KM-TA11-TF-41-TRANG');
    DECLARE @BT_Kamito42 INT = (SELECT MaBienThe FROM BienTheSanPham WHERE SKU_BienThe = 'KM-TA11-TF-42-XANH');
    DECLARE @BT_YonexDo  INT = (SELECT MaBienThe FROM BienTheSanPham WHERE SKU_BienThe = 'YN-AX77-4U-DO');
    DECLARE @BT_Balo     INT = (SELECT MaBienThe FROM BienTheSanPham WHERE SKU_BienThe = 'DL-KIPSTA-35L-DEN');
    DECLARE @BT_Binh     INT = (SELECT MaBienThe FROM BienTheSanPham WHERE SKU_BienThe = 'LN-BINH-750-DEN');

    /* -------------------------------------------------------------------------
       6. KHACH HANG ONLINE
       ------------------------------------------------------------------------- */
    INSERT INTO KhachHang (HoTen, SoDienThoai, DiaChiMacDinh)
    VALUES
        (N'Nguyễn Tuấn Kiệt', '0912345678', N'Số 175 Tây Sơn, Quận Đống Đa, Hà Nội'),
        (N'Lê Thị Thu Hà',    '0987654321', N'Tòa nhà HH2B Linh Đàm, Quận Hoàng Mai, Hà Nội'),
        (N'Đặng Quang Huy',   '0904112233', N'88 Xuân Thủy, Quận Cầu Giấy, Hà Nội'),
        (N'Vũ Ngọc Diệp',     '0978556677', N'210 Nguyễn Trãi, Quận Thanh Xuân, Hà Nội'),
        (N'Trần Minh Đức',    '0936889900', N'45 Lê Lợi, Quận 1, TP. Hồ Chí Minh');

    DECLARE @KH1 INT = (SELECT MaKH FROM KhachHang WHERE SoDienThoai = '0912345678');
    DECLARE @KH2 INT = (SELECT MaKH FROM KhachHang WHERE SoDienThoai = '0987654321');
    DECLARE @KH3 INT = (SELECT MaKH FROM KhachHang WHERE SoDienThoai = '0904112233');
    DECLARE @KH4 INT = (SELECT MaKH FROM KhachHang WHERE SoDienThoai = '0978556677');

    /* -------------------------------------------------------------------------
       7. DON HANG ONLINE & CHI TIET DON HANG (Du 4 trang thai + 1 khach le)
       ------------------------------------------------------------------------- */
    DECLARE @MaDH INT;

    -- Don 1: DA_GIAO (Chuyen khoan)
    INSERT INTO DonHangOnline (MaKH, MaNV_XuLy, NgayDat, DiaChiGiao, PhuongThucTT, PhiShip, MaVanDon, TongTien, TrangThai)
    VALUES (@KH1, @ND_Sales1, DATEADD(DAY, -8, GETDATE()), N'Số 175 Tây Sơn, Quận Đống Đa, Hà Nội', 'CHUYEN_KHOAN', 30000, 'GHTK-8824011', 0, 'DA_GIAO');
    SET @MaDH = SCOPE_IDENTITY();

    INSERT INTO ChiTietDonHang (MaDH, MaBienThe, SoLuong, DonGia)
    VALUES
        (@MaDH, @BT_Peg42, 1, 3740000),
        (@MaDH, @BT_AoM,   2,  229000);

    -- Don 2: DA_GIAO (COD)
    INSERT INTO DonHangOnline (MaKH, MaNV_XuLy, NgayDat, DiaChiGiao, PhuongThucTT, PhiShip, MaVanDon, TongTien, TrangThai)
    VALUES (@KH2, @ND_Sales2, DATEADD(DAY, -4, GETDATE()), N'Tòa nhà HH2B Linh Đàm, Quận Hoàng Mai, Hà Nội', 'COD', 25000, 'GHN-5591022', 0, 'DA_GIAO');
    SET @MaDH = SCOPE_IDENTITY();

    INSERT INTO ChiTietDonHang (MaDH, MaBienThe, SoLuong, DonGia)
    VALUES
        (@MaDH, @BT_Bitis42, 1, 1050000),
        (@MaDH, @BT_QuanM,   1,  850000),
        (@MaDH, @BT_Binh,    1,  189000);

    -- Don 3: DANG_GIAO (COD - de Admin test chuyen sang DA_GIAO)
    INSERT INTO DonHangOnline (MaKH, MaNV_XuLy, NgayDat, DiaChiGiao, PhuongThucTT, PhiShip, MaVanDon, TongTien, TrangThai)
    VALUES (@KH3, @ND_Sales1, DATEADD(DAY, -1, GETDATE()), N'88 Xuân Thủy, Quận Cầu Giấy, Hà Nội', 'COD', 30000, 'VTP-7731904', 0, 'DANG_GIAO');
    SET @MaDH = SCOPE_IDENTITY();

    INSERT INTO ChiTietDonHang (MaDH, MaBienThe, SoLuong, DonGia)
    VALUES
        (@MaDH, @BT_YonexDo, 1, 1450000),
        (@MaDH, @BT_Balo,    1,  349000);

    -- Don 4: CHO_XAC_NHAN (Khach le MaKH = NULL - de test duyet / huy hoan kho)
    INSERT INTO DonHangOnline (MaKH, MaNV_XuLy, NgayDat, DiaChiGiao, PhuongThucTT, PhiShip, MaVanDon, TongTien, TrangThai)
    VALUES (NULL, @ND_Sales2, DATEADD(HOUR, -4, GETDATE()), N'Ngõ 99 Định Công Hạ, Quận Hoàng Mai, Hà Nội', 'COD', 25000, NULL, 0, 'CHO_XAC_NHAN');
    SET @MaDH = SCOPE_IDENTITY();

    INSERT INTO ChiTietDonHang (MaDH, MaBienThe, SoLuong, DonGia)
    VALUES
        (@MaDH, @BT_Kamito41, 1, 690000),
        (@MaDH, @BT_AoL,      2, 229000);

    -- Don 5: DA_HUY (De test chan huy lai don da huy)
    INSERT INTO DonHangOnline (MaKH, MaNV_XuLy, NgayDat, DiaChiGiao, PhuongThucTT, PhiShip, MaVanDon, TongTien, TrangThai)
    VALUES (@KH4, @ND_Admin, DATEADD(DAY, -3, GETDATE()), N'210 Nguyễn Trãi, Quận Thanh Xuân, Hà Nội', 'CHUYEN_KHOAN', 30000, NULL, 0, 'DA_HUY');
    SET @MaDH = SCOPE_IDENTITY();

    INSERT INTO ChiTietDonHang (MaDH, MaBienThe, SoLuong, DonGia)
    VALUES
        (@MaDH, @BT_Peg41, 1, 3590000);

    -- Cap nhat TongTien tu ChiTietDonHang + PhiShip (Murach Ch.7: UPDATE voi subquery)
    UPDATE dh
    SET dh.TongTien = ISNULL(ct.TienHang, 0) + dh.PhiShip
    FROM DonHangOnline dh
    LEFT JOIN (
        SELECT MaDH, SUM(SoLuong * DonGia) AS TienHang
        FROM ChiTietDonHang
        GROUP BY MaDH
    ) ct ON dh.MaDH = ct.MaDH;

    /* -------------------------------------------------------------------------
       8. PHIEU NHAP & CHI TIET PHIEU NHAP (Nha phan phoi thuc te)
       ------------------------------------------------------------------------- */
    DECLARE @MaPN INT;

    INSERT INTO PhieuNhap (MaNV, NhaCungCap, NgayNhap, TongTien)
    VALUES (@ND_Wh, N'Công ty TNHH Phân phối Supersports Việt Nam', DATEADD(DAY, -15, GETDATE()), 0);
    SET @MaPN = SCOPE_IDENTITY();

    INSERT INTO ChiTietPhieuNhap (MaPN, MaBienThe, SoLuong, DonGiaNhap)
    VALUES
        (@MaPN, @BT_Peg41, 10, 2150000),
        (@MaPN, @BT_Peg42,  8, 2200000),
        (@MaPN, @BT_QuanM, 25,  480000);

    INSERT INTO PhieuNhap (MaNV, NhaCungCap, NgayNhap, TongTien)
    VALUES (@ND_Wh, N'Công ty Cổ phần Thể thao Động Lực (Kamito VN)', DATEADD(DAY, -12, GETDATE()), 0);
    SET @MaPN = SCOPE_IDENTITY();

    INSERT INTO ChiTietPhieuNhap (MaPN, MaBienThe, SoLuong, DonGiaNhap)
    VALUES
        (@MaPN, @BT_Kamito41, 15, 380000),
        (@MaPN, @BT_Kamito42,  5, 380000),
        (@MaPN, @BT_AoM,      40, 115000);

    INSERT INTO PhieuNhap (MaNV, NhaCungCap, NgayNhap, TongTien)
    VALUES (@ND_Wh, N'Công ty TNHH Yonex Sunrise Việt Nam', DATEADD(DAY, -10, GETDATE()), 0);
    SET @MaPN = SCOPE_IDENTITY();

    INSERT INTO ChiTietPhieuNhap (MaPN, MaBienThe, SoLuong, DonGiaNhap)
    VALUES
        (@MaPN, @BT_YonexDo, 12, 920000),
        (@MaPN, @BT_Binh,    50,  85000);

    UPDATE pn
    SET pn.TongTien = ISNULL(ct.TienNhap, 0)
    FROM PhieuNhap pn
    LEFT JOIN (
        SELECT MaPN, SUM(SoLuong * DonGiaNhap) AS TienNhap
        FROM ChiTietPhieuNhap
        GROUP BY MaPN
    ) ct ON pn.MaPN = ct.MaPN;

    /* -------------------------------------------------------------------------
       9. AUDIT LOG KHOI TAO
       ------------------------------------------------------------------------- */
    INSERT INTO AuditLog (DoiTuong, HanhDong, GiaTriCu, GiaTriMoi)
    VALUES
        (N'QL_SportShop_Online', 'INSERT', NULL, N'Nạp dữ liệu mẫu cửa hàng đồ thể thao thực tế thành công');

    COMMIT TRAN;
    PRINT N'>>> Nap du lieu mau QL_SportShop_Online thanh cong!';
END TRY
BEGIN CATCH
    IF @@TRANCOUNT > 0 ROLLBACK TRAN;
    PRINT N'>>> Loi khi nap du lieu: ' + ERROR_MESSAGE();
    THROW;
END CATCH;
GO

-- BATCH 3: Dung bien bang (Table Variable - Murach Ch.14) kiem tra so dong 11 bang
DECLARE @KiemTraSeed TABLE (
    TenBang   VARCHAR(50)  NOT NULL,
    SoDong    INT          NOT NULL,
    TrangThai NVARCHAR(30) NOT NULL
);

INSERT INTO @KiemTraSeed (TenBang, SoDong, TrangThai)
SELECT TenBang, SoDong,
       CASE WHEN SoDong > 0 THEN N'Đạt' ELSE N'Trống' END
FROM (
    SELECT 'VaiTro'            AS TenBang, COUNT(*) AS SoDong FROM VaiTro
    UNION ALL SELECT 'NguoiDung',        COUNT(*) FROM NguoiDung
    UNION ALL SELECT 'AuditLog',         COUNT(*) FROM AuditLog
    UNION ALL SELECT 'DanhMuc',          COUNT(*) FROM DanhMuc
    UNION ALL SELECT 'SanPham',          COUNT(*) FROM SanPham
    UNION ALL SELECT 'BienTheSanPham',   COUNT(*) FROM BienTheSanPham
    UNION ALL SELECT 'KhachHang',        COUNT(*) FROM KhachHang
    UNION ALL SELECT 'DonHangOnline',    COUNT(*) FROM DonHangOnline
    UNION ALL SELECT 'ChiTietDonHang',   COUNT(*) FROM ChiTietDonHang
    UNION ALL SELECT 'PhieuNhap',        COUNT(*) FROM PhieuNhap
    UNION ALL SELECT 'ChiTietPhieuNhap', COUNT(*) FROM ChiTietPhieuNhap
) AS ThongKe;

SELECT * FROM @KiemTraSeed;
GO