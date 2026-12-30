<?php

// Lớp kết nối SQL Server dùng chung cho các Service của SportShop Online.
class DbConnection
{
    public static function connect(string $role = 'GUEST'): PDO
    {
        // 1. Đọc thông tin cấu hình từ file config.php.
        $config = require __DIR__ . '/../config/config.php';

        // 2. Chọn SQL Login theo vai trò do backend xác định.
        // Không nhận trực tiếp vai trò kết nối từ URL hoặc biểu mẫu.
        if (!isset($config['accounts'][$role])) {
            throw new InvalidArgumentException('Vai trò kết nối không hợp lệ.');
        }

        $account = $config['accounts'][$role];

        // 3. Tạo chuỗi kết nối SQL Server.
        $dsn = 'sqlsrv:Server=' . $config['server']
             . ';Database=' . $config['database']
             . ';Encrypt=' . $config['encrypt']
             . ';TrustServerCertificate=' . $config['trust_server_certificate'];

        // 4. Kết nối bằng PDO, không hiển thị thông tin lỗi SQL tại đây.
        $pdo = new PDO(
            $dsn,
            $account['username'],
            $account['password'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]
        );

        // 5. Các thiết lập cần thiết cho filtered unique index của KhachHang.
        // Giữ nguyên các thiết lập từ database.php và 06_security_roles.sql cũ.
        $pdo->exec("
            SET ANSI_NULLS ON;
            SET ANSI_PADDING ON;
            SET ANSI_WARNINGS ON;
            SET ARITHABORT ON;
            SET CONCAT_NULL_YIELDS_NULL ON;
            SET QUOTED_IDENTIFIER ON;
            SET NUMERIC_ROUNDABORT OFF;
        ");

        // 6. Trả về kết nối PDO để Service truy vấn CSDL.
        return $pdo;
    }
}
