-- 06_security_roles.sql | QL_SportShop_Online
-- Tái sử dụng SQL Login hợp lệ đã có; tạo bổ sung Login/User/Role và cấp quyền.
-- Chạy trực tiếp cả file bằng T-SQL trên SQL Server, không cần SQLCMD Mode.
-- Chạy sau các file 01-05, bằng tài khoản có quyền tạo login và cấp quyền.
-- Không sử dụng trên máy chủ thật hoặc mở SQL Server ra Internet.
-- Login cũ được giữ nguyên mật khẩu, SID và thiết lập. Không DROP/ALTER LOGIN.
-- Không thay đổi quyền tại CSDL khác; dừng nếu ánh xạ hoặc quyền cũ không an toàn.

USE master;
SET NOCOUNT ON;
SET XACT_ABORT ON;

-- Chạy toàn bộ file trong một batch để THROW dừng các bước tiếp theo.
-- Không thực thi riêng lẻ từng đoạn lệnh.
IF @@TRANCOUNT <> 0
    THROW 52010, N'Hãy hoàn tất giao tác đang mở trước khi chạy file 06.', 1;

-- Danh sách Login/User/Role đúng theo báo cáo (dùng để kiểm tra).
DECLARE @Accounts TABLE (
    LoginName SYSNAME PRIMARY KEY,
    UserName SYSNAME,
    RoleName SYSNAME
);
INSERT @Accounts (LoginName, UserName, RoleName)
VALUES
    (N'login_admin', N'user_admin', N'role_admin'),
    (N'login_sales', N'user_sales', N'role_sales'),
    (N'login_warehouse', N'user_warehouse', N'role_warehouse'),
    (N'login_web_guest', N'user_web_guest', N'role_web_guest'),
    (N'login_web_member', N'user_web_member', N'role_web_member'),
    (N'login_web_auth', N'user_web_auth', N'role_web_auth');

IF DB_ID(N'QL_SportShop_Online') IS NULL
    THROW 52012, N'Chưa tạo QL_SportShop_Online. Hãy chạy file 01 đến 05.', 1;

-- Login cũ chỉ được tái sử dụng nếu đúng loại SQL Login và còn hoạt động.
IF EXISTS (
    SELECT 1 FROM sys.server_principals l
    JOIN @Accounts a ON a.LoginName = l.name
    WHERE l.type <> 'S' OR l.is_disabled = 1
)
    THROW 52013, N'Login cũ sai loại hoặc bị vô hiệu hóa. Kiểm tra trước khi tiếp tục.', 1;

-- Không sử dụng Login đã có quyền máy chủ rộng cho ứng dụng.
IF EXISTS (
    SELECT 1 FROM sys.server_role_members m
    JOIN sys.server_principals l ON l.principal_id = m.member_principal_id
    JOIN @Accounts a ON a.LoginName = l.name
) OR EXISTS (
    SELECT 1 FROM sys.server_permissions p
    JOIN sys.server_principals l ON l.principal_id = p.grantee_principal_id
    JOIN @Accounts a ON a.LoginName = l.name
    WHERE NOT (p.permission_name = 'CONNECT SQL' AND p.class = 100 AND p.state = 'G')
)
    THROW 52016, N'Login cũ có quyền hoặc Server Role riêng. Hãy kiểm tra trước khi sử dụng.', 1;

USE QL_SportShop_Online;

IF EXISTS (
    SELECT 1 FROM sys.databases d
    JOIN master.sys.server_principals l ON l.sid = d.owner_sid
    JOIN @Accounts a ON a.LoginName = l.name
    WHERE d.name = N'QL_SportShop_Online'
)
    THROW 52020, N'Login ứng dụng đang sở hữu CSDL. Không dùng Login có quyền dbo.', 1;

