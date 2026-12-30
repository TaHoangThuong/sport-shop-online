-- Bốn View và một scalar Function.

USE QL_SportShop_Online;
GO
SET ANSI_NULLS ON;
SET QUOTED_IDENTIFIER ON;
GO

-- 1. Danh mục công khai: không lộ giá vốn.
CREATE OR ALTER VIEW dbo.vw_SanPham_CongKhai
AS
SELECT sp.MaSP, sp.MaSKU, sp.TenSP,
      dm.MaDM, dm.TenDM,
      bt.MaBienThe, bt.SKU_BienThe, bt.Size, bt.MauSac,
      bt.SoLuongTon,
      sp.GiaBan + ISNULL(bt.ChenhLechGia, 0) AS GiaBanHienThi
FROM dbo.SanPham AS sp
JOIN dbo.DanhMuc AS dm ON dm.MaDM = sp.MaDM
JOIN dbo.BienTheSanPham AS bt ON bt.MaSP = sp.MaSP
WHERE sp.TrangThai = 1
 AND dm.TrangThai = 1
 AND bt.TrangThai = 1;
GO

-- 2. Doanh thu theo đơn đã giao (DA_GIAO).
CREATE OR ALTER VIEW dbo.vw_DoanhThu_DonOnline
AS
SELECT dh.MaDH, dh.NgayDat, dh.MaKH, dh.MaNV_XuLy,
      COUNT(ct.MaBienThe) AS SoMatHang,
      ISNULL(SUM(ct.SoLuong), 0) AS TongSoLuong,
      CAST(ISNULL(SUM(ct.SoLuong * ct.DonGia), 0)
           AS DECIMAL(18,2)) AS DoanhThuSanPham,
      dh.PhiShip, dh.TongTien AS TongThanhToan
FROM dbo.DonHangOnline AS dh
LEFT JOIN dbo.ChiTietDonHang AS ct ON ct.MaDH = dh.MaDH
WHERE dh.TrangThai = 'DA_GIAO'
GROUP BY dh.MaDH, dh.NgayDat, dh.MaKH, dh.MaNV_XuLy,
        dh.PhiShip, dh.TongTien;
GO

-- 3. Kiểm tra còn đủ tồn theo biến thể (BIT 0/1).
CREATE OR ALTER FUNCTION dbo.fn_KiemTraTonBienThe
(
   @MaBienThe INT,
   @SoLuongCan INT
)
RETURNS BIT
AS
BEGIN
   IF @MaBienThe IS NULL OR @SoLuongCan IS NULL
      OR @SoLuongCan <= 0 RETURN 0;
   IF EXISTS (
       SELECT 1 FROM dbo.BienTheSanPham bt
       JOIN dbo.SanPham sp ON sp.MaSP = bt.MaSP
       JOIN dbo.DanhMuc dm ON dm.MaDM = sp.MaDM
       WHERE bt.MaBienThe = @MaBienThe AND bt.TrangThai = 1
         AND sp.TrangThai = 1 AND dm.TrangThai = 1
         AND bt.SoLuongTon >= @SoLuongCan
   ) RETURN 1;
   RETURN 0;
END;
GO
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

-- Đối chiếu đối tượng sau triển khai.
SELECT name, type_desc FROM sys.objects
WHERE schema_id = SCHEMA_ID(N'dbo') AND name IN (
    'vw_SanPham_CongKhai', 'vw_DoanhThu_DonOnline', 'fn_KiemTraTonBienThe',
    'vw_KhachHang_ThanhVien', 'vw_TonKho_QuanLy'
);
GO
