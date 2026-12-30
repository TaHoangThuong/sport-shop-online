<?php

require_once __DIR__ . '/../libs/DbConnection.php';
require_once __DIR__ . '/../models/Employee.php';
require_once __DIR__ . '/../models/Customer.php';

// Xác thực tài khoản nhân viên, khách hàng và đăng ký thành viên.
class AuthService
{
    private PDO $db;

    // AuthService chỉ sử dụng SQL Login kỹ thuật AUTH.
    public function __construct(string $role = 'AUTH')
    {
        if ($role !== 'AUTH') {
            throw new InvalidArgumentException(
                'AuthService chỉ sử dụng kết nối AUTH.'
            );
        }

        $this->db = DbConnection::connect('AUTH');
    }

    // 1. Đăng nhập nhân viên: ADMIN, SALES, WAREHOUSE.
    public function loginEmployee(
        string $username,
        string $password
    ): ?array {
        $username = trim($username);

        if ($username === ''
            || $password === ''
            || strlen($password) > 72
            || strpos($password, "\0") !== false) {
            return null;
        }

        // Chỉ truy vấn các cột được cấp quyền cho role_web_auth.
        $sql = "
            SELECT nd.MaND,
                   nd.TenDangNhap,
                   nd.MatKhauHash,
                   nd.MaVaiTro,
                   nd.TrangThai,
                   vt.MaCode
            FROM dbo.NguoiDung AS nd
            INNER JOIN dbo.VaiTro AS vt
                ON nd.MaVaiTro = vt.MaVaiTro
            WHERE nd.TenDangNhap = ?
              AND nd.TrangThai = 1
              AND vt.MaCode IN ('ADMIN', 'SALES', 'WAREHOUSE')
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$username]);

        $data = $stmt->fetch();

        // Không tìm thấy tài khoản nhân viên.
        if (!$data) {
            return null;
        }

        // Chuyển dữ liệu truy vấn thành đối tượng Employee.
        $employee = new Employee($data);

        // Kiểm tra mật khẩu, trạng thái và vai trò.
        if (!$employee->verifyPassword($password)) {
            return null;
        }

        // Chỉ trả về id, username và role.
        return $employee->getLoginData();
    }

    // 2. Đăng nhập khách hàng thành viên.
    public function loginMember(
        string $username,
        string $password
    ): ?array {
        $username = trim($username);

        if ($username === ''
            || $password === ''
            || strlen($password) > 72
            || strpos($password, "\0") !== false) {
            return null;
        }

        $sql = "
            SELECT MaKH,
                   TenDangNhap,
                   MatKhauHash
            FROM dbo.KhachHang
            WHERE TenDangNhap = ?
              AND MatKhauHash IS NOT NULL
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$username]);

        $data = $stmt->fetch();

        if (!$data) {
            return null;
        }

        // Chuyển dữ liệu truy vấn thành đối tượng Customer.
        $customer = new Customer($data);

        // Kiểm tra mật khẩu khách hàng.
        if (!$customer->verifyPassword($password)) {
            return null;
        }

        return $customer->getLoginData();
    }

    // 3. Kiểm tra tên đăng nhập thành viên đã tồn tại chưa.
    public function memberUsernameExists(string $username): bool
    {
        $sql = "
            SELECT TOP (1) TenDangNhap
            FROM dbo.KhachHang
            WHERE TenDangNhap = ?
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([trim($username)]);

        return $stmt->fetchColumn() !== false;
    }

    // 4. Đăng ký tài khoản thành viên mới.
    public function registerMember(
        string $username,
        string $password,
        string $fullName,
        string $phone,
        ?string $address = null
    ): bool {
        // Chuẩn hóa dữ liệu đầu vào.
        $username = trim($username);
        $fullName = trim($fullName);
        $phone = trim($phone);
        $address = $address !== null ? trim($address) : null;
        $address = $address === '' ? null : $address;

        // Kiểm tra tên đăng nhập.
        if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/D', $username)) {
            throw new InvalidArgumentException(
                'Tên đăng nhập phải có từ 3 đến 50 ký tự hợp lệ.'
            );
        }

        // Kiểm tra mật khẩu.
        if (strlen($password) < 8
            || strlen($password) > 72
            || strpos($password, "\0") !== false) {
            throw new InvalidArgumentException(
                'Mật khẩu phải có từ 8 đến 72 byte hợp lệ.'
            );
        }

        // Kiểm tra họ tên.
        if (!preg_match('/^[^\x00-\x1F\x7F]{1,120}$/uD', $fullName)) {
            throw new InvalidArgumentException(
                'Họ tên phải có từ 1 đến 120 ký tự hợp lệ.'
            );
        }

        // Kiểm tra số điện thoại.
        if (!preg_match('/^\+?[0-9]{8,15}$/D', $phone)) {
            throw new InvalidArgumentException(
                'Số điện thoại không hợp lệ.'
            );
        }

        // Kiểm tra địa chỉ nếu người dùng nhập.
        if ($address !== null
            && !preg_match('/^[^\x00-\x1F\x7F]{1,250}$/uD', $address)) {
            throw new InvalidArgumentException(
                'Địa chỉ không hợp lệ hoặc vượt quá 250 ký tự.'
            );
        }

        // Không cho đăng ký trùng tên đăng nhập.
        if ($this->memberUsernameExists($username)) {
            return false;
        }

        // Băm mật khẩu trước khi lưu vào CSDL.
        $hash = password_hash($password, PASSWORD_BCRYPT);

        if ($hash === false) {
            throw new RuntimeException('Không thể xử lý mật khẩu.');
        }

        // Tạo đối tượng Customer chứa thông tin đăng ký.
        $customer = new Customer([
            'HoTen' => $fullName,
            'SoDienThoai' => $phone,
            'DiaChiMacDinh' => $address,
            'TenDangNhap' => $username
        ]);

        // Thêm thành viên mới vào bảng KhachHang.
        $sql = "
            INSERT INTO dbo.KhachHang (
                HoTen,
                SoDienThoai,
                DiaChiMacDinh,
                TenDangNhap,
                MatKhauHash
            )
            VALUES (?, ?, ?, ?, ?)
        ";

        $stmt = $this->db->prepare($sql);

        try {
            return $stmt->execute([
                $customer->HoTen,
                $customer->SoDienThoai,
                $customer->DiaChiMacDinh,
                $customer->TenDangNhap,
                $hash
            ]);

        } catch (PDOException $e) {
            // Xử lý trường hợp hai yêu cầu đăng ký cùng tên đăng nhập.
            $errorCode = (int) ($e->errorInfo[1] ?? 0);

            if (in_array($errorCode, [2601, 2627], true)) {
                return false;
            }

            // Các lỗi khác để Controller hoặc Router xử lý.
            throw $e;
        }
    }

    // 5. Kiểm tra lại trạng thái và vai trò hiện tại của nhân viên.
    // Dùng trước khi thực hiện chức năng quản trị, bán hàng hoặc nhập kho.
    public function getActiveEmployee(int $employeeId): ?array
    {
        if ($employeeId <= 0) {
            return null;
        }

        // Không cần đọc mật khẩu khi kiểm tra lại quyền.
        $sql = "
            SELECT nd.MaND,
                   nd.TenDangNhap,
                   nd.MaVaiTro,
                   nd.TrangThai,
                   vt.MaCode
            FROM dbo.NguoiDung AS nd
            INNER JOIN dbo.VaiTro AS vt
                ON nd.MaVaiTro = vt.MaVaiTro
            WHERE nd.MaND = ?
              AND nd.TrangThai = 1
              AND vt.MaCode IN ('ADMIN', 'SALES', 'WAREHOUSE')
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$employeeId]);

        $data = $stmt->fetch();

        if (!$data) {
            return null;
        }

        $employee = new Employee($data);

        return $employee->getLoginData();
    }
}