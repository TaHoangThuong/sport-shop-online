<!-- View xác nhận đơn hàng đã được tạo thành công.
     OrderController tự chọn layout main cho Member,
     layout admin cho Admin và Sales. -->

<?php

// Màu hiển thị trạng thái đơn hàng bằng Bootstrap.
$statusColors = [
    'CHO_XAC_NHAN' => 'warning',
    'DANG_GIAO'    => 'primary',
    'DA_GIAO'      => 'success',
    'DA_HUY'       => 'secondary'
];

$statusColor = $statusColors[$order->TrangThai] ?? 'secondary';

// Định dạng ngày đặt hàng.
$timestamp = strtotime($order->NgayDat ?? '');

$orderDate = $timestamp !== false
    ? date('d/m/Y H:i', $timestamp)
    : 'Không xác định';

?>

<!-- Thông báo lỗi -->
<?php if ($error !== ''): ?>

    <div class="alert alert-danger">
        <?= htmlspecialchars($error) ?>
    </div>

<?php endif; ?>

<!-- Thông báo tạo đơn thành công -->
<div class="card border-0 shadow-sm rounded-3 text-center mb-4">
    <div class="card-body p-5">

        <?php if ($order->isPending()): ?>

            <div class="d-inline-flex justify-content-center
                        align-items-center rounded-circle
                        bg-success-subtle text-success
                        fw-bold display-5 mb-3"
                 style="width: 80px; height: 80px;">

                ✓

            </div>

            <h2 class="fw-bold text-success mb-3">
                Đặt hàng thành công!
            </h2>

        <?php else: ?>

            <h2 class="fw-bold mb-3">
                Thông tin đơn hàng đã tạo
            </h2>

        <?php endif; ?>

        <p class="text-secondary mb-3">
            Đơn hàng của bạn đã được ghi nhận vào hệ thống.
        </p>

        <h5 class="fw-bold">
            Mã đơn hàng: #<?= $order->MaDH ?>
        </h5>

        <!-- Sử dụng phương thức getStatusName() của Model Order -->
        <span class="badge text-bg-<?= $statusColor ?> fs-6 mt-2">
            <?= htmlspecialchars($order->getStatusName()) ?>
        </span>

        <p class="small text-secondary mt-3 mb-0">
            Ngày đặt: <?= htmlspecialchars($orderDate) ?>
        </p>

    </div>
</div>