-- Không tự đổi SID, remap User hoặc đổi loại principal có tên trùng.
IF EXISTS (
    SELECT 1 FROM @Accounts a
    JOIN sys.database_principals u ON u.name = a.UserName
    LEFT JOIN master.sys.server_principals l ON l.name = a.LoginName
    WHERE u.type <> 'S' OR l.sid IS NULL OR u.sid <> l.sid
) OR EXISTS (
    SELECT 1 FROM @Accounts a
    JOIN master.sys.server_principals l ON l.name = a.LoginName
    JOIN sys.database_principals u ON u.sid = l.sid
    WHERE u.name <> a.UserName
) OR EXISTS (
    SELECT 1 FROM @Accounts a
    JOIN sys.database_principals r ON r.name = a.RoleName
    WHERE r.type <> 'R' OR r.is_fixed_role = 1
)
    THROW 52014, N'User hoặc Role cũ có ánh xạ không phù hợp. Không tự ghi đè.', 1;

-- Không thêm User vào Role nếu cấu hình cũ có thành viên/Role khác dự kiến.
IF EXISTS (
    SELECT 1 FROM sys.database_role_members m
    JOIN sys.database_principals u ON u.principal_id = m.member_principal_id
    JOIN sys.database_principals r ON r.principal_id = m.role_principal_id
    JOIN @Accounts a ON a.UserName = u.name
    WHERE r.name <> a.RoleName
) OR EXISTS (
    SELECT 1 FROM sys.database_role_members m
    JOIN sys.database_principals u ON u.principal_id = m.member_principal_id
    JOIN sys.database_principals r ON r.principal_id = m.role_principal_id
    JOIN @Accounts a ON a.RoleName = r.name
    WHERE u.name <> a.UserName
) OR EXISTS (
    SELECT 1 FROM sys.database_role_members m
    JOIN sys.database_principals u ON u.principal_id = m.member_principal_id
    JOIN @Accounts a ON a.RoleName = u.name
)
    THROW 52017, N'Thành viên Role cũ khác thiết kế. Kiểm tra trước khi cấp quyền.', 1;

-- User thông thường chỉ nhận quyền thông qua Role (ngoại trừ CONNECT).
IF EXISTS (
    SELECT 1 FROM sys.database_permissions p
    JOIN sys.database_principals u ON u.principal_id = p.grantee_principal_id
    JOIN @Accounts a ON a.UserName = u.name
    WHERE NOT (p.permission_name = 'CONNECT' AND p.class = 0 AND p.state = 'G')
)
    THROW 52018, N'User cũ có quyền cấp trực tiếp ngoài CONNECT. Cần kiểm tra.', 1;

-- Không gán thành viên mới vào Role đã có quyền chưa xác minh.
-- Role đã triển khai đúng ánh xạ được giữ lại; vẫn phải đối chiếu ma trận quyền.
IF EXISTS (
    SELECT 1 FROM sys.database_permissions p
    JOIN sys.database_principals r ON r.principal_id = p.grantee_principal_id
    JOIN @Accounts a ON a.RoleName = r.name
    WHERE p.class <> 1 OR p.state = 'W'
       OR NOT EXISTS (
           SELECT 1 FROM sys.database_role_members m
           JOIN sys.database_principals u ON u.principal_id = m.member_principal_id
           WHERE m.role_principal_id = r.principal_id AND u.name = a.UserName
       )
)
    THROW 52019, N'Role cũ có quyền rộng, quyền cấp lại hoặc quyền chưa xác minh. Cần kiểm tra.', 1;

