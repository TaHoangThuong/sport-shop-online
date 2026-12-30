<?php

// Model biểu diễn dữ liệu bảng KhachHang.
class Customer
{
    public ?int $MaKH;
    public ?string $HoTen;
    public ?string $SoDienThoai;
    public ?string $DiaChiMacDinh;
    public ?string $TenDangNhap;

    // Khách hàng chưa đăng ký có thể không có mật khẩu.
    private ?string $MatKhauHash;

    public function __construct(array $data = [])
    {
        $this->MaKH = isset($data['MaKH'])
            ? (int) $data['MaKH']
            : null;

        $this->HoTen = $data['HoTen'] ?? null;
        $this->SoDienThoai = $data['SoDienThoai'] ?? null;
        $this->DiaChiMacDinh = $data['DiaChiMacDinh'] ?? null;
        $this->TenDangNhap = $data['TenDangNhap'] ?? null;
        $this->MatKhauHash = $data['MatKhauHash'] ?? null;
    }

    // Kiểm tra khách hàng đã có tài khoản thành viên hay chưa.
    public function isMember(): bool
    {
        return $this->TenDangNhap !== null
            && trim($this->TenDangNhap) !== ''
            && $this->MatKhauHash !== null
            && $this->MatKhauHash !== '';
    }

    // Kiểm tra mật khẩu khi đăng nhập.
    public function verifyPassword(string $password): bool
    {
        return $this->isMember()
            && password_verify($password, $this->MatKhauHash);
    }

    // Lấy dữ liệu đăng nhập sau khi AuthService xác thực thành công.
    // MEMBER là vai trò cố định, không lưu trong bảng VaiTro.
    public function getLoginData(): ?array
    {
        if ($this->MaKH === null
            || $this->MaKH <= 0
            || !$this->isMember()) {
            return null;
        }

        return [
            'id' => $this->MaKH,
            'username' => $this->TenDangNhap,
            'role' => 'MEMBER'
        ];
    }
}