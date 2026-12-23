USE QL_SportShop_Online;
GO

CREATE OR ALTER TRIGGER dbo.trg_GhiLog_GiaSanPham
ON dbo.SanPham
AFTER UPDATE
AS
BEGIN
    SET NOCOUNT ON;

    INSERT INTO dbo.AuditLog (ThoiGian, SqlUser, DoiTuong, HanhDong, GiaTriCu, GiaTriMoi)
    SELECT
        GETDATE(),
        SUSER_SNAME(),
        N'SanPham.' + thay_doi.TenCot,
        'UPDATE',
        thay_doi.GiaTriCu,
        thay_doi.GiaTriMoi
    FROM inserted AS i
    INNER JOIN deleted AS d ON d.MaSP = i.MaSP
    CROSS APPLY (VALUES
        (N'GiaVon', CONVERT(NVARCHAR(50), d.GiaVon), CONVERT(NVARCHAR(50), i.GiaVon)),
        (N'GiaBan', CONVERT(NVARCHAR(50), d.GiaBan), CONVERT(NVARCHAR(50), i.GiaBan))
    ) AS thay_doi (TenCot, GiaTriCu, GiaTriMoi)
    WHERE thay_doi.GiaTriCu <> thay_doi.GiaTriMoi;
END;
GO

CREATE OR ALTER TRIGGER dbo.trg_ChanAmKho_BienThe
ON dbo.BienTheSanPham
AFTER INSERT, UPDATE
AS
BEGIN
    SET NOCOUNT ON;

    IF EXISTS (SELECT 1 FROM inserted WHERE SoLuongTon < 0)
    BEGIN
        THROW 51001, N'Số lượng tồn kho của biến thể không được âm.', 1;
    END;

    INSERT INTO dbo.AuditLog (ThoiGian, SqlUser, DoiTuong, HanhDong, GiaTriCu, GiaTriMoi)
    SELECT
        GETDATE(),
        SUSER_SNAME(),
        N'BienTheSanPham.SoLuongTon (MaBienThe=' + CONVERT(NVARCHAR(20), i.MaBienThe) + N')',
        CASE WHEN d.MaBienThe IS NULL THEN 'INSERT' ELSE 'UPDATE' END,
        CASE WHEN d.MaBienThe IS NULL THEN NULL ELSE CONVERT(NVARCHAR(50), d.SoLuongTon) END,
        CONVERT(NVARCHAR(50), i.SoLuongTon)
    FROM inserted AS i
    LEFT JOIN deleted AS d ON d.MaBienThe = i.MaBienThe
    WHERE d.MaBienThe IS NULL OR d.SoLuongTon <> i.SoLuongTon;
END;
GO