
/*
    DE TAI: HE THONG QUAN LY BAN DO THE THAO ONLINE

    THANH VIEN 3:
    VIEWS VA FUNCTIONS

    Noi dung:
    1. vw_SanPham_CongKhai
    2. vw_DoanhThu_DonOnline
    3. fn_KiemTraTonBienThe
    4. fn_TinhTongTienDon
*/

USE QL_SportShop_Online;
GO

/*
    VIEW 1: vw_SanPham_CongKhai

    Muc dich:
    Hien thi thong tin san pham cho khach hang.
    Khong hien thi GiaVon.
*/

CREATE OR ALTER VIEW dbo.vw_SanPham_CongKhai
AS
SELECT
    sp.MaSP,
    sp.MaSKU,
    sp.TenSP,
    sp.ThuongHieu,

    dm.MaDM,
    dm.TenDM,
    dm.LoaiNganh,

    bt.MaBienThe,
    bt.SKU_BienThe,
    bt.Size,
    bt.MauSac,
    bt.SoLuongTon,

    sp.GiaBan + bt.ChenhLechGia AS GiaBanHienThi

FROM SanPham sp
INNER JOIN DanhMuc dm
    ON sp.MaDM = dm.MaDM

INNER JOIN BienTheSanPham bt
    ON sp.MaSP = bt.MaSP

WHERE
    sp.TrangThai = 1
    AND dm.TrangThai = 1
    AND bt.TrangThai = 1;
GO

/*
    VIEW 2: vw_DoanhThu_DonOnline

    Muc dich:
    Thong ke doanh thu cac don hang online da giao.
*/

CREATE OR ALTER VIEW dbo.vw_DoanhThu_DonOnline
AS
SELECT
    dh.MaDH,
    dh.NgayDat,
    dh.MaKH,
    dh.MaNV_XuLy,

    COUNT(ct.MaBienThe) AS SoMatHang,

    ISNULL(SUM(ct.SoLuong), 0) AS TongSoLuong,

    CAST(
        ISNULL(
            SUM(ct.SoLuong * ct.DonGia),
            0
        ) AS DECIMAL(18,2)
    ) AS DoanhThuSanPham,

    dh.PhiShip,

    dh.TongTien AS TongThanhToan

FROM DonHangOnline dh

LEFT JOIN ChiTietDonHang ct
    ON dh.MaDH = ct.MaDH

WHERE dh.TrangThai = 'DA_GIAO'

GROUP BY
    dh.MaDH,
    dh.NgayDat,
    dh.MaKH,
    dh.MaNV_XuLy,
    dh.PhiShip,
    dh.TongTien;
GO
/*
    FUNCTION 1: fn_KiemTraTonBienThe

    Muc dich:
    Kiem tra so luong ton kho cua mot bien the.

    Tra ve:
    1: Du hang.
    0: Khong du hang.
*/

CREATE OR ALTER FUNCTION dbo.fn_KiemTraTonBienThe
(
    @MaBienThe INT,
    @SoLuongCan INT
)
RETURNS BIT
AS
BEGIN
    DECLARE @KetQua BIT = 0;

    IF @SoLuongCan <= 0
        RETURN 0;

    IF EXISTS
    (
        SELECT 1
        FROM dbo.BienTheSanPham
        WHERE MaBienThe = @MaBienThe
          AND TrangThai = 1
          AND SoLuongTon >= @SoLuongCan
    )
    BEGIN
        SET @KetQua = 1;
    END

    RETURN @KetQua;
END;
GO

/*
    FUNCTION 2: fn_TinhTongTienDon

    Muc dich:
    Tinh tong tien cua mot don hang online.

    Cong thuc:
    Tong tien = Tong tien san pham + PhiShip.
*/

CREATE OR ALTER FUNCTION dbo.fn_TinhTongTienDon
(
    @MaDH INT
)
RETURNS DECIMAL(18,2)
AS
BEGIN
    DECLARE @TongTien DECIMAL(18,2) = 0;

    SELECT
        @TongTien =
            ISNULL(SUM(ct.SoLuong * ct.DonGia), 0) + dh.PhiShip
    FROM dbo.DonHangOnline dh
    LEFT JOIN dbo.ChiTietDonHang ct
        ON dh.MaDH = ct.MaDH
    WHERE dh.MaDH = @MaDH
    GROUP BY dh.PhiShip;

    RETURN ISNULL(@TongTien, 0);
END;
GO
