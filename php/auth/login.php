<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/**
 * Helper dùng chung cho các trang như dashboard.php, pos.php, import.php:
 * - Chưa đăng nhập -> chuyển về login.php (hoặc trả 401 nếu gọi API)
 * - Sai vai trò -> trả HTTP 403
 */
function require_role(array $allowedRoles): void
{
    $role = strtolower((string) ($_SESSION['role'] ?? ''));
    if ($role === '') {
        header('Location: /sport-shop-online/php/auth/login.php');
        exit;
    }

    $allowed = array_map(static fn(string $r): string => strtolower($r), $allowedRoles);
    if (!in_array($role, $allowed, true)) {
        http_response_code(403);
        echo '403 Forbidden - Ban khong co quyen truy cap trang nay.';
        exit;
    }
}

$error = '';
$usernameInput = '';

// Xử lý đăng xuất nhanh qua ?logout=1
if (isset($_GET['logout'])) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }
    session_destroy();
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameInput = trim((string) ($_POST['username'] ?? ''));
    $passwordInput = (string) ($_POST['password'] ?? '');

    if ($usernameInput === '' || $passwordInput === '') {
        $error = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.';
    } else {
        try {
            // Tải hàm get_db_connection() từ db.example.php (hoặc db.php dùng chung)
            require_once dirname(__DIR__) . '/config/db.example.php';

            // Dùng profile 'admin' tạm để tra cứu tài khoản ứng dụng trong NguoiDung
            // (hoặc đối chiếu trực tiếp với SqlLoginName / role trong bảng VaiTro)
            $pdo = get_db_connection('admin');

            $sql = 'SELECT TOP 1
                        nd.MaND,
                        nd.TenDangNhap,
                        nd.MatKhauHash,
                        nd.HoTen,
                        nd.SqlLoginName,
                        nd.TrangThai,
                        LOWER(vt.MaCode) AS RoleCode
                    FROM dbo.NguoiDung AS nd
                    INNER JOIN dbo.VaiTro AS vt ON nd.MaVaiTro = vt.MaVaiTro
                    WHERE nd.TenDangNhap = :username';

            $stmt = $pdo->prepare($sql);
            $stmt->execute([':username' => $usernameInput]);
            $user = $stmt->fetch();

            $passwordOk = false;
            if ($user && (int) $user['TrangThai'] === 1) {
                $hash = (string) $user['MatKhauHash'];
                // Hỗ trợ cả password_hash() chuẩn lẫn bản seed tạm nếu có
                $passwordOk = password_verify($passwordInput, $hash) || hash_equals($hash, $passwordInput);
            }

            if (!$user || !$passwordOk) {
                $error = 'Sai tên đăng nhập, mật khẩu hoặc tài khoản đã bị khóa.';
            } else {
                session_regenerate_id(true);
                $role = (string) $user['RoleCode'];

                $_SESSION['user_id']        = (int) $user['MaND'];
                $_SESSION['username']       = (string) $user['TenDangNhap'];
                $_SESSION['full_name']      = (string) $user['HoTen'];
                $_SESSION['sql_login_name'] = (string) ($user['SqlLoginName'] ?? '');
                $_SESSION['role']           = $role;

                // Xác thực lại kết nối PDO theo đúng SQL Login của role (không dùng sa)
                $rolePdo = get_db_connection($role);
                unset($rolePdo);

                $redirectMap = [
                    'admin'     => '../admin/dashboard.php',
                    'sales'     => '../sales/pos.php',
                    'warehouse' => '../warehouse/import.php',
                ];

                header('Location: ' . ($redirectMap[$role] ?? '../catalog/products.php'));
                exit;
            }
        } catch (Throwable $e) {
            $error = 'Không thể kết nối CSDL hoặc xác thực: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - SportStock Online</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .card { background: #fff; padding: 28px; border-radius: 8px; width: 360px; box-shadow: 0 4px 16px rgba(0,0,0,.08); }
        h2 { margin: 0 0 18px; font-size: 20px; }
        label { display: block; margin-top: 12px; font-size: 14px; }
        input { width: 100%; padding: 10px; margin-top: 6px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
        button { width: 100%; margin-top: 18px; padding: 10px; background: #0f52ba; color: #fff; border: 0; border-radius: 4px; cursor: pointer; font-size: 15px; }
        .err { background: #fdecea; color: #b71c1c; padding: 10px; border-radius: 4px; margin-bottom: 12px; font-size: 13px; }
    </style>
</head>
<body>
<div class="card">
    <h2>SportStock Online — Đăng nhập</h2>
    <?php if ($error !== ''): ?>
        <div class="err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <form method="post" action="">
        <label for="username">Tên đăng nhập</label>
        <input id="username" name="username" type="text" value="<?= htmlspecialchars($usernameInput, ENT_QUOTES, 'UTF-8') ?>" required autofocus>

        <label for="password">Mật khẩu</label>
        <input id="password" name="password" type="password" required>

        <button type="submit">Đăng nhập</button>
    </form>
</div>
</body>
</html>