<div class="row g-4">

    <!-- CỘT TRÁI: DANH SÁCH SẢN PHẨM ĐÃ ĐẶT -->
    <div class="col-12 col-lg-7">

        <div class="card border-0 shadow-sm rounded-3">

            <div class="card-body p-4">

                <h5 class="fw-bold mb-4">
                    Sản phẩm đã đặt
                </h5>

                <?php if (empty($items)): ?>

                    <div class="alert alert-info mb-0">
                        Chưa có thông tin chi tiết đơn hàng.
                    </div>

                <?php else: ?>

                    <div class="table-responsive">

                        <table class="table table-hover align-middle mb-0">

                            <thead class="table-light">
                                <tr>
                                    <th>Sản phẩm</th>
                                    <th class="text-end">Đơn giá</th>
                                    <th class="text-center">SL</th>
                                    <th class="text-end">Thành tiền</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($items as $item): ?>

                                    <tr>

                                        <!-- Thông tin sản phẩm -->
                                        <td>

                                            <!-- Sử dụng Model OrderItem -->
                                            <strong>
                                                <?= htmlspecialchars(
                                                    $item->getProductName()
                                                ) ?>
                                            </strong>

                                            <?php if ($item->Size !== null
                                                && $item->MauSac !== null): ?>

                                                <div class="small text-secondary mt-1">

                                                    Size:
                                                    <?= htmlspecialchars($item->Size) ?>

                                                    |
                                                    Màu:
                                                    <?= htmlspecialchars($item->MauSac) ?>

                                                </div>

                                            <?php endif; ?>

                                            <?php if ($item->SKU_BienThe !== null): ?>

                                                <div class="small text-secondary">
                                                    SKU:
                                                    <?= htmlspecialchars($item->SKU_BienThe) ?>
                                                </div>

                                            <?php endif; ?>

                                        </td>

                                        <!-- Đơn giá đã chốt trong CSDL -->
                                        <td class="text-end text-nowrap">

                                            <?= number_format(
                                                (float)$item->DonGia,
                                                0, ',', '.'
                                            ) ?> ₫

                                        </td>

                                        <!-- Số lượng -->
                                        <td class="text-center">

                                            <?= $item->SoLuong ?>

                                        </td>

                                        <!-- Thành tiền -->
                                        <td class="text-end fw-bold text-nowrap">

                                            <?= number_format(
                                                (float)$item->ThanhTien,
                                                0, ',', '.'
                                            ) ?> ₫

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </div>

    <!-- CỘT PHẢI: THÔNG TIN GIAO HÀNG -->
    <div class="col-12 col-lg-5">

        <div class="card border-0 shadow-sm rounded-3">

            <div class="card-body p-4">

                <h5 class="fw-bold mb-4">
                    Thông tin giao hàng
                </h5>

                <!-- Tên khách hàng -->
                <p class="text-secondary small mb-1">
                    Khách hàng
                </p>

                <p class="fw-semibold">
                    <?= htmlspecialchars($order->TenKH) ?>
                </p>

                <!-- Số điện thoại -->
                <p class="text-secondary small mb-1">
                    Số điện thoại
                </p>

                <p>
                    <?= htmlspecialchars($order->SoDienThoai) ?>
                </p>

                <!-- Địa chỉ giao hàng -->
                <p class="text-secondary small mb-1">
                    Địa chỉ giao hàng
                </p>

                <p class="text-break">
                    <?= htmlspecialchars($order->DiaChiGiao) ?>
                </p>

                <!-- Phương thức thanh toán -->
                <p class="text-secondary small mb-1">
                    Phương thức thanh toán
                </p>

                <p class="fw-semibold">
                    <?= htmlspecialchars($order->getPaymentMethodName()) ?>
                </p>

                <?php if ($order->PhuongThucTT === 'CHUYEN_KHOAN'): ?>

                    <div class="alert alert-info small">
                        Đã ghi nhận phương thức chuyển khoản,
                        chưa xác nhận thanh toán.
                    </div>

                <?php endif; ?>

                <hr>

                <!-- Phí vận chuyển -->
                <div class="d-flex justify-content-between mb-3">

                    <span class="text-secondary">
                        Phí vận chuyển
                    </span>

                    <strong>
                        <?= number_format(
                            (float)$order->PhiShip,
                            0, ',', '.'
                        ) ?> ₫
                    </strong>

                </div>

                <!-- Tổng tiền chính thức đã lưu trong CSDL -->
                <p class="text-secondary mb-1">
                    Tổng tiền đơn hàng
                </p>

                <h3 class="fw-bold text-success text-break mb-0">

                    <?= number_format(
                        (float)$order->TongTien,
                        0, ',', '.'
                    ) ?> ₫

                </h3>

            </div>

        </div>

    </div>

</div>

<!-- Các nút điều hướng -->
<div class="d-flex justify-content-center flex-wrap gap-3 mt-4">

    <!-- Xem chi tiết đơn vừa tạo -->
    <a href="index.php?controller=order&action=detail&id=<?= $order->MaDH ?>"
       class="btn btn-primary">

        Xem chi tiết đơn hàng

    </a>

    <?php if ($isMember): ?>

        <a href="index.php?controller=order&action=myOrders"
           class="btn btn-outline-primary">

            Đơn hàng của tôi

        </a>

        <a href="index.php?controller=catalog&action=index"
           class="btn btn-outline-secondary">

            Tiếp tục mua sắm

        </a>

    <?php else: ?>

        <a href="index.php?controller=order&action=manage"
           class="btn btn-outline-primary">

            Quản lý đơn hàng

        </a>

        <a href="index.php?controller=order&action=pos"
           class="btn btn-outline-secondary">

            Lập đơn hàng mới

        </a>

    <?php endif; ?>

</div>