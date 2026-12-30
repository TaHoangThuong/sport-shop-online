<?php

require_once __DIR__ . '/../libs/DbConnection.php';
require_once __DIR__ . '/../libs/Session.php';
require_once __DIR__ . '/../models/Customer.php';

class CustomerService
{
    private PDO $db;
    private int $customerId;

    public function __construct(string $role = 'MEMBER')
    {
        // Chỉ Member được quản lý thông tin cá nhân.
        if ($role !== 'MEMBER' || !Session::hasRole('MEMBER')) {
            throw new RuntimeException('Bạn không có quyền truy cập.');
        }

        // Lấy mã khách hàng từ Session.
        // Không nhận mã khách hàng từ URL hoặc biểu mẫu.
        $customerId = Session::getCustomerId();

        if (!$customerId || $customerId <= 0) {
            throw new RuntimeException('Bạn chưa đăng nhập.');
        }

        $this->customerId = $customerId;

        // Kết nối bằng SQL Login login_web_member.
        $this->db = DbConnection::connect('MEMBER');
    }

    // 1. Lấy thông tin cá nhân của Member.
    public function getProfile(): ?Customer
    {
        $sql = "
            SELECT MaKH,
                   HoTen,
                   SoDienThoai,
                   DiaChiMacDinh,
                   TenDangNhap
            FROM dbo.KhachHang
            WHERE MaKH = ?
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$this->customerId]);

        $data = $stmt->fetch();

        if (!$data) {
            return null;
        }

        return new Customer($data);
    }

    // 2. Cập nhật thông tin cá nhân của Member.
    public function updateProfile(
        string $fullName,
        string $phone,
        ?string $address = null
    ): bool {
        // Chuẩn hóa dữ liệu.
        $fullName = trim($fullName);
        $phone = trim($phone);
        $address = trim($address ?? '');

        // Kiểm tra họ tên.
        if ($fullName === '') {
            throw new InvalidArgumentException(
                'Họ tên không được để trống.'
            );
        }

        if (!preg_match('/^[^\x00-\x1F\x7F]{1,120}$/uD', $fullName)) {
            throw new InvalidArgumentException(
                'Họ tên không hợp lệ hoặc vượt quá 120 ký tự.'
            );
        }

        // Kiểm tra số điện thoại.
        if (!preg_match('/^\+?[0-9]{8,15}$/D', $phone)) {
            throw new InvalidArgumentException(
                'Số điện thoại không hợp lệ.'
            );
        }

        // Kiểm tra địa chỉ.
        if (!preg_match('/^[^\x00-\x1F\x7F]{0,250}$/uD', $address)) {
            throw new InvalidArgumentException(
                'Địa chỉ không hợp lệ hoặc vượt quá 250 ký tự.'
            );
        }

        // Địa chỉ không bắt buộc.
        if ($address === '') {
            $address = null;
        }

        // Member chỉ được cập nhật ba cột đã được cấp quyền
        // trong file 06_security_roles.sql.
        // Không thay đổi TenDangNhap hoặc MatKhauHash.
        $sql = "
            UPDATE dbo.KhachHang
            SET HoTen = ?,
                SoDienThoai = ?,
                DiaChiMacDinh = ?
            WHERE MaKH = ?
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            $fullName,
            $phone,
            $address,
            $this->customerId
        ]);

        return $stmt->rowCount() > 0;
    }
}