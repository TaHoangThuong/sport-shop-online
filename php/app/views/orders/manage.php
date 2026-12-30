<!-- View quản lý đơn hàng dành cho Admin và Sales.
     OrderController tự sử dụng layout admin.php. -->

<?php

// Danh sách trạng thái đơn hàng.
$statusLabels = [
    'CHO_XAC_NHAN' => 'Chờ xác nhận',
    'DANG_GIAO'    => 'Đang giao',
    'DA_GIAO'      => 'Đã giao',
    'DA_HUY'       => 'Đã hủy'
];

// Màu hiển thị trạng thái bằng Bootstrap.
$statusColors = [
    'CHO_XAC_NHAN' => 'warning',
    'DANG_GIAO'    => 'primary',
    'DA_GIAO'      => 'success',
    'DA_HUY'       => 'secondary'
];

?>

<!-- Tiêu đề trang -->
<div class="d-flex justify-content-between align-items-center
            flex-wrap gap-3 mb-4">

    <div>
        <h2 class="fw-bold mb-1">
            Quản lý đơn hàng
        </h2>

        <p class="text-secondary mb-0">
            Theo dõi và xử lý các đơn hàng của cửa hàng.
        </p>
    </div>

    <a href="index.php?controller=order&action=pos"
       class="btn btn-primary">

        + Lập đơn bán hàng

    </a>

</div>

<!-- Thông báo thành công -->
<?php if ($success !== ''): ?>

    <div class="alert alert-success alert-dismissible fade show">

        <?= htmlspecialchars($success) ?>

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Đóng">
        </button>

    </div>

<?php endif; ?>

<div data-live-part="errors">
<!-- Thông báo lỗi -->
<?php if ($error !== ''): ?>

    <div class="alert alert-danger alert-dismissible fade show">

        <?= htmlspecialchars($error) ?>

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Đóng">
        </button>

    </div>

<?php endif; ?>
</div>

<!-- Bộ lọc đơn hàng -->
<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-body p-4">

        <form method="GET" data-live-filter
              action="index.php"
              class="row g-3 align-items-end">

            <input type="hidden" name="controller" value="order">
            <input type="hidden" name="action" value="manage">

            <!-- Lọc theo trạng thái -->
            <div class="col-12 col-md-5">

                <label for="status" class="form-label fw-semibold">

                    Trạng thái đơn hàng

                </label>

                <select class="form-select"
                        id="status"
                        name="status">

                    <option value="">
                        Tất cả trạng thái
                    </option>

                    <?php foreach ($statusLabels as $code => $label): ?>

                        <option value="<?= $code ?>"
                            <?= $status === $code ? 'selected' : '' ?>>

                            <?= htmlspecialchars($label) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- Các nút lọc -->
            <div class="col-12 col-md-auto d-flex flex-wrap gap-2">

                <button type="submit" class="btn btn-primary">

                    Lọc đơn hàng

                </button>

                <a data-live-reset href="index.php?controller=order&action=manage"
                   class="btn btn-outline-secondary">

                    Đặt lại

                </a>

            </div>

        </form>

    </div>
</div>

