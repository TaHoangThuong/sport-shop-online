<?php
declare(strict_types=1);

return [
    'server'   => 'localhost\\MSSQLSERVER02',
    'database' => 'QL_SportShop_Online',
    'driver'   => 'ODBC Driver 18 for SQL Server',
    'encrypt'  => true,
    'trust_server_certificate' => true,

    'profiles' => [
        'admin' => [
            'username' => 'login_admin',
            'password' => '',
        ],
        'sales' => [
            'username' => 'login_sales',
            'password' => '',
        ],
        'warehouse' => [
            'username' => 'login_warehouse',
            'password' => '',
        ],
    ],

    'pdo_options' => [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ],
];

/**
 * Hàm helper tạo kết nối PDO theo role ('admin' | 'sales' | 'warehouse').
 */
function get_db_connection(string $role = 'sales'): PDO
{
    $localConfigPath = __DIR__ . '/db.local.php';
    if (!is_file($localConfigPath)) {
        throw new RuntimeException('Thiếu file cấu hình php/config/db.local.php.');
    }

    /** @var array $cfg */
    $cfg = require $localConfigPath;
    $roleKey = strtolower(trim($role));

    if (!isset($cfg['profiles'][$roleKey])) {
        throw new InvalidArgumentException("Role kết nối không hợp lệ: {$role}");
    }

    $profile = $cfg['profiles'][$roleKey];
    $dsnParts = [
        'sqlsrv:Server=' . $cfg['server'],
        'Database=' . $cfg['database'],
    ];

    if (!empty($cfg['encrypt'])) {
        $dsnParts[] = 'Encrypt=yes';
    }
    if (array_key_exists('trust_server_certificate', $cfg)) {
        $dsnParts[] = 'TrustServerCertificate=' . ($cfg['trust_server_certificate'] ? 'yes' : 'no');
    }

    $dsn = implode(';', $dsnParts);
    $options = $cfg['pdo_options'] ?? [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    return new PDO($dsn, (string) $profile['username'], (string) $profile['password'], $options);
}