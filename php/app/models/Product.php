<?php

// Model biểu diễn bảng DanhMuc trong CSDL.
class Category
{
    public ?int $MaDM;
    public ?string $TenDM;
    public ?int $TrangThai;

    public function __construct(array $data = [])
    {
        $this->MaDM = isset($data['MaDM'])
            ? (int)$data['MaDM'] : null;

        $this->TenDM = $data['TenDM'] ?? null;

        $this->TrangThai = isset($data['TrangThai'])
            ? (int)$data['TrangThai'] : null;
    }

    // Kiểm tra danh mục có đang hoạt động hay không.
    // Sử dụng khi truy vấn có lấy cột TrangThai.
    public function isActive(): bool
    {
        return $this->TrangThai === 1;
    }
}

// Model biểu diễn bảng SanPham trong CSDL.
class Product
{
    // Các thuộc tính tương ứng với bảng SanPham.
    public ?int $MaSP;
    public ?int $MaDM;
    public ?string $MaSKU;
    public ?string $TenSP;
    public ?string $GiaVon;
    public ?string $GiaBan;
    public ?int $TrangThai;

    // Các thuộc tính bổ sung khi truy vấn danh mục
    // và tổng hợp dữ liệu từ vw_SanPham_CongKhai.
    public ?string $TenDM;
    public ?string $GiaThapNhat;
    public ?string $GiaCaoNhat;
    public ?int $TongSoLuongTon;
    public ?int $SoBienThe;

    public function __construct(array $data = [])
    {
        $this->MaSP = isset($data['MaSP'])
            ? (int)$data['MaSP'] : null;

        $this->MaDM = isset($data['MaDM'])
            ? (int)$data['MaDM'] : null;

        $this->MaSKU = $data['MaSKU'] ?? null;
        $this->TenSP = $data['TenSP'] ?? null;

        // Dùng string cho các cột DECIMAL để giữ độ chính xác.
        $this->GiaVon = isset($data['GiaVon'])
            ? (string)$data['GiaVon'] : null;

        $this->GiaBan = isset($data['GiaBan'])
            ? (string)$data['GiaBan'] : null;

        $this->TrangThai = isset($data['TrangThai'])
            ? (int)$data['TrangThai'] : null;

        $this->TenDM = $data['TenDM'] ?? null;

        $this->GiaThapNhat = isset($data['GiaThapNhat'])
            ? (string)$data['GiaThapNhat'] : null;

        $this->GiaCaoNhat = isset($data['GiaCaoNhat'])
            ? (string)$data['GiaCaoNhat'] : null;

        $this->TongSoLuongTon = isset($data['TongSoLuongTon'])
            ? (int)$data['TongSoLuongTon'] : null;

        $this->SoBienThe = isset($data['SoBienThe'])
            ? (int)$data['SoBienThe'] : null;
    }

    // Kiểm tra trạng thái hoạt động khi truy vấn có cột TrangThai.
    public function isActive(): bool
    {
        return $this->TrangThai === 1;
    }

    // Kiểm tra sản phẩm còn hàng dựa trên tổng tồn kho các biến thể.
    public function hasStock(): bool
    {
        return $this->TongSoLuongTon !== null
            && $this->TongSoLuongTon > 0;
    }
}

// Model biểu diễn bảng BienTheSanPham trong CSDL.
class ProductVariant
{
    // Các thuộc tính tương ứng với bảng BienTheSanPham.
    public ?int $MaBienThe;
    public ?int $MaSP;
    public ?string $SKU_BienThe;
    public ?string $Size;
    public ?string $MauSac;
    public ?string $ChenhLechGia;
    public ?int $SoLuongTon;
    public ?int $TrangThai;

    // Các thuộc tính bổ sung từ vw_SanPham_CongKhai.
    public ?string $GiaBanHienThi;
    public ?string $MaSKU;
    public ?string $TenSP;
    public ?int $MaDM;
    public ?string $TenDM;

    public function __construct(array $data = [])
    {
        $this->MaBienThe = isset($data['MaBienThe'])
            ? (int)$data['MaBienThe'] : null;

        $this->MaSP = isset($data['MaSP'])
            ? (int)$data['MaSP'] : null;

        $this->SKU_BienThe = $data['SKU_BienThe'] ?? null;
        $this->Size = $data['Size'] ?? null;
        $this->MauSac = $data['MauSac'] ?? null;

        $this->ChenhLechGia = isset($data['ChenhLechGia'])
            ? (string)$data['ChenhLechGia'] : null;

        $this->SoLuongTon = isset($data['SoLuongTon'])
            ? (int)$data['SoLuongTon'] : null;

        $this->TrangThai = isset($data['TrangThai'])
            ? (int)$data['TrangThai'] : null;

        // GiaBanHienThi = GiaBan + ChenhLechGia,
        // được tính trực tiếp trong View của SQL Server.
        $this->GiaBanHienThi = isset($data['GiaBanHienThi'])
            ? (string)$data['GiaBanHienThi'] : null;

        $this->MaSKU = $data['MaSKU'] ?? null;
        $this->TenSP = $data['TenSP'] ?? null;

        $this->MaDM = isset($data['MaDM'])
            ? (int)$data['MaDM'] : null;

        $this->TenDM = $data['TenDM'] ?? null;
    }

    // Kiểm tra trạng thái hoạt động khi truy vấn có cột TrangThai.
    public function isActive(): bool
    {
        return $this->TrangThai === 1;
    }

    // Kiểm tra biến thể còn hàng hay không.
    public function hasStock(): bool
    {
        return $this->SoLuongTon !== null
            && $this->SoLuongTon > 0;
    }

    // Kiểm tra số lượng khách hàng muốn mua.
    // Stored Procedure vẫn phải kiểm tra lại tồn kho khi đặt hàng.
    public function hasEnoughStock(int $quantity): bool
    {
        return $quantity > 0
            && $this->SoLuongTon !== null
            && $this->SoLuongTon >= $quantity;
    }
}
