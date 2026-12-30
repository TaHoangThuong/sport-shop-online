<?php

// Cấu hình kết nối CSDL SportShop Online.
// File này chỉ lưu thông tin cấu hình, không tạo kết nối PDO.

return [
    // Server name trong SSMS. Thay đổi nếu máy sử dụng instance khác.
    'server' => 'localhost\\MSSQLSERVER02',
    'database' => 'QL_SportShop_Online',

    // Giữ kết nối mã hóa. Tin chứng chỉ máy chủ chỉ cho kiểm thử local.
    'encrypt' => 'yes',
    'trust_server_certificate' => 'yes',

    // Sáu SQL Login theo 06_security_roles.sql.
    // Điền mật khẩu trong bản config.php trên máy cá nhân.
    // Không sử dụng trên máy chủ thật hoặc công khai file cấu hình.
    'accounts' => [
        'ADMIN' => [
            'username' => 'login_admin',
            'password' => ''
        ],

        'SALES' => [
            'username' => 'login_sales',
            'password' => ''
        ],

        'WAREHOUSE' => [
            'username' => 'login_warehouse',
            'password' => ''
        ],

        'GUEST' => [
            'username' => 'login_web_guest',
            'password' => ''
        ],

        'MEMBER' => [
            'username' => 'login_web_member',
            'password' => ''
        ],

        // AUTH chỉ dùng cho xác thực tài khoản và đăng ký thành viên.
        'AUTH' => [
            'username' => 'login_web_auth',
            'password' => ''
        ]
    ]
];
