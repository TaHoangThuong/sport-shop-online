-- Tài khoản web mẫu: admin, sales, warehouse, sales_locked,
-- member01, member02, member03. Dùng giá trị băm riêng cho môi trường demo.
-- sales_locked bị khóa; hai hồ sơ khách chưa đăng ký không đăng nhập được.
-- Bản gộp: 10 danh mục, 40 sản phẩm, 106 biến thể (gồm dữ liệu bổ sung).
-- Chỉ chạy trên CSDL mới sau 01_schema.sql, trước khi cài 03-06.

USE QL_SportShop_Online;
GO
SET ANSI_NULLS ON;
SET QUOTED_IDENTIFIER ON;
SET ANSI_PADDING ON;
SET ANSI_WARNINGS ON;
SET ARITHABORT ON;
SET CONCAT_NULL_YIELDS_NULL ON;
SET NUMERIC_ROUNDABORT OFF;
GO

SET NOCOUNT ON;
SET XACT_ABORT ON;

-- Không chạy lại nếu đã có dữ liệu hoặc đã cài Trigger.
IF EXISTS (SELECT 1 FROM sys.triggers WHERE parent_id IN (
        OBJECT_ID(N'dbo.SanPham'), OBJECT_ID(N'dbo.BienTheSanPham')))
    THROW 52002, N'02 chỉ dùng để nạp mẫu trước khi cài trigger.', 1;

IF EXISTS (SELECT 1 FROM dbo.VaiTro)
    OR EXISTS (SELECT 1 FROM dbo.NguoiDung)
    OR EXISTS (SELECT 1 FROM dbo.DanhMuc)
    OR EXISTS (SELECT 1 FROM dbo.SanPham)
    OR EXISTS (SELECT 1 FROM dbo.BienTheSanPham)
    OR EXISTS (SELECT 1 FROM dbo.KhachHang)
    OR EXISTS (SELECT 1 FROM dbo.DonHangOnline)
    OR EXISTS (SELECT 1 FROM dbo.ChiTietDonHang)
    OR EXISTS (SELECT 1 FROM dbo.PhieuNhap)
    OR EXISTS (SELECT 1 FROM dbo.ChiTietPhieuNhap)
    OR EXISTS (SELECT 1 FROM dbo.AuditLog)
    THROW 52003, N'CSDL không còn trống. Không chèn đè hoặc nhân đôi dữ liệu mẫu.', 1;

-- Chỉ điền trong 02_seed_data.local.sql. Xem hướng dẫn tạo bcrypt ở README.md.
-- Các tài khoản web mẫu dùng chung một mật khẩu để kiểm thử trên máy cá nhân.
DECLARE @HashDemo VARCHAR(255) = 'REPLACE_BCRYPT_HASH';
IF DATALENGTH(@HashDemo) <> 60 OR LEFT(@HashDemo, 4) <> '$2y$'
    THROW 52901, N'Cần điền chuỗi bcrypt do PHP tạo trước khi nạp dữ liệu.', 1;

