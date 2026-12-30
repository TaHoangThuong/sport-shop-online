-- Hai trigger ghi nhật ký giá/tồn và chặn dữ liệu không hợp lệ.

USE QL_SportShop_Online;
GO
SET ANSI_NULLS ON;
SET QUOTED_IDENTIFIER ON;
GO

-- AuditLog ghi cùng giao tác với UPDATE / INSERT; rollback cũng hoàn tác log.
-- SUSER_SNAME() là ngữ cảnh tài khoản SQL, không phải mã nhân viên trên web.
-- 02_seed_data.sql chỉ nạp dữ liệu lịch sử khi chưa có trigger; từ đây trở đi
-- toàn bộ nghiệp vụ kho phải thực hiện qua Stored Procedure.

-- 1. Kiểm tra giá bán biến thể và log GiaVon/GiaBan.
CREATE OR ALTER TRIGGER dbo.trg_GhiLog_GiaSanPham
ON dbo.SanPham
AFTER UPDATE
AS
BEGIN
   SET NOCOUNT ON;
   -- Kiểm tra giá bán khi giá gốc của sản phẩm thay đổi.
   IF EXISTS (
       SELECT 1 FROM inserted i
       JOIN dbo.BienTheSanPham bt WITH (UPDLOCK, HOLDLOCK)
         ON bt.MaSP = i.MaSP
       WHERE i.GiaBan + bt.ChenhLechGia < 0
   ) THROW 51003, N'Giá bán biến thể không được âm.', 1;
   INSERT dbo.AuditLog
       (ThoiGian, SqlUser, DoiTuong, HanhDong, GiaTriCu, GiaTriMoi)
   SELECT GETDATE(), SUSER_SNAME(),
          N'SanPham.' + v.TenCot + N' (MaSP='
            + CONVERT(NVARCHAR(20), i.MaSP) + N')',
          'UPDATE', CONVERT(NVARCHAR(50), v.GiaCu),
          CONVERT(NVARCHAR(50), v.GiaMoi)
   FROM inserted i
   JOIN deleted d ON d.MaSP = i.MaSP
   CROSS APPLY (VALUES
       (N'GiaVon', d.GiaVon, i.GiaVon),
       (N'GiaBan', d.GiaBan, i.GiaBan)
   ) v(TenCot, GiaCu, GiaMoi)
   WHERE v.GiaCu <> v.GiaMoi;
END;
GO

-- 2. Chặn âm kho, chặn tồn khởi tạo khác 0 và log SoLuongTon.
CREATE OR ALTER TRIGGER dbo.trg_ChanAmKho_BienThe
ON dbo.BienTheSanPham
AFTER INSERT, UPDATE
AS
BEGIN
   SET NOCOUNT ON;
   IF EXISTS (SELECT 1 FROM inserted WHERE SoLuongTon < 0)
       THROW 51001, N'Tồn kho biến thể không được âm.', 1;
   IF EXISTS (
       SELECT 1 FROM inserted i
       LEFT JOIN deleted d ON d.MaBienThe = i.MaBienThe
       WHERE d.MaBienThe IS NULL AND i.SoLuongTon <> 0
   ) THROW 51002, N'Tồn ban đầu phải bằng 0.', 1;
   IF EXISTS (
       SELECT 1 FROM inserted i
       JOIN dbo.SanPham sp WITH (UPDLOCK, HOLDLOCK)
         ON sp.MaSP = i.MaSP
       WHERE sp.GiaBan + i.ChenhLechGia < 0
   ) THROW 51003, N'Giá bán biến thể không được âm.', 1;
   INSERT dbo.AuditLog
       (ThoiGian, SqlUser, DoiTuong, HanhDong, GiaTriCu, GiaTriMoi)
   SELECT GETDATE(), SUSER_SNAME(),
          N'BienTheSanPham.SoLuongTon (MaBienThe='
             + CONVERT(NVARCHAR(20), i.MaBienThe) + N')',
          CASE WHEN d.MaBienThe IS NULL
               THEN 'INSERT' ELSE 'UPDATE' END,
          CASE WHEN d.MaBienThe IS NULL THEN NULL
               ELSE CONVERT(NVARCHAR(50), d.SoLuongTon) END,
          CONVERT(NVARCHAR(50), i.SoLuongTon)
   FROM inserted i
   LEFT JOIN deleted d ON d.MaBienThe = i.MaBienThe
   WHERE d.MaBienThe IS NULL OR d.SoLuongTon <> i.SoLuongTon;
END;
GO
SELECT name, is_disabled FROM sys.triggers
WHERE name IN ('trg_GhiLog_GiaSanPham', 'trg_ChanAmKho_BienThe');
GO
