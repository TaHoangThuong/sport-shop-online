USE master;
GO

IF DB_ID(N'QL_SportShop_Online') IS NULL
    EXEC (N'CREATE DATABASE [QL_SportShop_Online]');
GO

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

IF EXISTS (
    SELECT 1 FROM sys.tables t
    INNER JOIN sys.schemas s ON s.schema_id = t.schema_id
    WHERE s.name = N'dbo' AND t.name IN (
        N'VaiTro', N'NguoiDung', N'DanhMuc', N'SanPham', N'BienTheSanPham',
        N'KhachHang', N'DonHangOnline', N'ChiTietDonHang', N'PhieuNhap',
        N'ChiTietPhieuNhap', N'AuditLog'
    )
)
    THROW 52001, N'CSDL đã có bảng của dự án. Hãy dùng CSDL mới; không chạy lại 01.', 1;

BEGIN TRY
    BEGIN TRAN;

    -- 1. Vai trò nội bộ (không lưu Guest/Member/Auth ở đây).
    CREATE TABLE dbo.VaiTro (
        MaVaiTro INT IDENTITY(1,1) CONSTRAINT PK_VaiTro PRIMARY KEY,
        MaCode VARCHAR(20) NOT NULL CONSTRAINT UQ_VaiTro_MaCode UNIQUE,
        TenVaiTro NVARCHAR(100) NOT NULL CONSTRAINT UQ_VaiTro_TenVaiTro UNIQUE
    );

    -- 2. Tài khoản nhân viên.
    CREATE TABLE dbo.NguoiDung (
        MaND INT IDENTITY(1,1) CONSTRAINT PK_NguoiDung PRIMARY KEY,
        TenDangNhap VARCHAR(50) NOT NULL CONSTRAINT UQ_NguoiDung_TenDangNhap UNIQUE,
        MatKhauHash VARCHAR(255) NOT NULL,
        HoTen NVARCHAR(120) NOT NULL,
        LuongCoBan DECIMAL(18,2) NOT NULL CONSTRAINT DF_NguoiDung_Luong DEFAULT 0,
        MaVaiTro INT NOT NULL,
        SqlLoginName SYSNAME NULL,
        TrangThai BIT NOT NULL CONSTRAINT DF_NguoiDung_TrangThai DEFAULT 1,
        CONSTRAINT CK_NguoiDung_Luong CHECK (LuongCoBan >= 0),
        CONSTRAINT FK_NguoiDung_VaiTro FOREIGN KEY (MaVaiTro) REFERENCES dbo.VaiTro(MaVaiTro)
    );

    -- 3. Danh mục.
    CREATE TABLE dbo.DanhMuc (
        MaDM INT IDENTITY(1,1) CONSTRAINT PK_DanhMuc PRIMARY KEY,
        TenDM NVARCHAR(120) NOT NULL CONSTRAINT UQ_DanhMuc_TenDM UNIQUE,
        TrangThai BIT NOT NULL CONSTRAINT DF_DanhMuc_TrangThai DEFAULT 1
    );

    -- 4. Sản phẩm gốc.
    CREATE TABLE dbo.SanPham (
        MaSP INT IDENTITY(1,1) CONSTRAINT PK_SanPham PRIMARY KEY,
        MaDM INT NOT NULL,
        MaSKU VARCHAR(40) NOT NULL CONSTRAINT UQ_SanPham_MaSKU UNIQUE,
        TenSP NVARCHAR(180) NOT NULL,
        GiaVon DECIMAL(18,2) NOT NULL CONSTRAINT DF_SanPham_GiaVon DEFAULT 0,
        GiaBan DECIMAL(18,2) NOT NULL CONSTRAINT DF_SanPham_GiaBan DEFAULT 0,
        TrangThai BIT NOT NULL CONSTRAINT DF_SanPham_TrangThai DEFAULT 1,
        CONSTRAINT CK_SanPham_GiaVon CHECK (GiaVon >= 0),
        CONSTRAINT CK_SanPham_GiaBan CHECK (GiaBan >= 0),
        CONSTRAINT FK_SanPham_DanhMuc FOREIGN KEY (MaDM) REFERENCES dbo.DanhMuc(MaDM)
    );

    -- 5. Biến thể size/màu, quản lý tồn kho theo SKU.
    CREATE TABLE dbo.BienTheSanPham (
        MaBienThe INT IDENTITY(1,1) CONSTRAINT PK_BienTheSanPham PRIMARY KEY,
        MaSP INT NOT NULL,
        SKU_BienThe VARCHAR(60) NOT NULL CONSTRAINT UQ_BienTheSanPham_SKU UNIQUE,
        Size VARCHAR(20) NOT NULL,
        MauSac NVARCHAR(50) NOT NULL,
        ChenhLechGia DECIMAL(18,2) NOT NULL CONSTRAINT DF_BienThe_ChenhLechGia DEFAULT 0,
        SoLuongTon INT NOT NULL CONSTRAINT DF_BienThe_SoLuongTon DEFAULT 0,
        TrangThai BIT NOT NULL CONSTRAINT DF_BienThe_TrangThai DEFAULT 1,
        CONSTRAINT CK_BienThe_SoLuongTon CHECK (SoLuongTon >= 0),
        CONSTRAINT FK_BienThe_SanPham FOREIGN KEY (MaSP) REFERENCES dbo.SanPham(MaSP)
    );

    -- 6. Khách hàng; tài khoản thành viên là tùy chọn.
    CREATE TABLE dbo.KhachHang (
        MaKH INT IDENTITY(1,1) CONSTRAINT PK_KhachHang PRIMARY KEY,
        HoTen NVARCHAR(120) NOT NULL,
        SoDienThoai VARCHAR(20) NOT NULL,
        DiaChiMacDinh NVARCHAR(250) NULL,
        TenDangNhap VARCHAR(50) NULL,
        MatKhauHash VARCHAR(255) NULL
    );
    -- UNIQUE có lọc: cho phép nhiều hồ sơ chưa đăng ký (NULL).
    CREATE UNIQUE INDEX UX_KhachHang_TenDangNhap ON dbo.KhachHang(TenDangNhap)
        WHERE TenDangNhap IS NOT NULL;

    -- 7. Đơn hàng online.
    CREATE TABLE dbo.DonHangOnline (
        MaDH INT IDENTITY(1,1) CONSTRAINT PK_DonHangOnline PRIMARY KEY,
        MaKH INT NOT NULL,
        MaNV_XuLy INT NOT NULL,
        NgayDat DATETIME NOT NULL CONSTRAINT DF_DonHang_NgayDat DEFAULT GETDATE(),
        DiaChiGiao NVARCHAR(250) NOT NULL,
        PhuongThucTT VARCHAR(20) NOT NULL CONSTRAINT DF_DonHang_PhuongThucTT DEFAULT 'COD',
        PhiShip DECIMAL(18,2) NOT NULL CONSTRAINT DF_DonHang_PhiShip DEFAULT 0,
        MaVanDon VARCHAR(50) NULL,
        TongTien DECIMAL(18,2) NOT NULL CONSTRAINT DF_DonHang_TongTien DEFAULT 0,
        TrangThai VARCHAR(20) NOT NULL CONSTRAINT DF_DonHang_TrangThai DEFAULT 'CHO_XAC_NHAN',
        CONSTRAINT FK_DonHang_KhachHang FOREIGN KEY (MaKH) REFERENCES dbo.KhachHang(MaKH),
        CONSTRAINT FK_DonHang_NguoiDung FOREIGN KEY (MaNV_XuLy) REFERENCES dbo.NguoiDung(MaND),
        CONSTRAINT CK_DonHang_PhuongThucTT CHECK (PhuongThucTT IN ('COD', 'CHUYEN_KHOAN')),
        CONSTRAINT CK_DonHang_PhiShip CHECK (PhiShip >= 0),
        CONSTRAINT CK_DonHang_TongTien CHECK (TongTien >= 0),
        CONSTRAINT CK_DonHang_TrangThai CHECK (TrangThai IN ('CHO_XAC_NHAN', 'DANG_GIAO', 'DA_GIAO', 'DA_HUY'))
    );

    -- 8. Chi tiết đơn hàng; khóa chính kép.
    CREATE TABLE dbo.ChiTietDonHang (
        MaDH INT NOT NULL,
        MaBienThe INT NOT NULL,
        SoLuong INT NOT NULL,
        DonGia DECIMAL(18,2) NOT NULL,
        CONSTRAINT PK_ChiTietDonHang PRIMARY KEY (MaDH, MaBienThe),
        CONSTRAINT FK_CTDH_DonHang FOREIGN KEY (MaDH) REFERENCES dbo.DonHangOnline(MaDH),
        CONSTRAINT FK_CTDH_BienThe FOREIGN KEY (MaBienThe) REFERENCES dbo.BienTheSanPham(MaBienThe),
        CONSTRAINT CK_CTDH_SoLuong CHECK (SoLuong > 0),
        CONSTRAINT CK_CTDH_DonGia CHECK (DonGia >= 0)
    );

    -- 9. Phiếu nhập kho.
    CREATE TABLE dbo.PhieuNhap (
        MaPN INT IDENTITY(1,1) CONSTRAINT PK_PhieuNhap PRIMARY KEY,
        MaNV INT NOT NULL,
        NhaCungCap NVARCHAR(150) NOT NULL,
        NgayNhap DATETIME NOT NULL CONSTRAINT DF_PhieuNhap_NgayNhap DEFAULT GETDATE(),
        TongTien DECIMAL(18,2) NOT NULL CONSTRAINT DF_PhieuNhap_TongTien DEFAULT 0,
        CONSTRAINT FK_PhieuNhap_NguoiDung FOREIGN KEY (MaNV) REFERENCES dbo.NguoiDung(MaND),
        CONSTRAINT CK_PhieuNhap_TongTien CHECK (TongTien >= 0)
    );

    -- 10. Chi tiết phiếu nhập; khóa chính kép.
    CREATE TABLE dbo.ChiTietPhieuNhap (
        MaPN INT NOT NULL,
        MaBienThe INT NOT NULL,
        SoLuong INT NOT NULL,
        DonGiaNhap DECIMAL(18,2) NOT NULL,
        CONSTRAINT PK_ChiTietPhieuNhap PRIMARY KEY (MaPN, MaBienThe),
        CONSTRAINT FK_CTPN_PhieuNhap FOREIGN KEY (MaPN) REFERENCES dbo.PhieuNhap(MaPN),
        CONSTRAINT FK_CTPN_BienThe FOREIGN KEY (MaBienThe) REFERENCES dbo.BienTheSanPham(MaBienThe),
        CONSTRAINT CK_CTPN_SoLuong CHECK (SoLuong > 0),
        CONSTRAINT CK_CTPN_DonGiaNhap CHECK (DonGiaNhap >= 0)
    );

    -- 11. Nhật ký độc lập với các bảng nghiệp vụ.
    CREATE TABLE dbo.AuditLog (
        MaLog BIGINT IDENTITY(1,1) CONSTRAINT PK_AuditLog PRIMARY KEY,
        ThoiGian DATETIME NOT NULL CONSTRAINT DF_AuditLog_ThoiGian DEFAULT GETDATE(),
        SqlUser SYSNAME NOT NULL CONSTRAINT DF_AuditLog_SqlUser DEFAULT SUSER_SNAME(),
        DoiTuong NVARCHAR(120) NOT NULL,
        HanhDong VARCHAR(30) NOT NULL,
        GiaTriCu NVARCHAR(MAX) NULL,
        GiaTriMoi NVARCHAR(MAX) NULL
    );

    COMMIT;
    PRINT N'01: Đã tạo đủ 11 bảng theo 225.docx.';
END TRY
BEGIN CATCH
    IF XACT_STATE() <> 0 ROLLBACK;
    THROW;
END CATCH;
GO

-- Đối chiếu tên bảng sau khi tạo.
SELECT name AS TenBang
FROM sys.tables
WHERE schema_id = SCHEMA_ID(N'dbo')
ORDER BY name;
GO