<div data-live-part="results">
<!-- Danh sách đơn hàng -->
<div class="card border-0 shadow-sm rounded-3">

    <div class="card-header bg-white p-4">

        <div class="d-flex justify-content-between align-items-center
                    flex-wrap gap-2">

            <h5 class="fw-bold mb-0">
                Danh sách đơn hàng
            </h5>

            <span class="text-secondary small">
                <?= count($orders) ?> đơn hàng
            </span>

        </div>

    </div>

    <!-- Trường hợp không có đơn hàng -->
    <?php if (empty($orders)): ?>

        <div class="card-body text-center py-5">

            <?php if ($error !== ''): ?>

                <h5 class="fw-bold">
                    Không có dữ liệu để hiển thị
                </h5>

                <a href="index.php?controller=order&action=manage"
                   class="btn btn-outline-primary mt-3">

                    Tải lại danh sách

                </a>

            <?php elseif ($status !== ''): ?>

                <h5 class="fw-bold">
                    Không tìm thấy đơn hàng
                </h5>

                <p class="text-secondary">
                    Không có đơn hàng phù hợp với trạng thái đã chọn.
                </p>

                <a href="index.php?controller=order&action=manage"
                   class="btn btn-outline-primary">

                    Xem tất cả đơn hàng

                </a>

            <?php else: ?>

                <h5 class="fw-bold">
                    Chưa có đơn hàng nào
                </h5>

                <a href="index.php?controller=order&action=pos"
                   class="btn btn-primary mt-3">

                    Lập đơn bán hàng

                </a>

            <?php endif; ?>

        </div>

    <?php else: ?>

        <!-- Bảng danh sách đơn hàng -->
        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0">

                <thead class="table-light">

                    <tr>
                        <th class="ps-3 text-nowrap">Mã đơn</th>
                        <th>Khách hàng</th>
                        <th class="text-nowrap">Ngày đặt</th>
                        <th class="text-nowrap">Mã NV xử lý</th>
                        <th>Thanh toán</th>
                        <th class="text-end text-nowrap">Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th class="text-center">Thao tác</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($orders as $order): ?>

                        <?php

                        // Xác định màu trạng thái của đơn hàng.
                        $statusColor =
                            $statusColors[$order->TrangThai]
                            ?? 'secondary';

                        // Định dạng ngày đặt hàng.
                        $timestamp = strtotime($order->NgayDat ?? '');

                        $orderDate = $timestamp !== false
                            ? date('d/m/Y H:i', $timestamp)
                            : 'Không xác định';

                        ?>

                        <tr>

                            <!-- Mã đơn hàng -->
                            <td class="ps-3 py-3 fw-bold text-nowrap">

                                #<?= $order->MaDH ?>

                            </td>

                            <!-- Thông tin khách hàng -->
                            <td>

                                <div class="fw-semibold">

                                    <?= htmlspecialchars($order->TenKH) ?>

                                </div>

                                <div class="small text-secondary text-nowrap">

                                    <?= htmlspecialchars($order->SoDienThoai) ?>

                                </div>

                            </td>

                            <!-- Ngày đặt hàng -->
                            <td class="text-nowrap">

                                <?= htmlspecialchars($orderDate) ?>

                            </td>

                            <!-- Nhân viên phụ trách đơn hàng -->
                            <td class="text-center">

                                <?= $order->MaNV_XuLy ?? '--' ?>

                            </td>

                            <!-- Phương thức thanh toán -->
                            <td>

                                <?php if ($order->PhuongThucTT === 'COD'): ?>

                                    COD

                                <?php else: ?>

                                    <?= htmlspecialchars(
                                        $order->getPaymentMethodName()
                                    ) ?>

                                <?php endif; ?>

                            </td>

                            <!-- Tổng tiền đơn hàng -->
                            <td class="text-end fw-bold text-nowrap">

                                <?= number_format(
                                    (float)$order->TongTien,
                                    0, ',', '.'
                                ) ?> ₫

                            </td>

                            <!-- Trạng thái đơn hàng -->
                            <td>

                                <span class="badge text-bg-<?= $statusColor ?>">

                                    <?= htmlspecialchars(
                                        $order->getStatusName()
                                    ) ?>

                                </span>

                            </td>

                            <!-- Các nút thao tác -->
                            <td>

                                <div class="d-flex justify-content-center
                                            flex-wrap gap-2">

                                    <!-- Xem chi tiết đơn hàng -->
                                    <a href="index.php?controller=order&action=detail&id=<?= $order->MaDH ?>"
                                       class="btn btn-outline-primary btn-sm text-nowrap">

                                        Chi tiết

                                    </a>

                                    <!-- Chỉ sửa hoặc hủy đơn đang chờ xác nhận -->
                                    <?php if ($order->isPending()): ?>

                                        <!-- Nút sửa đơn hàng -->
                                        <a href="index.php?controller=order&action=edit&id=<?= $order->MaDH ?>"
                                           class="btn btn-outline-secondary btn-sm">

                                            Sửa

                                        </a>

                                        <!-- Nút hủy đơn hàng -->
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
                                                    class="btn btn-outline-danger btn-sm">

                                                Hủy

                                            </button>

                                        </form>

                                    <?php endif; ?>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</div>
</div>
