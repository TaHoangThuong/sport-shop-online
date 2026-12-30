<!-- View chi tiết đơn hàng.
     Member sử dụng layout main.php.
     Admin và Sales sử dụng layout admin.php.
     Layout được OrderController lựa chọn tự động. -->

<?php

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

// Xác định trạng thái tiếp theo được phép chuyển.
$nextStatus = null;
$nextStatusName = '';

if ($order->isPending()) {

    $nextStatus = 'DANG_GIAO';
    $nextStatusName = 'Đang giao';

} elseif ($order->isShipping()) {

    $nextStatus = 'DA_GIAO';
    $nextStatusName = 'Đã giao';
}

?>

<!-- Tiêu đề trang -->
<div class="d-flex justify-content-between align-items-center
            flex-wrap gap-3 mb-4">

    <div>

        <div class="d-flex align-items-center flex-wrap gap-3 mb-2">

            <h2 class="fw-bold mb-0">
                Đơn hàng #<?= $order->MaDH ?>
            </h2>

            <span class="badge text-bg-<?= $statusColor ?> fs-6">
                <?= htmlspecialchars($order->getStatusName()) ?>
            </span>

        </div>

        <p class="text-secondary mb-0">
            Ngày đặt: <?= htmlspecialchars($orderDate) ?>
        </p>

    </div>

    <!-- Quay lại danh sách phù hợp với vai trò -->
    <?php if ($isMember): ?>

        <a href="index.php?controller=order&action=myOrders"
           class="btn btn-outline-secondary">

            Quay lại đơn hàng của tôi

        </a>

    <?php else: ?>

        <a href="index.php?controller=order&action=manage"
           class="btn btn-outline-secondary">

            Quay lại quản lý đơn hàng

        </a>

    <?php endif; ?>

</div>

<!-- Thông báo thành công -->
<?php if ($success !== ''): ?>

    <div class="alert alert-success">
        <?= htmlspecialchars($success) ?>
    </div>

<?php endif; ?>

<!-- Thông báo lỗi -->
<?php if ($error !== ''): ?>

    <div class="alert alert-danger">
        <?= htmlspecialchars($error) ?>
    </div>

<?php endif; ?>

