<?php

// Model biểu diễn bảng DonHangOnline trong CSDL.
class Order
{
    // Các thuộc tính tương ứng với bảng DonHangOnline.
    public ?int $MaDH;
    public ?int $MaKH;
    public ?int $MaNV_XuLy;
    public ?string $NgayDat;
    public ?string $DiaChiGiao;
    public ?string $PhuongThucTT;
    public ?string $PhiShip;
    public ?string $MaVanDon;
    public ?string $TongTien;
    public ?string $TrangThai;

    // Các thuộc tính bổ sung khi JOIN với bảng KhachHang.
    public ?string $TenKH;
    public ?string $SoDienThoai;

    public function __construct(array $data = [])
    {
        $this->MaDH = isset($data['MaDH'])
            ? (int)$data['MaDH'] : null;

        $this->MaKH = isset($data['MaKH'])
            ? (int)$data['MaKH'] : null;

        $this->MaNV_XuLy = isset($data['MaNV_XuLy'])
            ? (int)$data['MaNV_XuLy'] : null;

        $this->NgayDat = $data['NgayDat'] ?? null;
        $this->DiaChiGiao = $data['DiaChiGiao'] ?? null;
        $this->PhuongThucTT = $data['PhuongThucTT'] ?? null;

        // Dùng string cho các cột DECIMAL để giữ độ chính xác.
        $this->PhiShip = isset($data['PhiShip'])
            ? (string)$data['PhiShip'] : null;

        $this->MaVanDon = $data['MaVanDon'] ?? null;

        $this->TongTien = isset($data['TongTien'])
            ? (string)$data['TongTien'] : null;

        $this->TrangThai = $data['TrangThai'] ?? null;

        $this->TenKH = $data['TenKH'] ?? null;
        $this->SoDienThoai = $data['SoDienThoai'] ?? null;
    }

    // Kiểm tra đơn hàng đang chờ xác nhận.
    // Chỉ đơn hàng chờ xác nhận mới được sửa hoặc hủy.
    public function isPending(): bool
    {
        return $this->TrangThai === 'CHO_XAC_NHAN';
    }

    // Kiểm tra đơn hàng đang giao.
    public function isShipping(): bool
    {
        return $this->TrangThai === 'DANG_GIAO';
    }

    // Kiểm tra đơn hàng đã giao thành công.
    public function isDelivered(): bool
    {
        return $this->TrangThai === 'DA_GIAO';
    }

    // Kiểm tra đơn hàng đã hủy.
    public function isCancelled(): bool
    {
        return $this->TrangThai === 'DA_HUY';
    }

    // Chuyển mã trạng thái sang tiếng Việt để hiển thị trên View.
    public function getStatusName(): string
    {
        $statuses = [
            'CHO_XAC_NHAN' => 'Chờ xác nhận',
            'DANG_GIAO'    => 'Đang giao',
            'DA_GIAO'      => 'Đã giao',
            'DA_HUY'       => 'Đã hủy'
        ];

        return $statuses[$this->TrangThai] ?? 'Không xác định';
    }

    // Chuyển mã phương thức thanh toán sang tiếng Việt.
    public function getPaymentMethodName(): string
    {
        $methods = [
            'COD'          => 'Thanh toán khi nhận hàng',
            'CHUYEN_KHOAN' => 'Chuyển khoản'
        ];

        return $methods[$this->PhuongThucTT] ?? 'Không xác định';
    }
}

// Model biểu diễn bảng ChiTietDonHang trong CSDL.
class OrderItem
{
    // Các thuộc tính tương ứng với bảng ChiTietDonHang.
    // Khóa chính kép gồm MaDH và MaBienThe.
    public ?int $MaDH;
    public ?int $MaBienThe;
    public ?int $SoLuong;
    public ?string $DonGia;

    // Các thuộc tính bổ sung khi truy vấn chi tiết đơn hàng
    // kết hợp với vw_SanPham_CongKhai.
    public ?int $MaSP;
    public ?string $TenSP;
    public ?string $SKU_BienThe;
    public ?string $Size;
    public ?string $MauSac;

    // Thành tiền được tính trong câu truy vấn SQL.
    public ?string $ThanhTien;

    public function __construct(array $data = [])
    {
        $this->MaDH = isset($data['MaDH'])
            ? (int)$data['MaDH'] : null;

        $this->MaBienThe = isset($data['MaBienThe'])
            ? (int)$data['MaBienThe'] : null;

        $this->SoLuong = isset($data['SoLuong'])
            ? (int)$data['SoLuong'] : null;

        // Đơn giá đã được chốt tại thời điểm đặt hàng,
        // không lấy giá bán hiện tại của sản phẩm.
        $this->DonGia = isset($data['DonGia'])
            ? (string)$data['DonGia'] : null;

        $this->MaSP = isset($data['MaSP'])
            ? (int)$data['MaSP'] : null;

        $this->TenSP = $data['TenSP'] ?? null;
        $this->SKU_BienThe = $data['SKU_BienThe'] ?? null;
        $this->Size = $data['Size'] ?? null;
        $this->MauSac = $data['MauSac'] ?? null;

        // ThanhTien = SoLuong * DonGia,
        // được tính trực tiếp trong câu truy vấn SQL.
        $this->ThanhTien = isset($data['ThanhTien'])
            ? (string)$data['ThanhTien'] : null;
    }

    // Lấy tên sản phẩm để hiển thị.
    // Vẫn hiển thị được lịch sử đơn hàng khi biến thể đã ngừng bán.
    public function getProductName(): string
    {
        if ($this->TenSP !== null) {
            return $this->TenSP;
        }

        return $this->MaBienThe !== null
            ? 'Biến thể #' . $this->MaBienThe
            : 'Không xác định';
    }
}
