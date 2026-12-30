<?php

// Model biểu diễn bảng AuditLog trong CSDL.
// Dùng để hiển thị nhật ký thay đổi giá bán,
// giá vốn và số lượng tồn kho.
class AuditLog
{
    // Các thuộc tính tương ứng với bảng AuditLog.
    public ?string $MaLog;
    public ?string $ThoiGian;
    public ?string $SqlUser;
    public ?string $DoiTuong;
    public ?string $HanhDong;
    public ?string $GiaTriCu;
    public ?string $GiaTriMoi;

    public function __construct(array $data = [])
    {
        // MaLog có kiểu BIGINT trong SQL Server.
        // Dùng string để tránh tràn số nguyên trong PHP.
        $this->MaLog = isset($data['MaLog'])
            ? (string)$data['MaLog'] : null;

        $this->ThoiGian = $data['ThoiGian'] ?? null;

        // Tên tài khoản SQL Login thực hiện thao tác.
        $this->SqlUser = $data['SqlUser'] ?? null;

        // Đối tượng bị thay đổi, ví dụ:
        // SanPham.GiaBan (MaSP=1)
        // BienTheSanPham.SoLuongTon (MaBienThe=2)
        $this->DoiTuong = $data['DoiTuong'] ?? null;

        // Các Trigger hiện tại ghi nhận INSERT và UPDATE.
        $this->HanhDong = $data['HanhDong'] ?? null;

        // Giá trị cũ có thể là NULL khi thêm mới biến thể.
        $this->GiaTriCu = $data['GiaTriCu'] ?? null;

        $this->GiaTriMoi = $data['GiaTriMoi'] ?? null;
    }

    // Kiểm tra hành động thêm mới.
    public function isInsert(): bool
    {
        return $this->HanhDong === 'INSERT';
    }

    // Kiểm tra hành động cập nhật.
    public function isUpdate(): bool
    {
        return $this->HanhDong === 'UPDATE';
    }

    // Chuyển mã hành động sang tiếng Việt để hiển thị trên View.
    public function getActionName(): string
    {
        $actions = [
            'INSERT' => 'Thêm mới',
            'UPDATE' => 'Cập nhật'
        ];

        return $actions[$this->HanhDong] ?? 'Không xác định';
    }
}
