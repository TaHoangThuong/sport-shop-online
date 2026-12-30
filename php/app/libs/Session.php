<?php

// Quản lý phiên đăng nhập và vai trò người dùng của SportShop Online.
class Session
{
    // Các vai trò được phép đăng nhập website.
    // GUEST chưa đăng nhập, AUTH chỉ là SQL Login kỹ thuật.
    private const LOGIN_ROLES = [
        'ADMIN',
        'SALES',
        'WAREHOUSE',
        'MEMBER'
    ];

    // 1. Khởi tạo Session.
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        // Đặt tên riêng cho Session của dự án.
        session_name('SPORTSHOPSESSID');

        // Cookie Secure khi website sử dụng HTTPS.
        $https = !empty($_SERVER['HTTPS'])
                 && $_SERVER['HTTPS'] !== 'off';

        if (!session_start([
            'use_strict_mode' => 1,
            'use_only_cookies' => 1,
            'cookie_httponly' => true,
            'cookie_secure' => $https,
            'cookie_samesite' => 'Lax'
        ])) {
            throw new RuntimeException('Không thể khởi tạo Session.');
        }
    }

    // 2. Lưu thông tin người dùng sau khi xác thực thành công.
    public static function login(
        string $role,
        int $userId,
        string $username
    ): void {
        // Kiểm tra thông tin đăng nhập hợp lệ.
        if (!in_array($role, self::LOGIN_ROLES, true)
            || $userId <= 0
            || trim($username) === '') {
            throw new InvalidArgumentException(
                'Thông tin đăng nhập không hợp lệ.'
            );
        }

        self::start();

        // Chỉ giữ giỏ hàng của Guest khi đăng nhập thành Member.
        // Không giữ dữ liệu khi đổi từ tài khoản đã đăng nhập.
        $guestCart = [];
        $buyNow = null;
        $returnToCart = false;
        $checkoutAfterLogin = [];
        if ($role === 'MEMBER' && self::getUser() === null) {
            $guestCart = $_SESSION['cart'] ?? [];
            $buyNow = $_SESSION['buy_now'] ?? null;
            $returnToCart = !empty($_SESSION['return_to_cart']);
            $checkoutAfterLogin = $_SESSION['checkout_after_login'] ?? [];
        }

        // Đổi Session ID sau khi đăng nhập.
        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Không thể đổi Session ID.');
        }

        // Xóa dữ liệu phiên cũ để tránh dùng nhầm tài khoản.
        $_SESSION = [];

        // MEMBER: id là MaKH.
        // ADMIN, SALES, WAREHOUSE: id là MaND.
        $_SESSION['user'] = [
            'id' => $userId,
            'username' => $username,
            'role' => $role
        ];

        if ($role === 'MEMBER') {
            $_SESSION['cart'] = is_array($guestCart) ? $guestCart : [];
            if (is_array($buyNow)) {
                $_SESSION['buy_now'] = $buyNow;
            }
            if ($returnToCart) {
                $_SESSION['return_to_cart'] = true;
                $_SESSION['checkout_after_login'] = is_array($checkoutAfterLogin) ? $checkoutAfterLogin : [];
            }
        }
    }

    // 3. Lấy thông tin người dùng đang đăng nhập.
    public static function getUser(): ?array
    {
        self::start();

        $user = $_SESSION['user'] ?? null;

        if (!is_array($user)
            || !isset($user['id'], $user['username'], $user['role'])
            || !is_int($user['id'])
            || $user['id'] <= 0
            || !is_string($user['username'])
            || trim($user['username']) === ''
            || !in_array($user['role'], self::LOGIN_ROLES, true)) {
            return null;
        }

        return $user;
    }

    // 4. Kiểm tra người dùng đã đăng nhập hay chưa.
    public static function isLoggedIn(): bool
    {
        return self::getUser() !== null;
    }

    // 5. Lấy vai trò hiện tại.
    // Nếu chưa đăng nhập thì trả về GUEST.
    public static function getRole(): string
    {
        $user = self::getUser();

        return $user['role'] ?? 'GUEST';
    }

    // 6. Kiểm tra người dùng có thuộc vai trò được phép hay không.
    // Ví dụ: Session::hasRole('ADMIN', 'SALES')
    public static function hasRole(string ...$roles): bool
    {
        return in_array(self::getRole(), $roles, true);
    }

    // 7. Lấy mã người dùng đang đăng nhập.
    public static function getUserId(): ?int
    {
        $user = self::getUser();

        return $user['id'] ?? null;
    }

    // 8. Lấy mã khách hàng của Member.
    public static function getCustomerId(): ?int
    {
        if (!self::hasRole('MEMBER')) {
            return null;
        }

        return self::getUserId();
    }

    // 9. Lấy mã nhân viên nội bộ.
    public static function getEmployeeId(): ?int
    {
        if (!self::hasRole('ADMIN', 'SALES', 'WAREHOUSE')) {
            return null;
        }

        return self::getUserId();
    }

    // 10. Tạo và lấy CSRF Token dùng chung cho các form POST.
    public static function csrfToken(): string
    {
        self::start();

        if (!isset($_SESSION['csrf_token'])
            || !is_string($_SESSION['csrf_token'])
            || strlen($_SESSION['csrf_token']) !== 64) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    // 11. Kiểm tra CSRF Token gửi từ biểu mẫu.
    public static function checkCsrf($token): bool
    {
        self::start();

        $sessionToken = $_SESSION['csrf_token'] ?? '';

        return is_string($token)
            && is_string($sessionToken)
            && strlen($sessionToken) === 64
            && hash_equals($sessionToken, $token);
    }

    // 12. Đăng xuất và xóa Session.
    public static function logout(): void
    {
        self::start();

        // Xóa toàn bộ dữ liệu Session.
        $_SESSION = [];

        // Xóa cookie Session trên trình duyệt.
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(session_name(), '', [
                'expires' => time() - 3600,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax'
            ]);
        }

        // Hủy Session trên máy chủ.
        session_destroy();
    }
}