-- Toàn bộ đối tượng phải tồn tại trước khi cấp quyền.
IF (SELECT COUNT(*) FROM sys.tables
    WHERE schema_id = SCHEMA_ID(N'dbo') AND name IN (
        'VaiTro','NguoiDung','DanhMuc','SanPham','BienTheSanPham','KhachHang',
        'DonHangOnline','ChiTietDonHang','PhieuNhap','ChiTietPhieuNhap','AuditLog')) <> 11
    OR (SELECT COUNT(*) FROM sys.views
    WHERE schema_id = SCHEMA_ID(N'dbo') AND name IN (
        'vw_SanPham_CongKhai','vw_DoanhThu_DonOnline',
        'vw_KhachHang_ThanhVien','vw_TonKho_QuanLy')) <> 4
    OR (SELECT COUNT(*) FROM sys.objects WHERE schema_id = SCHEMA_ID(N'dbo')
        AND type = 'FN' AND name = 'fn_KiemTraTonBienThe') <> 1
    OR (SELECT COUNT(*) FROM sys.procedures
    WHERE schema_id = SCHEMA_ID(N'dbo') AND name IN (
        'sp_TaoDonHangOnline','sp_SuaDonHang','sp_HuyDonHang_HoanKho',
        'sp_NhapKho_BienThe','sp_CapNhatTrangThaiDonHang',
        'sp_TaoDonHangOnline_NhieuBienThe')) <> 6
    OR (SELECT COUNT(*) FROM sys.triggers
    WHERE is_disabled = 0 AND name IN (
        'trg_GhiLog_GiaSanPham','trg_ChanAmKho_BienThe')) <> 2
    THROW 52015, N'Chưa cài đủ bảng, View, Function, Procedure và Trigger (01-05).', 1;

USE master;

-- Giai đoạn 1. Chỉ điền mật khẩu trong 06_security_roles.local.sql.
-- Đổi NULL thành N'...' cho các Login còn thiếu. Giữ NULL nếu Login đã có.
-- Dùng mật khẩu riêng cho mỗi Login, khác mật khẩu web.
DECLARE @NewLogins TABLE (
    LoginName SYSNAME PRIMARY KEY,
    LoginPassword NVARCHAR(4000) NULL
);
INSERT @NewLogins (LoginName, LoginPassword) VALUES
    (N'login_admin',      NULL),
    (N'login_sales',      NULL),
    (N'login_warehouse',  NULL),
    (N'login_web_guest',  NULL),
    (N'login_web_member', NULL),
    (N'login_web_auth',   NULL);

-- Tái sử dụng các Login đã được kiểm tra ở trên, không đặt lại mật khẩu.
DELETE n FROM @NewLogins AS n
WHERE EXISTS (SELECT 1 FROM sys.server_principals AS p WHERE p.name = n.LoginName);

IF EXISTS (SELECT 1 FROM @NewLogins
           WHERE LoginPassword IS NULL OR LEN(LoginPassword) < 12
              OR DATALENGTH(LoginPassword) > 256)
    THROW 52902, N'Điền mật khẩu từ 12 đến 128 ký tự cho từng Login mới.', 1;
IF EXISTS (SELECT LoginPassword FROM @NewLogins
           GROUP BY LoginPassword HAVING COUNT(*) > 1)
    THROW 52903, N'Mỗi Login mới cần một mật khẩu riêng.', 1;

