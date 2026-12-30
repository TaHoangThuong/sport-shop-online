<?php

// Model biểu diễn dữ liệu bảng VaiTro.
class Role
{
    public ?int $MaVaiTro;
    public ?string $MaCode;
    public ?string $TenVaiTro;

    public function __construct(array $data = [])
    {
        $this->MaVaiTro = isset($data['MaVaiTro'])
            ? (int) $data['MaVaiTro']
            : null;

        $this->MaCode = $data['MaCode'] ?? null;
        $this->TenVaiTro = $data['TenVaiTro'] ?? null;
    }

    // Kiểm tra vai trò của nhân viên nội bộ.
    public function isInternal(): bool
    {
        return in_array($this->MaCode, [
            'ADMIN',
            'SALES',
            'WAREHOUSE'
        ], true);
    }
}

// Model biểu diễn dữ liệu bảng NguoiDung.
class Employee
{
    public ?int $MaND;
    public ?string $TenDangNhap;
    public ?string $HoTen;
    public ?string $LuongCoBan;
    public ?int $MaVaiTro;
    public ?string $SqlLoginName;
    public ?int $TrangThai;

    // Không công khai mật khẩu đã băm.
    private ?string $MatKhauHash;

    // Vai trò lấy từ bảng VaiTro khi truy vấn JOIN.
    public ?Role $VaiTro;

    public function __construct(array $data = [])
    {
        $this->MaND = isset($data['MaND'])
            ? (int) $data['MaND']
            : null;

        $this->TenDangNhap = $data['TenDangNhap'] ?? null;
        $this->MatKhauHash = $data['MatKhauHash'] ?? null;
        $this->HoTen = $data['HoTen'] ?? null;

        // Giữ DECIMAL dưới dạng chuỗi để tránh sai số.
        $this->LuongCoBan = isset($data['LuongCoBan'])
            ? (string) $data['LuongCoBan']
            : null;

        $this->MaVaiTro = isset($data['MaVaiTro'])
            ? (int) $data['MaVaiTro']
            : null;

        $this->SqlLoginName = $data['SqlLoginName'] ?? null;

        $this->TrangThai = isset($data['TrangThai'])
            ? (int) $data['TrangThai']
            : null;

        // Tạo đối tượng Role nếu truy vấn có lấy MaCode.
        $this->VaiTro = isset($data['MaCode'])
            ? new Role($data)
            : null;
    }

    // Kiểm tra tài khoản nhân viên đang hoạt động.
    public function isActive(): bool
    {
        return $this->TrangThai === 1;
    }

    // Kiểm tra mật khẩu và trạng thái tài khoản.
    public function verifyPassword(string $password): bool
    {
        return $this->isActive()
            && $this->VaiTro !== null
            && $this->VaiTro->isInternal()
            && $this->MatKhauHash !== null
            && password_verify($password, $this->MatKhauHash);
    }

    // Lấy thông tin đăng nhập để AuthService truyền sang Controller.
    // Không trả mật khẩu đã băm.
    // AuthService cần truy vấn MaND, TenDangNhap, TrangThai và MaCode.
    public function getLoginData(): ?array
    {
        if ($this->MaND === null
            || $this->MaND <= 0
            || $this->TenDangNhap === null
            || trim($this->TenDangNhap) === ''
            || !$this->isActive()
            || $this->VaiTro === null
            || !$this->VaiTro->isInternal()) {
            return null;
        }

        return [
            'id' => $this->MaND,
            'username' => $this->TenDangNhap,
            'role' => $this->VaiTro->MaCode
        ];
    }
}
