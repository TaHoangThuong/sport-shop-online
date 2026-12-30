<?php

// Model biểu diễn bảng PhieuNhap trong CSDL.
class ImportReceipt
{
    public ?int $MaPN;
    public ?int $MaNV;
    public ?string $NhaCungCap;
    public ?string $NgayNhap;
    public ?string $TongTien;

    public function __construct(array $data = [])
    {
        $this->MaPN = isset($data['MaPN'])
            ? (int)$data['MaPN'] : null;

        $this->MaNV = isset($data['MaNV'])
            ? (int)$data['MaNV'] : null;

        $this->NhaCungCap = $data['NhaCungCap'] ?? null;

        $this->NgayNhap = $data['NgayNhap'] ?? null;

        // Dùng string cho cột DECIMAL để giữ độ chính xác.
        // Tổng tiền được tính trong sp_NhapKho_BienThe.
        $this->TongTien = isset($data['TongTien'])
            ? (string)$data['TongTien'] : null;
    }
}

// Model biểu diễn bảng ChiTietPhieuNhap trong CSDL.
class ImportItem
{
    // Các thuộc tính tương ứng với bảng ChiTietPhieuNhap.
    // Khóa chính kép gồm MaPN và MaBienThe.
    public ?int $MaPN;
    public ?int $MaBienThe;
    public ?int $SoLuong;
    public ?string $DonGiaNhap;

    // Các thuộc tính bổ sung khi truy vấn kết hợp
    // BienTheSanPham và vw_SanPham_CongKhai.
    public ?int $MaSP;
    public ?string $TenSP;
    public ?string $SKU_BienThe;
    public ?string $Size;
    public ?string $MauSac;

    // Thành tiền được tính trong câu truy vấn SQL.
    public ?string $ThanhTien;

    public function __construct(array $data = [])
    {
        $this->MaPN = isset($data['MaPN'])
            ? (int)$data['MaPN'] : null;

        $this->MaBienThe = isset($data['MaBienThe'])
            ? (int)$data['MaBienThe'] : null;

        $this->SoLuong = isset($data['SoLuong'])
            ? (int)$data['SoLuong'] : null;

        // Đơn giá nhập tại thời điểm lập phiếu nhập.
        // Không sử dụng giá vốn hiện tại của sản phẩm.
        $this->DonGiaNhap = isset($data['DonGiaNhap'])
            ? (string)$data['DonGiaNhap'] : null;

        $this->MaSP = isset($data['MaSP'])
            ? (int)$data['MaSP'] : null;

        $this->TenSP = $data['TenSP'] ?? null;

        $this->SKU_BienThe = $data['SKU_BienThe'] ?? null;

        $this->Size = $data['Size'] ?? null;

        $this->MauSac = $data['MauSac'] ?? null;

        // ThanhTien = SoLuong * DonGiaNhap.
        $this->ThanhTien = isset($data['ThanhTien'])
            ? (string)$data['ThanhTien'] : null;
    }

    // Lấy tên sản phẩm để hiển thị trên View.
    // Vẫn hiển thị được lịch sử nhập kho khi sản phẩm ngừng kinh doanh.
    public function getProductName(): string
    {
        if ($this->TenSP !== null) {
            return $this->TenSP;
        }

        if ($this->MaSP !== null) {
            return 'Sản phẩm #' . $this->MaSP;
        }

        if ($this->MaBienThe !== null) {
            return 'Biến thể #' . $this->MaBienThe;
        }

        return 'Không xác định';
    }
}