DECLARE @NewName SYSNAME, @NewPassword NVARCHAR(128), @CreateLogin NVARCHAR(MAX);
BEGIN TRY
    BEGIN TRAN;
    WHILE EXISTS (SELECT 1 FROM @NewLogins)
    BEGIN
        SELECT TOP (1) @NewName = LoginName, @NewPassword = LoginPassword
        FROM @NewLogins ORDER BY LoginName;

        -- CREATE LOGIN cần giá trị mật khẩu dạng chuỗi. QUOTENAME xử lý dấu nháy.
        SET @CreateLogin = N'CREATE LOGIN ' + QUOTENAME(@NewName)
            + N' WITH PASSWORD = N' + QUOTENAME(@NewPassword, '''')
            + N', CHECK_POLICY = ON, CHECK_EXPIRATION = OFF;';
        EXEC sys.sp_executesql @CreateLogin;
        DELETE FROM @NewLogins WHERE LoginName = @NewName;
    END;
    COMMIT;
END TRY
BEGIN CATCH
    IF XACT_STATE() <> 0 ROLLBACK;
    THROW;
END CATCH;

USE QL_SportShop_Online;

-- Giai đoạn 2: tạo User/Role còn thiếu và cấp quyền tại CSDL.
-- Nếu giai đoạn này lỗi, Login đã tạo ở giai đoạn 1 vẫn tồn tại.
-- Sau khi xử lý lỗi có thể chạy lại file, không tạo trùng Login.
BEGIN TRY
    BEGIN TRAN;
    IF NOT EXISTS (SELECT 1 FROM sys.database_principals WHERE name = N'user_admin')
        CREATE USER user_admin FOR LOGIN login_admin;
    IF NOT EXISTS (SELECT 1 FROM sys.database_principals WHERE name = N'role_admin')
        CREATE ROLE role_admin;
    IF ISNULL(IS_ROLEMEMBER(N'role_admin', N'user_admin'), 0) = 0
        ALTER ROLE role_admin ADD MEMBER user_admin;
    IF NOT EXISTS (SELECT 1 FROM sys.database_principals WHERE name = N'user_sales')
        CREATE USER user_sales FOR LOGIN login_sales;
    IF NOT EXISTS (SELECT 1 FROM sys.database_principals WHERE name = N'role_sales')
        CREATE ROLE role_sales;
    IF ISNULL(IS_ROLEMEMBER(N'role_sales', N'user_sales'), 0) = 0
        ALTER ROLE role_sales ADD MEMBER user_sales;
    IF NOT EXISTS (SELECT 1 FROM sys.database_principals WHERE name = N'user_warehouse')
        CREATE USER user_warehouse FOR LOGIN login_warehouse;
    IF NOT EXISTS (SELECT 1 FROM sys.database_principals WHERE name = N'role_warehouse')
        CREATE ROLE role_warehouse;
    IF ISNULL(IS_ROLEMEMBER(N'role_warehouse', N'user_warehouse'), 0) = 0
        ALTER ROLE role_warehouse ADD MEMBER user_warehouse;
    IF NOT EXISTS (SELECT 1 FROM sys.database_principals WHERE name = N'user_web_guest')
        CREATE USER user_web_guest FOR LOGIN login_web_guest;
    IF NOT EXISTS (SELECT 1 FROM sys.database_principals WHERE name = N'role_web_guest')
        CREATE ROLE role_web_guest;
    IF ISNULL(IS_ROLEMEMBER(N'role_web_guest', N'user_web_guest'), 0) = 0
        ALTER ROLE role_web_guest ADD MEMBER user_web_guest;
    IF NOT EXISTS (SELECT 1 FROM sys.database_principals WHERE name = N'user_web_member')
        CREATE USER user_web_member FOR LOGIN login_web_member;
    IF NOT EXISTS (SELECT 1 FROM sys.database_principals WHERE name = N'role_web_member')
        CREATE ROLE role_web_member;
    IF ISNULL(IS_ROLEMEMBER(N'role_web_member', N'user_web_member'), 0) = 0
        ALTER ROLE role_web_member ADD MEMBER user_web_member;
    IF NOT EXISTS (SELECT 1 FROM sys.database_principals WHERE name = N'user_web_auth')
        CREATE USER user_web_auth FOR LOGIN login_web_auth;
    IF NOT EXISTS (SELECT 1 FROM sys.database_principals WHERE name = N'role_web_auth')
        CREATE ROLE role_web_auth;
    IF ISNULL(IS_ROLEMEMBER(N'role_web_auth', N'user_web_auth'), 0) = 0
        ALTER ROLE role_web_auth ADD MEMBER user_web_auth;

    -- Quyền Admin
    GRANT SELECT ON dbo.VaiTro TO role_admin;
    GRANT SELECT (MaND, TenDangNhap, HoTen, LuongCoBan,
        MaVaiTro, SqlLoginName, TrangThai) ON dbo.NguoiDung TO role_admin;
    GRANT INSERT ON dbo.NguoiDung TO role_admin;
    GRANT UPDATE (TenDangNhap, MatKhauHash, HoTen, LuongCoBan,
        MaVaiTro, SqlLoginName, TrangThai) ON dbo.NguoiDung TO role_admin;
    GRANT SELECT, INSERT, UPDATE ON dbo.DanhMuc TO role_admin;
    GRANT SELECT, INSERT, UPDATE ON dbo.SanPham TO role_admin;
    GRANT SELECT, INSERT ON dbo.BienTheSanPham TO role_admin;
    GRANT UPDATE (SKU_BienThe, Size, MauSac, ChenhLechGia, TrangThai)
        ON dbo.BienTheSanPham TO role_admin;
    DENY UPDATE (SoLuongTon) ON dbo.BienTheSanPham TO role_admin;
    GRANT SELECT (MaKH, HoTen, SoDienThoai, DiaChiMacDinh) ON dbo.KhachHang
        TO role_admin, role_sales;
    GRANT SELECT ON dbo.DonHangOnline TO role_admin, role_sales;
    GRANT SELECT ON dbo.ChiTietDonHang TO role_admin, role_sales;
    GRANT SELECT ON dbo.PhieuNhap TO role_admin, role_warehouse;
    GRANT SELECT ON dbo.ChiTietPhieuNhap TO role_admin, role_warehouse;
    GRANT SELECT ON dbo.AuditLog TO role_admin;
    GRANT SELECT ON dbo.vw_DoanhThu_DonOnline TO role_admin;
    GRANT SELECT ON dbo.vw_KhachHang_ThanhVien TO role_admin, role_sales;
    GRANT SELECT ON dbo.vw_TonKho_QuanLy TO role_admin, role_warehouse;
    -- Quyền Sales và Warehouse
    GRANT SELECT ON dbo.VaiTro TO role_sales, role_warehouse;
    GRANT SELECT ON dbo.DanhMuc TO role_sales, role_warehouse;
    GRANT SELECT ON dbo.BienTheSanPham TO role_sales, role_warehouse;
    DENY SELECT ON dbo.NguoiDung TO role_sales, role_warehouse,
        role_web_guest, role_web_member;
    DENY SELECT ON dbo.SanPham TO role_sales, role_warehouse;
    DENY SELECT ON dbo.KhachHang TO role_warehouse;
    DENY SELECT ON dbo.DonHangOnline TO role_warehouse, role_web_guest;
    DENY SELECT ON dbo.ChiTietDonHang TO role_warehouse, role_web_guest;
    DENY SELECT ON dbo.PhieuNhap TO role_sales, role_web_guest, role_web_member;
    DENY SELECT ON dbo.ChiTietPhieuNhap TO role_sales, role_web_guest, role_web_member;
    DENY SELECT (MatKhauHash) ON dbo.KhachHang TO role_sales, role_admin, role_web_member;
    DENY SELECT (MatKhauHash) ON dbo.NguoiDung TO role_admin;
    -- Tài khoản công khai và Member
    GRANT SELECT ON dbo.vw_SanPham_CongKhai TO role_admin, role_sales,
        role_warehouse, role_web_guest, role_web_member;
    GRANT SELECT (MaKH, HoTen, SoDienThoai, DiaChiMacDinh, TenDangNhap)
        ON dbo.KhachHang TO role_web_member;
    GRANT UPDATE (HoTen, SoDienThoai, DiaChiMacDinh)
        ON dbo.KhachHang TO role_web_member;
    GRANT SELECT (MaDH, MaKH, NgayDat, DiaChiGiao, PhuongThucTT,
        PhiShip, MaVanDon, TongTien, TrangThai)
        ON dbo.DonHangOnline TO role_web_member;
    GRANT SELECT (MaDH, MaBienThe, SoLuong, DonGia)
        ON dbo.ChiTietDonHang TO role_web_member;
    -- Tài khoản kỹ thuật xác thực
    GRANT SELECT (MaND, TenDangNhap, MatKhauHash, MaVaiTro, TrangThai)
        ON dbo.NguoiDung TO role_web_auth;
    GRANT SELECT (MaVaiTro, MaCode) ON dbo.VaiTro TO role_web_auth;
    GRANT SELECT (MaKH, TenDangNhap, MatKhauHash)
        ON dbo.KhachHang TO role_web_auth;
    GRANT INSERT ON dbo.KhachHang TO role_web_auth;
    -- Function và Stored Procedure
    GRANT EXECUTE ON dbo.fn_KiemTraTonBienThe TO role_admin, role_sales,
        role_warehouse, role_web_member;
    GRANT EXECUTE ON dbo.sp_TaoDonHangOnline
        TO role_admin, role_sales, role_web_member;
    DENY EXECUTE ON dbo.sp_TaoDonHangOnline TO role_warehouse;
    GRANT EXECUTE ON dbo.sp_TaoDonHangOnline_NhieuBienThe TO role_web_member;
    GRANT EXECUTE ON dbo.sp_SuaDonHang
        TO role_admin, role_sales, role_web_member;
    DENY EXECUTE ON dbo.sp_SuaDonHang TO role_warehouse;
    GRANT EXECUTE ON dbo.sp_HuyDonHang_HoanKho
        TO role_admin, role_sales, role_web_member;
    DENY EXECUTE ON dbo.sp_HuyDonHang_HoanKho TO role_warehouse;
    GRANT EXECUTE ON dbo.sp_NhapKho_BienThe TO role_admin, role_warehouse;
    DENY EXECUTE ON dbo.sp_NhapKho_BienThe
        TO role_sales, role_web_guest, role_web_member;
    GRANT EXECUTE ON dbo.sp_CapNhatTrangThaiDonHang TO role_admin, role_sales;
    DENY EXECUTE ON dbo.sp_CapNhatTrangThaiDonHang
        TO role_warehouse, role_web_guest, role_web_member;
    -- AuditLog và doanh thu
    DENY INSERT, UPDATE, DELETE ON dbo.AuditLog
        TO role_admin, role_sales, role_warehouse, role_web_guest,
           role_web_member, role_web_auth;
    DENY SELECT ON dbo.AuditLog TO role_sales, role_warehouse,
        role_web_guest, role_web_member, role_web_auth;
    DENY SELECT ON dbo.vw_DoanhThu_DonOnline TO role_sales, role_warehouse,
        role_web_guest, role_web_member;
    COMMIT;
    PRINT N'06: Đã hoàn thiện 6 User/Role và cấp quyền theo 225.docx.';
END TRY
BEGIN CATCH
    IF XACT_STATE() <> 0 ROLLBACK;
    THROW;
END CATCH;

-- Kiểm tra ánh xạ role/user và quyền trên từng đối tượng (chỉ đọc metadata).
SELECT l.name AS SQLLogin, u.name AS DatabaseUser, r.name AS DatabaseRole
FROM @Accounts a
JOIN master.sys.server_principals l ON l.name = a.LoginName
JOIN sys.database_principals u ON u.name = a.UserName AND u.sid = l.sid
JOIN sys.database_role_members m ON m.member_principal_id = u.principal_id
JOIN sys.database_principals r ON r.principal_id = m.role_principal_id AND r.name = a.RoleName
ORDER BY r.name;

SELECT r.name AS DatabaseRole, p.state_desc, p.permission_name,
       OBJECT_NAME(p.major_id) AS DoiTuong,
       CASE WHEN p.minor_id > 0 THEN COL_NAME(p.major_id, p.minor_id) END AS Cot
FROM sys.database_permissions p
JOIN sys.database_principals r ON r.principal_id = p.grantee_principal_id
WHERE r.name IN ('role_admin', 'role_sales', 'role_warehouse',
                 'role_web_guest', 'role_web_member', 'role_web_auth')
  AND p.class = 1
ORDER BY r.name, DoiTuong, Cot, p.permission_name;

-- Member dùng chung login_web_member ở backend; đây không phải Row-Level Security.
-- Service phải lọc mọi đơn/hồ sơ theo MaKH từ session trước khi đọc, sửa, hủy.
-- AuthService dùng riêng login_web_auth; không đưa mật khẩu băm về View.
-- PDO_SQLSRV cần cài đặt SET phù hợp với filtered unique index KhachHang:
-- ANSI_NULLS, QUOTED_IDENTIFIER, ANSI_PADDING, ANSI_WARNINGS,
-- ARITHABORT, CONCAT_NULL_YIELDS_NULL ON; NUMERIC_ROUNDABORT OFF.

-- Nếu tái sử dụng Login cũ, hãy đăng nhập thử để xác nhận mật khẩu thật.
-- Không tự đặt lại mật khẩu vì Login có thể được sử dụng tại CSDL khác.
