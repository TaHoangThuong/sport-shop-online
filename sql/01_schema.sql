
-- De tai: Quan ly He thong ban do the thao Online (11 bang)
CREATE DATABASE QL_SportShop_Online;
GO
USE QL_SportShop_Online;
GO

-- 1. Vai tro phan quyen (RBAC: ADMIN, SALES, WAREHOUSE)
CREATE TABLE VaiTro (
    MaVaiTro    INT IDENTITY(1,1) PRIMARY KEY,
    MaCode      VARCHAR(20)   NOT NULL UNIQUE,
    TenVaiTro   NVARCHAR(100) NOT NULL UNIQUE
);

-- 2. Nguoi dung (co LuongCoBan de test DENY cot nhay cam)
CREATE TABLE NguoiDung (
    MaND         INT IDENTITY(1,1) PRIMARY KEY,
    TenDangNhap  VARCHAR(50)   NOT NULL UNIQUE,
    MatKhauHash  VARCHAR(255)  NOT NULL,
    HoTen        NVARCHAR(120) NOT NULL,
    LuongCoBan   DECIMAL(18,2) NOT NULL DEFAULT 0 CHECK (LuongCoBan >= 0),
    MaVaiTro     INT           NOT NULL REFERENCES VaiTro(MaVaiTro),
    SqlLoginName SYSNAME       NULL,
    TrangThai    BIT           NOT NULL DEFAULT 1
);

-- 3. Nhat ky kiem toan (Trigger & bao mat ghi vao day, khong gan FK cung)
CREATE TABLE AuditLog (
    MaLog       BIGINT IDENTITY(1,1) PRIMARY KEY,
    ThoiGian    DATETIME       NOT NULL DEFAULT GETDATE(),
    SqlUser     SYSNAME        NOT NULL DEFAULT SUSER_SNAME(),
    DoiTuong    NVARCHAR(120)  NOT NULL,
    HanhDong    VARCHAR(30)    NOT NULL,
    GiaTriCu    NVARCHAR(MAX)  NULL,
    GiaTriMoi   NVARCHAR(MAX)  NULL
);

-- 4. Danh muc san pham the thao
CREATE TABLE DanhMuc (
    MaDM        INT IDENTITY(1,1) PRIMARY KEY,
    TenDM       NVARCHAR(120) NOT NULL UNIQUE,
    LoaiNganh   VARCHAR(20)   NOT NULL DEFAULT 'QUAN_AO'
                CHECK (LoaiNganh IN ('QUAN_AO', 'GIAY', 'PHU_KIEN')),
    TrangThai   BIT           NOT NULL DEFAULT 1
);

-- 5. San pham (co GiaVon de an qua View / chan bang DENY)
CREATE TABLE SanPham (
    MaSP        INT IDENTITY(1,1) PRIMARY KEY,
    MaDM        INT           NOT NULL REFERENCES DanhMuc(MaDM),
    MaSKU       VARCHAR(40)   NOT NULL UNIQUE,
    TenSP       NVARCHAR(180) NOT NULL,
    ThuongHieu  NVARCHAR(80)  NOT NULL DEFAULT N'Generic',
    GiaVon      DECIMAL(18,2) NOT NULL DEFAULT 0 CHECK (GiaVon >= 0),
    GiaBan      DECIMAL(18,2) NOT NULL DEFAULT 0 CHECK (GiaBan >= 0),
    TrangThai   BIT           NOT NULL DEFAULT 1
);

-- 6. Bien the san pham (quan ly ton kho theo Size & MauSac)
CREATE TABLE BienTheSanPham (
    MaBienThe     INT IDENTITY(1,1) PRIMARY KEY,
    MaSP          INT           NOT NULL REFERENCES SanPham(MaSP),
    SKU_BienThe   VARCHAR(60)   NOT NULL UNIQUE,
    Size          VARCHAR(20)   NOT NULL,
    MauSac        NVARCHAR(50)  NOT NULL,
    SoLuongTon    INT           NOT NULL DEFAULT 0 CHECK (SoLuongTon >= 0),
    ChenhLechGia  DECIMAL(18,2) NOT NULL DEFAULT 0,
    TrangThai     BIT           NOT NULL DEFAULT 1,
    CONSTRAINT UQ_BienThe_SP_Size_Mau UNIQUE (MaSP, Size, MauSac)
);

-- 7. Khach hang online
CREATE TABLE KhachHang (
    MaKH          INT IDENTITY(1,1) PRIMARY KEY,
    HoTen         NVARCHAR(120) NOT NULL,
    SoDienThoai   VARCHAR(20)   NOT NULL,
    DiaChiMacDinh NVARCHAR(250) NULL
);

-- 8. Don hang online (luu dia chi giao, thanh toan, van don & trang thai)
CREATE TABLE DonHangOnline (
    MaDH          INT IDENTITY(1,1) PRIMARY KEY,
    MaKH          INT           NULL REFERENCES KhachHang(MaKH),
    MaNV_XuLy     INT           NOT NULL REFERENCES NguoiDung(MaND),
    NgayDat       DATETIME      NOT NULL DEFAULT GETDATE(),
    DiaChiGiao    NVARCHAR(250) NOT NULL,
    PhuongThucTT  VARCHAR(20)   NOT NULL DEFAULT 'COD'
                  CHECK (PhuongThucTT IN ('COD', 'CHUYEN_KHOAN')),
    PhiShip       DECIMAL(18,2) NOT NULL DEFAULT 0 CHECK (PhiShip >= 0),
    MaVanDon      VARCHAR(50)   NULL,
    TongTien      DECIMAL(18,2) NOT NULL DEFAULT 0 CHECK (TongTien >= 0),
    TrangThai     VARCHAR(20)   NOT NULL DEFAULT 'CHO_XAC_NHAN'
                  CHECK (TrangThai IN ('CHO_XAC_NHAN', 'DANG_GIAO', 'DA_GIAO', 'DA_HUY'))
);

-- 9. Chi tiet don hang (khoa kep tranh trung 1 bien the trong cung don)
CREATE TABLE ChiTietDonHang (
    MaDH        INT           NOT NULL REFERENCES DonHangOnline(MaDH),
    MaBienThe   INT           NOT NULL REFERENCES BienTheSanPham(MaBienThe),
    SoLuong     INT           NOT NULL CHECK (SoLuong > 0),
    DonGia      DECIMAL(18,2) NOT NULL CHECK (DonGia >= 0),
    PRIMARY KEY (MaDH, MaBienThe)
);

-- 10. Phieu nhap kho
CREATE TABLE PhieuNhap (
    MaPN        INT IDENTITY(1,1) PRIMARY KEY,
    MaNV        INT           NOT NULL REFERENCES NguoiDung(MaND),
    NhaCungCap  NVARCHAR(150) NOT NULL,
    NgayNhap    DATETIME      NOT NULL DEFAULT GETDATE(),
    TongTien    DECIMAL(18,2) NOT NULL DEFAULT 0 CHECK (TongTien >= 0)
);

-- 11. Chi tiet phieu nhap (nhap theo tung bien the Size/MauSac)
CREATE TABLE ChiTietPhieuNhap (
    MaPN        INT           NOT NULL REFERENCES PhieuNhap(MaPN),
    MaBienThe   INT           NOT NULL REFERENCES BienTheSanPham(MaBienThe),
    SoLuong     INT           NOT NULL CHECK (SoLuong > 0),
    DonGiaNhap  DECIMAL(18,2) NOT NULL CHECK (DonGiaNhap >= 0),
    PRIMARY KEY (MaPN, MaBienThe)
);