<!-- View danh sách đơn hàng của Member, sử dụng layout main.php. -->

<?php

$statusLabels = [
    'CHO_XAC_NHAN' => 'Chờ xác nhận',
    'DANG_GIAO'    => 'Đang giao',
    'DA_GIAO'      => 'Đã giao',
    'DA_HUY'       => 'Đã hủy'
];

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
        <h2 class="fw-bold mb-1">Đơn hàng của tôi</h2>

        <p class="text-secondary mb-0" data-live-part="count">
            <?= count($orders) ?> đơn hàng
        </p>
    </div>

    <a href="index.php?controller=catalog&action=index"
       class="btn btn-outline-primary">

        Tiếp tục mua sắm

    </a>

</div>

<!-- Thông báo thành công -->
<?php if ($success !== ''): ?>

    <div class="alert alert-success">
        <?= htmlspecialchars($success) ?>
    </div>

<?php endif; ?>

<div data-live-part="errors">
<!-- Thông báo lỗi -->
<?php if ($error !== ''): ?>

    <div class="alert alert-danger">
        <?= htmlspecialchars($error) ?>
    </div>

<?php endif; ?>
</div>

<!-- Bộ lọc trạng thái đơn hàng -->
<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-body p-4">

        <form method="GET" data-live-filter
              action="index.php"
              class="row g-3 align-items-end">

            <input type="hidden" name="controller" value="order">
            <input type="hidden" name="action" value="myOrders">

            <div class="col-md-5">

                <label for="status" class="form-label fw-semibold">
                    Trạng thái đơn hàng
                </label>

                <select class="form-select" id="status" name="status">

                    <option value="">Tất cả trạng thái</option>

                    <?php foreach ($statusLabels as $code => $label): ?>

                        <option value="<?= $code ?>"
                            <?= $status === $code ? 'selected' : '' ?>>

                            <?= htmlspecialchars($label) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="col-md-auto d-flex gap-2">

                <button type="submit" class="btn btn-primary">
                    Lọc đơn hàng
                </button>

                <a data-live-reset href="index.php?controller=order&action=myOrders"
                   class="btn btn-outline-secondary">

                    Đặt lại

                </a>

            </div>

        </form>

    </div>
</div>

<div data-live-part="results">
<!-- Trường hợp không có đơn hàng -->
<?php if (empty($orders)): ?>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body text-center py-5">

            <?php if ($status !== '' || $error !== ''): ?>

                <h5 class="fw-bold">
                    Không tìm thấy đơn hàng
                </h5>

                <p class="text-secondary">
                    Không có đơn hàng phù hợp với bộ lọc.
                </p>

                <a href="index.php?controller=order&action=myOrders"
                   class="btn btn-outline-primary">

                    Xem tất cả đơn hàng

                </a>

            <?php else: ?>

                <h5 class="fw-bold">
                    Bạn chưa có đơn hàng nào
                </h5>

                <p class="text-secondary">
                    Hãy lựa chọn sản phẩm và bắt đầu mua sắm.
                </p>

                <a href="index.php?controller=catalog&action=index"
                   class="btn btn-primary">

                    Xem sản phẩm

                </a>

            <?php endif; ?>

        </div>
    </div>

<?php else: ?>

    <!-- Danh sách đơn hàng -->
    <div class="card border-0 shadow-sm rounded-3">

        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0">

                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Mã đơn hàng</th>
                        <th>Ngày đặt</th>
                        <th>Thanh toán</th>
                        <th class="text-end">Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th class="text-center">Thao tác</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($orders as $order): ?>

                        <?php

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
                            <td class="ps-4 py-3 fw-bold">
                                #<?= $order->MaDH ?>
                            </td>

                            <!-- Ngày đặt -->
                            <td class="text-nowrap">
                                <?= htmlspecialchars($orderDate) ?>
                            </td>

                            <!-- Phương thức thanh toán -->
                            <td>
                                <?= htmlspecialchars(
                                    $order->getPaymentMethodName()
                                ) ?>
                            </td>

                            <!-- Tổng tiền -->
                            <td class="text-end text-nowrap fw-bold">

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

                            <!-- Xem chi tiết -->
                            <td class="text-center">

                                <a href="index.php?controller=order&action=detail&id=<?= $order->MaDH ?>"
                                   class="btn btn-outline-primary btn-sm text-nowrap">

                                    Xem chi tiết

                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </div>

<?php endif; ?>
</div>