BEGIN TRY
    BEGIN TRAN;

    -- 1. Ba vai trò nội bộ cố định.
    INSERT dbo.VaiTro (MaCode, TenVaiTro)
    VALUES ('ADMIN', N'Quản trị viên'),
           ('SALES', N'Nhân viên bán hàng'),
           ('WAREHOUSE', N'Nhân viên kho');

    DECLARE @AdminRole INT = (SELECT MaVaiTro FROM dbo.VaiTro WHERE MaCode = 'ADMIN');
    DECLARE @SalesRole INT = (SELECT MaVaiTro FROM dbo.VaiTro WHERE MaCode = 'SALES');
    DECLARE @WarehouseRole INT = (SELECT MaVaiTro FROM dbo.VaiTro WHERE MaCode = 'WAREHOUSE');

    -- 2. Tài khoản mẫu chỉ dùng trên máy thực hành.

    INSERT dbo.NguoiDung
        (TenDangNhap, MatKhauHash, HoTen, LuongCoBan, MaVaiTro, SqlLoginName, TrangThai)
    VALUES
        ('admin', @HashDemo, N'Quản trị SportShop', 15000000, @AdminRole, 'login_admin', 1),
        ('sales', @HashDemo, N'Nhân viên bán hàng mẫu', 8000000, @SalesRole, 'login_sales', 1),
        ('warehouse', @HashDemo, N'Nhân viên kho mẫu', 7500000, @WarehouseRole, 'login_warehouse', 1),
        ('sales_locked', @HashDemo, N'Nhân viên thử khóa tài khoản', 7000000, @SalesRole, 'login_sales', 0);

    DECLARE @NVSales INT = (SELECT MaND FROM dbo.NguoiDung WHERE TenDangNhap = 'sales');
    DECLARE @NVKho INT = (SELECT MaND FROM dbo.NguoiDung WHERE TenDangNhap = 'warehouse');

    -- 3. Danh mục, gồm một danh mục ẩn để kiểm thử View.
    INSERT dbo.DanhMuc (TenDM, TrangThai)
    VALUES (N'Áo thể thao', 1),
           (N'Quần thể thao', 1),
           (N'Giày thể thao', 1),
           (N'Dụng cụ thể thao', 1),
           (N'Phụ kiện thể thao', 1),
           (N'Hàng lưu trữ', 0);

    -- 3b. Bốn danh mục bổ sung.
    INSERT dbo.DanhMuc (TenDM, TrangThai)
    VALUES (N'Đồ bơi', 1),
           (N'Yoga và Pilates', 1),
           (N'Tennis và Pickleball', 1),
           (N'Dã ngoại và leo núi', 1);

    -- 4. Sản phẩm gốc. Đơn vị giá: VND.
    INSERT dbo.SanPham (MaDM, MaSKU, TenSP, GiaVon, GiaBan, TrangThai)
    SELECT dm.MaDM, s.MaSKU, s.TenSP, s.GiaVon, s.GiaBan, s.TrangThai
    FROM (VALUES
        (N'Áo thể thao', 'AO-001', N'Áo chạy bộ thoáng khí', 100000, 199000, 1),
        (N'Áo thể thao', 'AO-002', N'Áo tập gym cổ tròn', 120000, 249000, 1),
        (N'Áo thể thao', 'AO-003', N'Áo khoác thể thao', 220000, 449000, 1),
        (N'Quần thể thao', 'QUAN-001', N'Quần short chạy bộ', 110000, 229000, 1),
        (N'Quần thể thao', 'QUAN-002', N'Quần jogger thể thao', 180000, 359000, 1),
        (N'Giày thể thao', 'GIAY-001', N'Giày chạy bộ cơ bản', 350000, 699000, 1),
        (N'Giày thể thao', 'GIAY-002', N'Giày tập luyện đa năng', 420000, 849000, 1),
        (N'Dụng cụ thể thao', 'DC-001', N'Bóng đá tập luyện', 140000, 299000, 1),
        (N'Dụng cụ thể thao', 'DC-002', N'Vợt cầu lông luyện tập', 230000, 459000, 1),
        (N'Phụ kiện thể thao', 'PK-001', N'Bình nước thể thao 750 ml', 45000, 99000, 1),
        (N'Phụ kiện thể thao', 'PK-002', N'Găng tay tập gym', 65000, 139000, 1),
        (N'Phụ kiện thể thao', 'PK-003', N'Băng cổ tay mẫu cũ', 0, 79000, 0),
        (N'Hàng lưu trữ', 'LT-001', N'Áo thể thao lưu trữ', 0, 129000, 1)
    ) AS s(TenDM, MaSKU, TenSP, GiaVon, GiaBan, TrangThai)
    INNER JOIN dbo.DanhMuc dm ON dm.TenDM = s.TenDM;

    -- 4b. Thêm 27 sản phẩm bổ sung, không thay đổi dữ liệu mẫu gốc.
    INSERT dbo.SanPham (MaDM, MaSKU, TenSP, GiaVon, GiaBan, TrangThai)
    SELECT dm.MaDM, s.MaSKU, s.TenSP, s.GiaVon, s.GiaBan, s.TrangThai
    FROM (VALUES
        (N'Áo thể thao', 'AO-101', N'Áo polo thể thao nam', 115000, 259000, 1),
        (N'Áo thể thao', 'AO-102', N'Áo tank top tập gym', 85000, 189000, 1),
        (N'Áo thể thao', 'AO-103', N'Áo giữ nhiệt dài tay', 145000, 329000, 1),
        (N'Quần thể thao', 'QUAN-101', N'Quần legging tập yoga', 105000, 239000, 1),
        (N'Quần thể thao', 'QUAN-102', N'Quần short cầu lông', 95000, 219000, 1),
        (N'Quần thể thao', 'QUAN-103', N'Quần chạy bộ có túi khóa', 155000, 349000, 1),
        (N'Giày thể thao', 'GIAY-101', N'Giày đi bộ đệm êm', 320000, 649000, 1),
        (N'Giày thể thao', 'GIAY-102', N'Giày cầu lông chống trượt', 435000, 899000, 1),
        (N'Giày thể thao', 'GIAY-103', N'Giày bóng đá sân cỏ nhân tạo', 410000, 859000, 1),
        (N'Dụng cụ thể thao', 'DC-101', N'Bóng rổ tập luyện', 135000, 319000, 1),
        (N'Dụng cụ thể thao', 'DC-102', N'Dây nhảy thể dục điều chỉnh', 45000, 119000, 1),
        (N'Dụng cụ thể thao', 'DC-103', N'Tạ tay bọc cao su', 120000, 249000, 1),
        (N'Phụ kiện thể thao', 'PK-101', N'Túi đựng đồ tập gym', 150000, 339000, 1),
        (N'Phụ kiện thể thao', 'PK-102', N'Tất thể thao thoáng khí', 24000, 59000, 1),
        (N'Phụ kiện thể thao', 'PK-103', N'Bó gối hỗ trợ vận động', 65000, 149000, 1),
        (N'Đồ bơi', 'BOI-101', N'Kính bơi chống mờ', 78000, 179000, 1),
        (N'Đồ bơi', 'BOI-102', N'Mũ bơi silicone', 32000, 79000, 1),
        (N'Đồ bơi', 'BOI-103', N'Quần bơi nam dài gối', 105000, 239000, 1),
        (N'Yoga và Pilates', 'YOGA-101', N'Thảm yoga chống trượt', 145000, 329000, 1),
        (N'Yoga và Pilates', 'YOGA-102', N'Dây kháng lực tập Pilates', 48000, 119000, 1),
        (N'Yoga và Pilates', 'YOGA-103', N'Gạch yoga xốp EVA', 47000, 109000, 1),
        (N'Tennis và Pickleball', 'VOT-101', N'Vợt pickleball tập luyện', 255000, 599000, 1),
        (N'Tennis và Pickleball', 'VOT-102', N'Vợt tennis cho người mới', 420000, 949000, 1),
        (N'Tennis và Pickleball', 'VOT-103', N'Bóng pickleball ngoài trời', 25000, 69000, 1),
        (N'Dã ngoại và leo núi', 'DL-101', N'Ba lô trekking chống nước', 210000, 479000, 1),
        (N'Dã ngoại và leo núi', 'DL-102', N'Gậy trekking điều chỉnh', 130000, 289000, 1),
        (N'Dã ngoại và leo núi', 'DL-103', N'Mũ chống nắng dã ngoại', 65000, 159000, 1)
    ) AS s(TenDM, MaSKU, TenSP, GiaVon, GiaBan, TrangThai)
    JOIN dbo.DanhMuc dm ON dm.TenDM = s.TenDM;

    -- 5. Mỗi biến thể bắt đầu với tồn = 0.
    -- SoLuongNhap chỉ là số lượng lô nhập mẫu, không phải cột của CSDL.
    DECLARE @BienTheMau TABLE (
        STT INT IDENTITY(1,1) PRIMARY KEY,
        MaSKU VARCHAR(40),
        SKU_BienThe VARCHAR(60),
        Size VARCHAR(20),
        MauSac NVARCHAR(50),
        ChenhLechGia DECIMAL(18,2),
        TrangThai BIT,
        SoLuongNhap INT
    );

    INSERT @BienTheMau (MaSKU, SKU_BienThe, Size, MauSac, ChenhLechGia, TrangThai, SoLuongNhap)
    VALUES
        ('AO-001', 'AO-001-M-DEN', 'M', N'Đen', 0, 1, 35),
        ('AO-001', 'AO-001-L-XANH', 'L', N'Xanh navy', 10000, 1, 20),
        ('AO-001', 'AO-001-S-TRANG', 'S', N'Trắng', 0, 1, 0),
        ('AO-002', 'AO-002-M-TRANG', 'M', N'Trắng', 0, 1, 20),
        ('AO-002', 'AO-002-L-DEN', 'L', N'Đen', 0, 1, 25),
        ('AO-003', 'AO-003-M-XAM', 'M', N'Xám', 0, 1, 10),
        ('AO-003', 'AO-003-XL-DEN', 'XL', N'Đen', 20000, 1, 15),
        ('QUAN-001', 'QUAN-001-M-DEN', 'M', N'Đen', 0, 1, 25),
        ('QUAN-001', 'QUAN-001-L-XAM', 'L', N'Xám', -10000, 1, 20),
        ('QUAN-002', 'QUAN-002-M-DEN', 'M', N'Đen', 0, 1, 12),
        ('QUAN-002', 'QUAN-002-L-XANH', 'L', N'Xanh navy', 0, 1, 18),
        ('GIAY-001', 'GIAY-001-39-TRANG', '39', N'Trắng', 0, 1, 15),
        ('GIAY-001', 'GIAY-001-40-DEN', '40', N'Đen', 0, 1, 20),
        ('GIAY-001', 'GIAY-001-41-DEN', '41', N'Đen', 20000, 1, 16),
        ('GIAY-001', 'GIAY-001-42-TRANG', '42', N'Trắng', 0, 1, 1),
        ('GIAY-002', 'GIAY-002-40-XAM', '40', N'Xám', 0, 1, 12),
        ('GIAY-002', 'GIAY-002-42-XAM', '42', N'Xám', 0, 1, 10),
        ('DC-001', 'DC-001-5-TRANG', '5', N'Trắng', 0, 1, 20),
        ('DC-002', 'DC-002-FREE-XANH', 'FREE', N'Xanh', 0, 1, 12),
        ('PK-001', 'PK-001-750-DEN', '750ML', N'Đen', 0, 1, 30),
        ('PK-001', 'PK-001-750-DO', '750ML', N'Đỏ', 5000, 1, 25),
        ('PK-002', 'PK-002-M-DEN', 'M', N'Đen', 0, 1, 20),
        ('PK-002', 'PK-002-L-DEN', 'L', N'Đen', 0, 0, 0),
        ('PK-003', 'PK-003-FREE-XAM', 'FREE', N'Xám', 0, 1, 0),
        ('LT-001', 'LT-001-M-TRANG', 'M', N'Trắng', 0, 1, 0);

    INSERT dbo.BienTheSanPham (MaSP, SKU_BienThe, Size, MauSac, ChenhLechGia, TrangThai)
    SELECT sp.MaSP, m.SKU_BienThe, m.Size, m.MauSac, m.ChenhLechGia, m.TrangThai
    FROM @BienTheMau m
    JOIN dbo.SanPham sp ON sp.MaSKU = m.MaSKU;

    -- 5b. Thêm 81 biến thể. Giữ danh sách mẫu gốc để nhập lịch sử cùng nhau.
    DECLARE @SoBienTheGoc INT = (SELECT COUNT(*) FROM @BienTheMau);

    INSERT @BienTheMau (MaSKU, SKU_BienThe, Size, MauSac, ChenhLechGia, TrangThai, SoLuongNhap)
    VALUES
        ('AO-101', 'AO-101-M-TRANG', 'M', N'Trắng', 0, 1, 18),
        ('AO-101', 'AO-101-L-DEN', 'L', N'Đen', 0, 1, 24),
        ('AO-101', 'AO-101-XL-XANH', 'XL', N'Xanh navy', 10000, 1, 14),
        ('AO-102', 'AO-102-S-XAM', 'S', N'Xám', 0, 1, 20),
        ('AO-102', 'AO-102-M-DEN', 'M', N'Đen', 0, 1, 28),
        ('AO-102', 'AO-102-L-REU', 'L', N'Xanh rêu', 0, 1, 0),
        ('AO-103', 'AO-103-M-DEN', 'M', N'Đen', 0, 1, 16),
        ('AO-103', 'AO-103-L-XAM', 'L', N'Xám', 0, 1, 22),
        ('AO-103', 'AO-103-XL-DEN', 'XL', N'Đen', 20000, 1, 12),
        ('QUAN-101', 'QUAN-101-S-DEN', 'S', N'Đen', 0, 1, 25),
        ('QUAN-101', 'QUAN-101-M-TIM', 'M', N'Tím', 0, 1, 18),
        ('QUAN-101', 'QUAN-101-L-XAM', 'L', N'Xám', 0, 1, 12),
        ('QUAN-102', 'QUAN-102-M-TRANG', 'M', N'Trắng', 0, 1, 20),
        ('QUAN-102', 'QUAN-102-L-DEN', 'L', N'Đen', 0, 1, 25),
        ('QUAN-102', 'QUAN-102-XL-XANH', 'XL', N'Xanh navy', 10000, 1, 0),
        ('QUAN-103', 'QUAN-103-M-DEN', 'M', N'Đen', 0, 1, 12),
        ('QUAN-103', 'QUAN-103-L-XAM', 'L', N'Xám', 0, 1, 18),
        ('QUAN-103', 'QUAN-103-XL-REU', 'XL', N'Xanh rêu', 15000, 1, 10),
        ('GIAY-101', 'GIAY-101-39-TRANG', '39', N'Trắng', 0, 1, 10),
        ('GIAY-101', 'GIAY-101-40-DEN', '40', N'Đen', 0, 1, 16),
        ('GIAY-101', 'GIAY-101-42-XAM', '42', N'Xám', 20000, 1, 12),
        ('GIAY-102', 'GIAY-102-40-TRANG', '40', N'Trắng', 0, 1, 12),
        ('GIAY-102', 'GIAY-102-41-XANH', '41', N'Xanh dương', 0, 1, 15),
        ('GIAY-102', 'GIAY-102-42-DEN', '42', N'Đen', 0, 1, 8),
        ('GIAY-103', 'GIAY-103-39-DEN', '39', N'Đen', 0, 1, 8),
        ('GIAY-103', 'GIAY-103-40-DO', '40', N'Đỏ', 0, 1, 14),
        ('GIAY-103', 'GIAY-103-42-CAM', '42', N'Cam', 25000, 1, 0),
        ('DC-101', 'DC-101-5-CAM', '5', N'Cam', 0, 1, 15),
        ('DC-101', 'DC-101-6-CAM', '6', N'Cam', 20000, 1, 14),
        ('DC-101', 'DC-101-7-NAU', '7', N'Nâu', 40000, 1, 12),
        ('DC-102', 'DC-102-FREE-DEN', 'FREE', N'Đen', 0, 1, 30),
        ('DC-102', 'DC-102-FREE-XANH', 'FREE', N'Xanh dương', 0, 1, 25),
        ('DC-102', 'DC-102-FREE-HONG', 'FREE', N'Hồng', 0, 1, 20),
        ('DC-103', 'DC-103-2KG-XANH', '2KG', N'Xanh dương', 0, 1, 18),
        ('DC-103', 'DC-103-3KG-DEN', '3KG', N'Đen', 60000, 1, 14),
        ('DC-103', 'DC-103-5KG-XAM', '5KG', N'Xám', 140000, 1, 10),
        ('PK-101', 'PK-101-20L-DEN', '20L', N'Đen', 0, 1, 18),
        ('PK-101', 'PK-101-25L-XAM', '25L', N'Xám', 40000, 1, 16),
        ('PK-101', 'PK-101-30L-XANH', '30L', N'Xanh navy', 80000, 1, 10),
        ('PK-102', 'PK-102-M-TRANG', 'M', N'Trắng', 0, 1, 40),
        ('PK-102', 'PK-102-L-DEN', 'L', N'Đen', 0, 1, 35),
        ('PK-102', 'PK-102-XL-XAM', 'XL', N'Xám', 5000, 1, 25),
        ('PK-103', 'PK-103-S-DEN', 'S', N'Đen', 0, 1, 18),
        ('PK-103', 'PK-103-M-XAM', 'M', N'Xám', 0, 1, 26),
        ('PK-103', 'PK-103-L-DEN', 'L', N'Đen', 0, 1, 0),
        ('BOI-101', 'BOI-101-FREE-DEN', 'FREE', N'Đen', 0, 1, 20),
        ('BOI-101', 'BOI-101-FREE-XANH', 'FREE', N'Xanh dương', 0, 1, 18),
        ('BOI-101', 'BOI-101-FREE-TRANG', 'FREE', N'Trắng', 0, 1, 12),
        ('BOI-102', 'BOI-102-FREE-DEN', 'FREE', N'Đen', 0, 1, 30),
        ('BOI-102', 'BOI-102-FREE-HONG', 'FREE', N'Hồng', 0, 1, 25),
        ('BOI-102', 'BOI-102-FREE-XANH', 'FREE', N'Xanh dương', 0, 1, 22),
        ('BOI-103', 'BOI-103-M-DEN', 'M', N'Đen', 0, 1, 15),
        ('BOI-103', 'BOI-103-L-XANH', 'L', N'Xanh navy', 0, 1, 20),
        ('BOI-103', 'BOI-103-XL-DEN', 'XL', N'Đen', 10000, 1, 12),
        ('YOGA-101', 'YOGA-101-6MM-TIM', '6MM', N'Tím', 0, 1, 15),
        ('YOGA-101', 'YOGA-101-8MM-XANH', '8MM', N'Xanh lá', 60000, 1, 12),
        ('YOGA-101', 'YOGA-101-10MM-HONG', '10MM', N'Hồng', 110000, 1, 8),
        ('YOGA-102', 'YOGA-102-NHE-HONG', 'NHE', N'Hồng', 0, 1, 25),
        ('YOGA-102', 'YOGA-102-VUA-XANH', 'VUA', N'Xanh lá', 15000, 1, 20),
        ('YOGA-102', 'YOGA-102-MANH-DEN', 'MANH', N'Đen', 30000, 1, 0),
        ('YOGA-103', 'YOGA-103-FREE-XANH', 'FREE', N'Xanh dương', 0, 1, 25),
        ('YOGA-103', 'YOGA-103-FREE-TIM', 'FREE', N'Tím', 0, 1, 20),
        ('YOGA-103', 'YOGA-103-FREE-HONG', 'FREE', N'Hồng', 0, 1, 18),
        ('VOT-101', 'VOT-101-FREE-DEN', 'FREE', N'Đen', 0, 1, 16),
        ('VOT-101', 'VOT-101-FREE-XANH', 'FREE', N'Xanh dương', 0, 1, 14),
        ('VOT-101', 'VOT-101-FREE-CAM', 'FREE', N'Cam', 30000, 1, 10),
        ('VOT-102', 'VOT-102-L1-TRANG', 'L1', N'Trắng', 0, 1, 8),
        ('VOT-102', 'VOT-102-L2-XANH', 'L2', N'Xanh dương', 0, 1, 12),
        ('VOT-102', 'VOT-102-L3-DEN', 'L3', N'Đen', 30000, 1, 10),
        ('VOT-103', 'VOT-103-1QUA-VANG', '1QUA', N'Vàng', 0, 1, 40),
        ('VOT-103', 'VOT-103-3QUA-VANG', '3QUA', N'Vàng', 110000, 1, 25),
        ('VOT-103', 'VOT-103-6QUA-CAM', '6QUA', N'Cam', 230000, 1, 15),
        ('DL-101', 'DL-101-20L-DEN', '20L', N'Đen', 0, 1, 12),
        ('DL-101', 'DL-101-30L-REU', '30L', N'Xanh rêu', 90000, 1, 10),
        ('DL-101', 'DL-101-40L-XAM', '40L', N'Xám', 170000, 1, 8),
        ('DL-102', 'DL-102-FREE-DEN', 'FREE', N'Đen', 0, 1, 18),
        ('DL-102', 'DL-102-FREE-DO', 'FREE', N'Đỏ', 0, 1, 15),
        ('DL-102', 'DL-102-FREE-XANH', 'FREE', N'Xanh dương', 0, 1, 0),
        ('DL-103', 'DL-103-M-BE', 'M', N'Be', 0, 1, 20),
        ('DL-103', 'DL-103-L-XAM', 'L', N'Xám', 0, 1, 18),
        ('DL-103', 'DL-103-L-REU', 'L', N'Xanh rêu', 0, 1, 16);

    INSERT dbo.BienTheSanPham (MaSP, SKU_BienThe, Size, MauSac, ChenhLechGia, TrangThai)
    SELECT sp.MaSP, m.SKU_BienThe, m.Size, m.MauSac, m.ChenhLechGia, m.TrangThai
    FROM @BienTheMau m
    JOIN dbo.SanPham sp ON sp.MaSKU = m.MaSKU
    WHERE m.STT > @SoBienTheGoc;

    -- 6. Hồ sơ khách hàng; ba Member và hai hồ sơ chưa có tài khoản.
    INSERT dbo.KhachHang (HoTen, SoDienThoai, DiaChiMacDinh, TenDangNhap, MatKhauHash)
    VALUES
        (N'Khách hàng mẫu 01', '0900000001', N'Địa chỉ mẫu 01, Hà Nội', 'member01', @HashDemo),
        (N'Khách hàng mẫu 02', '0900000002', N'Địa chỉ mẫu 02, Hà Nội', 'member02', @HashDemo),
        (N'Khách hàng mẫu 03', '0900000003', N'Địa chỉ mẫu 03, Hà Nội', 'member03', @HashDemo),
        (N'Khách chưa đăng ký 01', '0900000004', NULL, NULL, NULL),
        (N'Khách chưa đăng ký 02', '0900000005', NULL, NULL, NULL);

    -- 7. Nhập các phiếu lịch sử: mỗi phiếu đúng một biến thể.
    -- Vòng lặp dễ theo dõi, lấy mã phiếu vừa tạo bằng SCOPE_IDENTITY.
    DECLARE @i INT = 1;
    DECLARE @n INT = (SELECT COUNT(*) FROM @BienTheMau);
    DECLARE @MaBT INT, @MaPN INT, @SL INT, @GiaNhap DECIMAL(18,2);
    DECLARE @SKU VARCHAR(60), @NgayNhap DATETIME = DATEADD(DAY, -30, GETDATE());
    WHILE @i <= @n
    BEGIN
        SELECT @SKU = SKU_BienThe, @SL = SoLuongNhap
        FROM @BienTheMau WHERE STT = @i;

        IF @SL > 0
        BEGIN
            SELECT @MaBT = bt.MaBienThe, @GiaNhap = sp.GiaVon
            FROM dbo.BienTheSanPham bt
            JOIN dbo.SanPham sp ON sp.MaSP = bt.MaSP
            WHERE bt.SKU_BienThe = @SKU;

            INSERT dbo.PhieuNhap (MaNV, NhaCungCap, NgayNhap, TongTien)
            VALUES (@NVKho, N'Nhà cung cấp mẫu SportShop', @NgayNhap, @SL * @GiaNhap);
            SET @MaPN = CONVERT(INT, SCOPE_IDENTITY());

            INSERT dbo.ChiTietPhieuNhap (MaPN, MaBienThe, SoLuong, DonGiaNhap)
            VALUES (@MaPN, @MaBT, @SL, @GiaNhap);

            UPDATE dbo.BienTheSanPham
            SET SoLuongTon = SoLuongTon + @SL
            WHERE MaBienThe = @MaBT;
        END;
        SET @i += 1;
    END;

    -- 8. Tạo lịch sử các đơn mẫu: đủ bốn trạng thái, một biến thể/đơn.
    -- DA_HUY đã hoàn kho nên không trừ tồn ròng.
    DECLARE @DonMau TABLE (
        STT INT IDENTITY(1,1) PRIMARY KEY,
        TenDangNhap VARCHAR(50), SKU_BienThe VARCHAR(60), SoLuong INT,
        PhiShip DECIMAL(18,2), PhuongThucTT VARCHAR(20),
        TrangThai VARCHAR(20), MaVanDon VARCHAR(50), SoNgayTruoc INT
    );
    INSERT @DonMau (TenDangNhap, SKU_BienThe, SoLuong, PhiShip,
                    PhuongThucTT, TrangThai, MaVanDon, SoNgayTruoc)
    VALUES
        ('member01', 'AO-001-M-DEN', 2, 30000, 'COD', 'CHO_XAC_NHAN', NULL, 0),
        ('member01', 'GIAY-001-40-DEN', 1, 30000, 'CHUYEN_KHOAN', 'DA_GIAO', 'DEMO-001', 12),
        ('member02', 'QUAN-001-L-XAM', 1, 25000, 'COD', 'DANG_GIAO', 'DEMO-002', 2),
        ('member02', 'DC-001-5-TRANG', 2, 30000, 'COD', 'DA_HUY', NULL, 4),
        ('member03', 'PK-001-750-DEN', 3, 25000, 'CHUYEN_KHOAN', 'DA_GIAO', 'DEMO-003', 8),
        ('member01', 'AO-002-L-DEN', 1, 30000, 'COD', 'DA_GIAO', 'DEMO-004', 5),
        ('member03', 'DC-002-FREE-XANH', 1, 30000, 'COD', 'CHO_XAC_NHAN', NULL, 1),
        ('member02', 'GIAY-002-40-XAM', 1, 30000, 'CHUYEN_KHOAN', 'DA_GIAO', 'DEMO-005', 15);

    DECLARE @MaKH INT, @MaDH INT, @GiaBan DECIMAL(18,2);
    DECLARE @PhiShip DECIMAL(18,2), @PTTT VARCHAR(20), @TrangThai VARCHAR(20);
    DECLARE @MaVanDon VARCHAR(50), @NgayDat DATETIME, @DiaChi NVARCHAR(250);
    SET @i = 1;
    SET @n = (SELECT COUNT(*) FROM @DonMau);
    WHILE @i <= @n
    BEGIN
        SELECT @SKU = m.SKU_BienThe, @SL = m.SoLuong,
               @PhiShip = m.PhiShip, @PTTT = m.PhuongThucTT,
               @TrangThai = m.TrangThai, @MaVanDon = m.MaVanDon,
               @NgayDat = DATEADD(DAY, -m.SoNgayTruoc, GETDATE()),
               @MaKH = kh.MaKH, @DiaChi = kh.DiaChiMacDinh
        FROM @DonMau m JOIN dbo.KhachHang kh ON kh.TenDangNhap = m.TenDangNhap
        WHERE m.STT = @i;

        SELECT @MaBT = bt.MaBienThe, @GiaBan = sp.GiaBan + bt.ChenhLechGia
        FROM dbo.BienTheSanPham bt JOIN dbo.SanPham sp ON sp.MaSP = bt.MaSP
        WHERE bt.SKU_BienThe = @SKU;

        INSERT dbo.DonHangOnline
            (MaKH, MaNV_XuLy, NgayDat, DiaChiGiao, PhuongThucTT, PhiShip,
             MaVanDon, TongTien, TrangThai)
        VALUES (@MaKH, @NVSales, @NgayDat, @DiaChi, @PTTT, @PhiShip,
                @MaVanDon, @GiaBan * @SL + @PhiShip, @TrangThai);
        SET @MaDH = CONVERT(INT, SCOPE_IDENTITY());

        INSERT dbo.ChiTietDonHang (MaDH, MaBienThe, SoLuong, DonGia)
        VALUES (@MaDH, @MaBT, @SL, @GiaBan);

        IF @TrangThai <> 'DA_HUY'
            UPDATE dbo.BienTheSanPham
            SET SoLuongTon = SoLuongTon - @SL
            WHERE MaBienThe = @MaBT;
        SET @i += 1;
    END;

    -- 9. Kiểm tra tính nhất quán của dữ liệu lịch sử trước COMMIT.
    IF EXISTS (
        SELECT 1 FROM dbo.BienTheSanPham bt
        OUTER APPLY (
            SELECT SUM(SoLuong) AS SLNhap FROM dbo.ChiTietPhieuNhap WHERE MaBienThe = bt.MaBienThe
        ) n
        OUTER APPLY (
            SELECT SUM(ct.SoLuong) AS SLBan
            FROM dbo.ChiTietDonHang ct JOIN dbo.DonHangOnline dh ON dh.MaDH = ct.MaDH
            WHERE ct.MaBienThe = bt.MaBienThe AND dh.TrangThai <> 'DA_HUY'
        ) b
        WHERE bt.SoLuongTon <> ISNULL(n.SLNhap,0) - ISNULL(b.SLBan,0)
    )
        THROW 52004, N'Tồn kho mẫu không khớp lịch sử nhập/bán.', 1;
    IF EXISTS (
        SELECT 1 FROM dbo.DonHangOnline dh
        JOIN dbo.ChiTietDonHang ct ON ct.MaDH = dh.MaDH
        GROUP BY dh.MaDH, dh.TongTien, dh.PhiShip
        HAVING dh.TongTien <> SUM(ct.SoLuong * ct.DonGia) + dh.PhiShip
    )
        THROW 52005, N'Tổng tiền đơn hàng mẫu không khớp.', 1;
    IF EXISTS (
        SELECT 1 FROM dbo.PhieuNhap pn
        JOIN dbo.ChiTietPhieuNhap ct ON ct.MaPN = pn.MaPN
        GROUP BY pn.MaPN, pn.TongTien
        HAVING pn.TongTien <> SUM(ct.SoLuong * ct.DonGiaNhap)
    )
        THROW 52006, N'Tổng tiền phiếu nhập mẫu không khớp.', 1;
    IF EXISTS (
        SELECT 1 FROM dbo.BienTheSanPham bt JOIN dbo.SanPham sp ON sp.MaSP = bt.MaSP
        WHERE sp.GiaBan + bt.ChenhLechGia < 0
    )
        THROW 52007, N'Giá bán biến thể mẫu bị âm.', 1;

    COMMIT;
    PRINT N'02: Nạp thành công dữ liệu mẫu.';
END TRY
BEGIN CATCH
    IF XACT_STATE() <> 0 ROLLBACK;
    THROW;
END CATCH;
GO

-- Ghi lại MaNV_Online này để đưa vào cấu hình PHP (không dùng mã từ form).
SELECT MaND AS MaNV_Online, TenDangNhap
FROM dbo.NguoiDung WHERE TenDangNhap = 'sales';
SELECT TrangThai, COUNT(*) AS SoDon, SUM(TongTien) AS TongTien
FROM dbo.DonHangOnline GROUP BY TrangThai;
SELECT (SELECT COUNT(*) FROM dbo.DanhMuc) AS SoDanhMuc,
       (SELECT COUNT(*) FROM dbo.SanPham) AS SoSanPham,
       (SELECT COUNT(*) FROM dbo.BienTheSanPham) AS SoBienThe,
       (SELECT COUNT(*) FROM dbo.PhieuNhap) AS SoPhieuNhap,
       (SELECT COUNT(*) FROM dbo.DonHangOnline) AS SoDonHang;
SELECT SKU_BienThe, SoLuongTon FROM dbo.BienTheSanPham ORDER BY MaBienThe;
GO