<div class="row g-4">

    <!-- CỘT TRÁI: SẢN PHẨM VÀ THAO TÁC ĐƠN HÀNG -->
    <div class="col-12 col-lg-7">

        <!-- Danh sách sản phẩm trong đơn hàng -->
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-body p-4">

                <h5 class="fw-bold mb-4">
                    Sản phẩm trong đơn hàng
                </h5>

                <?php if (empty($items)): ?>

                    <div class="alert alert-info mb-0">
                        Không có thông tin chi tiết đơn hàng.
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

                                            <?php if ($item->MaSP !== null): ?>

                                                <a href="index.php?controller=catalog&action=detail&id=<?= $item->MaSP ?>"
                                                   class="fw-semibold text-dark text-decoration-none">

                                                    <?= htmlspecialchars(
                                                        $item->getProductName()
                                                    ) ?>

                                                </a>

                                            <?php else: ?>

                                                <strong>
                                                    <?= htmlspecialchars(
                                                        $item->getProductName()
                                                    ) ?>
                                                </strong>

                                                <div class="small text-secondary">
                                                    Sản phẩm không còn được mở bán.
                                                </div>

                                            <?php endif; ?>

                                            <!-- Size và màu sắc -->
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

                                            <!-- SKU biến thể -->
                                            <?php if ($item->SKU_BienThe !== null): ?>

                                                <div class="small text-secondary">
                                                    SKU:
                                                    <?= htmlspecialchars($item->SKU_BienThe) ?>
                                                </div>

                                            <?php endif; ?>

                                        </td>

                                        <!-- Đơn giá đã chốt khi đặt hàng -->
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
                                        <td class="text-end text-nowrap fw-bold">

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

        <!-- Sửa và hủy đơn hàng đang chờ xác nhận -->
        <?php if ($canEdit || $canCancel): ?>

            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-body p-4">

                    <h5 class="fw-bold mb-3">
                        Thao tác đơn hàng
                    </h5>

                    <div class="d-flex flex-wrap gap-2">

                        <!-- Sửa đơn hàng -->
                        <?php if ($canEdit): ?>

                            <a href="index.php?controller=order&action=edit&id=<?= $order->MaDH ?>"
                               class="btn btn-outline-primary">

                                Sửa đơn hàng

                            </a>

                        <?php endif; ?>

                        <!-- Hủy đơn hàng bằng POST -->
                        <?php if ($canCancel): ?>

                            <form method="POST"
                                  action="index.php?controller=order&action=cancel"
                                  class="m-0"
                                  onsubmit="return confirm('Bạn có chắc chắn muốn hủy đơn hàng này không?');">

                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= htmlspecialchars($csrfToken) ?>">

                                <input type="hidden"
                                       name="order_id"
                                       value="<?= $order->MaDH ?>">

                                <button type="submit"
                                        class="btn btn-outline-danger">

                                    Hủy đơn hàng

                                </button>

                            </form>

                        <?php endif; ?>

                    </div>

                    <p class="small text-secondary mt-3 mb-0">
                        Chỉ được sửa hoặc hủy đơn hàng đang chờ xác nhận.
                    </p>

                </div>
            </div>

        <?php endif; ?>

        <!-- Cập nhật trạng thái: chỉ Admin và Sales -->
        <?php if (!$isMember
            && $canUpdateStatus
            && $nextStatus !== null): ?>

            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">
                        Cập nhật trạng thái giao hàng
                    </h5>

                    <form method="POST"
                          action="index.php?controller=order&action=updateStatus">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= htmlspecialchars($csrfToken) ?>">

                        <input type="hidden"
                               name="order_id"
                               value="<?= $order->MaDH ?>">

                        <input type="hidden"
                               name="new_status"
                               value="<?= $nextStatus ?>">

                        <!-- Trạng thái hiện tại -->
                        <div class="mb-3">

                            <label class="form-label text-secondary">
                                Trạng thái hiện tại
                            </label>

                            <div>
                                <span class="badge text-bg-<?= $statusColor ?>">

                                    <?= htmlspecialchars(
                                        $order->getStatusName()
                                    ) ?>

                                </span>
                            </div>

                        </div>

                        <!-- Trạng thái tiếp theo hợp lệ -->
                        <div class="mb-3">

                            <label class="form-label text-secondary">
                                Trạng thái tiếp theo
                            </label>

                            <div>
                                <span class="badge text-bg-<?= $statusColors[$nextStatus] ?>">

                                    <?= htmlspecialchars($nextStatusName) ?>

                                </span>
                            </div>

                        </div>

                        <!-- Mã vận đơn -->
                        <div class="mb-4">

                            <label for="tracking_number"
                                   class="form-label fw-semibold">

                                Mã vận đơn

                            </label>

                            <input type="text"
                                   class="form-control"
                                   id="tracking_number"
                                   name="tracking_number"
                                   maxlength="50"
                                   value="<?= htmlspecialchars($order->MaVanDon ?? '') ?>"
                                   placeholder="Nhập mã vận đơn (không bắt buộc)">

                        </div>

                        <button type="submit"
                                class="btn btn-primary">

                            <?= $nextStatus === 'DANG_GIAO'
                                ? 'Chuyển sang đang giao'
                                : 'Xác nhận đã giao' ?>

                        </button>

                    </form>

                </div>
            </div>

        <?php endif; ?>

    </div>

    <!-- CỘT PHẢI: THÔNG TIN GIAO HÀNG VÀ THANH TOÁN -->
    <div class="col-12 col-lg-5">

        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-4">

                <h5 class="fw-bold mb-4">
                    Thông tin giao hàng
                </h5>

                <!-- Khách hàng -->
                <p class="small text-secondary mb-1">
                    Khách hàng
                </p>

                <p class="fw-semibold">
                    <?= htmlspecialchars($order->TenKH) ?>
                </p>

                <!-- Số điện thoại -->
                <p class="small text-secondary mb-1">
                    Số điện thoại
                </p>

                <p>
                    <?= htmlspecialchars($order->SoDienThoai) ?>
                </p>

                <!-- Địa chỉ giao hàng -->
                <p class="small text-secondary mb-1">
                    Địa chỉ giao hàng
                </p>

                <p class="text-break">
                    <?= htmlspecialchars($order->DiaChiGiao) ?>
                </p>

                <!-- Phương thức thanh toán -->
                <p class="small text-secondary mb-1">
                    Phương thức thanh toán
                </p>

                <p>
                    <?= htmlspecialchars(
                        $order->getPaymentMethodName()
                    ) ?>
                </p>

                <?php if ($order->PhuongThucTT === 'CHUYEN_KHOAN'): ?>

                    <p class="small text-secondary">
                        Hệ thống ghi nhận phương thức chuyển khoản,
                        không xác nhận tình trạng thanh toán trực tuyến.
                    </p>

                <?php endif; ?>

                <!-- Mã vận đơn -->
                <p class="small text-secondary mb-1">
                    Mã vận đơn
                </p>

                <p class="text-break">
                    <?= htmlspecialchars(
                        $order->MaVanDon ?: 'Chưa có mã vận đơn'
                    ) ?>
                </p>

                <!-- Chỉ hiển thị mã nhân viên cho Admin/Sales -->
                <?php if (!$isMember
                    && $order->MaNV_XuLy !== null): ?>

                    <p class="small text-secondary mb-1">
                        Mã nhân viên xử lý
                    </p>

                    <p>
                        <?= $order->MaNV_XuLy ?>
                    </p>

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

                <!-- Tổng tiền đơn hàng đã lưu trong CSDL -->
                <p class="text-secondary mb-2">
                    Tổng tiền đơn hàng
                </p>

                <h3 class="fw-bold text-success text-break mb-0">

                    <?= number_format(
                        (float)$order->TongTien,
                        0, ',', '.'
                    ) ?> ₫

                </h3>

                <?php if ($order->isCancelled()): ?>

                    <div class="alert alert-secondary small mt-3 mb-0">
                        Đơn hàng đã bị hủy và tồn kho đã được hoàn lại.
                        Tổng tiền trên là giá trị được lưu trong đơn hàng.
                    </div>

                <?php endif; ?>

            </div>
        </div>

    </div>

</div>