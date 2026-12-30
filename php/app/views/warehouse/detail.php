<!-- View chi tiết phiếu nhập dành cho Admin và Warehouse.
     WarehouseController tự sử dụng layout admin.php. -->

<?php

// Định dạng ngày nhập kho.
$timestamp = strtotime($receipt->NgayNhap ?? '');

$receiptDate = $timestamp !== false
    ? date('d/m/Y H:i', $timestamp)
    : 'Không xác định';

// Định dạng tổng tiền phiếu nhập.
$total = number_format(
    (float)$receipt->TongTien,
    2,
    ',',
    '.'
);

$total = rtrim(rtrim($total, '0'), ',');

// Tính tổng số lượng sản phẩm trong phiếu nhập.
$totalQuantity = 0;

foreach ($items as $item) {
    $totalQuantity += $item->SoLuong;
}

?>

<!-- Tiêu đề trang -->
<div class="d-flex justify-content-between align-items-center
            flex-wrap gap-3 mb-4">

    <div>

        <h2 class="fw-bold mb-1">

            Phiếu nhập kho #<?= $receipt->MaPN ?>

        </h2>

        <p class="text-secondary mb-0">

            Ngày nhập: <?= htmlspecialchars($receiptDate) ?>

        </p>

    </div>

    <a href="index.php?controller=warehouse&action=history"
       class="btn btn-outline-secondary">

        Quay lại lịch sử nhập kho

    </a>

</div>

<!-- Thông báo nhập kho thành công -->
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

    <!-- CỘT TRÁI: CHI TIẾT PHIẾU NHẬP -->
    <div class="col-12 col-lg-8">

        <div class="card border-0 shadow-sm rounded-3">

            <div class="card-header bg-white p-4">

                <h5 class="fw-bold mb-0">

                    Danh sách sản phẩm nhập kho

                </h5>

            </div>

            <!-- Trường hợp không có chi tiết phiếu nhập -->
            <?php if (empty($items)): ?>

                <div class="card-body">

                    <div class="alert alert-info mb-0">

                        Chưa có thông tin chi tiết phiếu nhập.

                    </div>

                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle mb-0">

                        <thead class="table-light">

                            <tr>
                                <th class="ps-3">Sản phẩm</th>
                                <th class="text-end text-nowrap">Đơn giá nhập</th>
                                <th class="text-center">Số lượng</th>
                                <th class="text-end text-nowrap pe-3">
                                    Thành tiền
                                </th>
                            </tr>

                        </thead>

                        <tbody>

                            <!-- Mỗi phần tử là một đối tượng ImportItem -->
                            <?php foreach ($items as $item): ?>

                                <?php

                                // Định dạng đơn giá nhập.
                                $unitCost = number_format(
                                    (float)$item->DonGiaNhap,
                                    2,
                                    ',',
                                    '.'
                                );

                                $unitCost = rtrim(
                                    rtrim($unitCost, '0'),
                                    ','
                                );

                                // Định dạng thành tiền đã tính từ SQL.
                                $amount = number_format(
                                    (float)$item->ThanhTien,
                                    2,
                                    ',',
                                    '.'
                                );

                                $amount = rtrim(
                                    rtrim($amount, '0'),
                                    ','
                                );

                                ?>

                                <tr>

                                    <!-- Thông tin sản phẩm -->
                                    <td class="ps-3 py-3">

                                        <div class="fw-semibold">

                                            <?= htmlspecialchars(
                                                $item->getProductName()
                                            ) ?>

                                        </div>

                                        <!-- Mã biến thể -->
                                        <div class="small text-secondary mt-1">

                                            Mã biến thể:
                                            #<?= $item->MaBienThe ?>

                                        </div>

                                        <!-- SKU biến thể -->
                                        <?php if ($item->SKU_BienThe !== null): ?>

                                            <div class="small text-secondary">

                                                SKU:
                                                <?= htmlspecialchars(
                                                    $item->SKU_BienThe
                                                ) ?>

                                            </div>

                                        <?php endif; ?>

                                        <!-- Size và màu sắc -->
                                        <?php if ($item->Size !== null
                                            && $item->MauSac !== null): ?>

                                            <div class="small text-secondary">

                                                Size:
                                                <?= htmlspecialchars($item->Size) ?>

                                                |
                                                Màu:
                                                <?= htmlspecialchars($item->MauSac) ?>

                                            </div>

                                        <?php endif; ?>

                                    </td>

                                    <!-- Đơn giá tại thời điểm nhập kho -->
                                    <td class="text-end text-nowrap">

                                        <?= $unitCost ?> ₫

                                    </td>

                                    <!-- Số lượng nhập -->
                                    <td class="text-center fw-semibold">

                                        <?= number_format(
                                            $item->SoLuong,
                                            0, ',', '.'
                                        ) ?>

                                    </td>

                                    <!-- Thành tiền -->
                                    <td class="text-end text-nowrap
                                               fw-bold pe-3">

                                        <?= $amount ?> ₫

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </div>

    </div>

    <!-- CỘT PHẢI: THÔNG TIN PHIẾU NHẬP -->
    <div class="col-12 col-lg-4">

        <div class="card border-0 shadow-sm rounded-3">

            <div class="card-body p-4">

                <h5 class="fw-bold mb-4">

                    Thông tin phiếu nhập

                </h5>

                <!-- Mã phiếu nhập -->
                <p class="small text-secondary mb-1">
                    Mã phiếu nhập
                </p>

                <p class="fw-bold">

                    #<?= $receipt->MaPN ?>

                </p>

                <!-- Nhà cung cấp -->
                <p class="small text-secondary mb-1">
                    Nhà cung cấp
                </p>

                <p class="fw-semibold text-break">

                    <?= htmlspecialchars($receipt->NhaCungCap) ?>

                </p>

                <!-- Nhân viên nhập kho -->
                <p class="small text-secondary mb-1">
                    Mã nhân viên nhập kho
                </p>

                <p>

                    <?= $receipt->MaNV ?>

                </p>

                <!-- Ngày nhập kho -->
                <p class="small text-secondary mb-1">
                    Ngày nhập kho
                </p>

                <p>

                    <?= htmlspecialchars($receiptDate) ?>

                </p>

                <hr>

                <!-- Số biến thể trong phiếu nhập -->
                <div class="d-flex justify-content-between mb-3">

                    <span class="text-secondary">
                        Số biến thể
                    </span>

                    <strong>
                        <?= count($items) ?>
                    </strong>

                </div>

                <!-- Tổng số lượng nhập -->
                <div class="d-flex justify-content-between mb-3">

                    <span class="text-secondary">
                        Tổng số lượng nhập
                    </span>

                    <strong>

                        <?= number_format(
                            $totalQuantity,
                            0, ',', '.'
                        ) ?>

                    </strong>

                </div>

                <hr>

                <!-- Tổng tiền chính thức lưu trong bảng PhieuNhap -->
                <p class="text-secondary mb-2">

                    Tổng tiền phiếu nhập

                </p>

                <h3 class="fw-bold text-success text-break mb-0">

                    <?= $total ?> ₫

                </h3>

            </div>

        </div>

    </div>

</div>

<!-- Các nút điều hướng -->
<div class="d-flex justify-content-end flex-wrap gap-2 mt-4">

    <a href="index.php?controller=warehouse&action=history"
       class="btn btn-outline-secondary">

        Lịch sử nhập kho

    </a>

    <a href="index.php?controller=warehouse&action=inventory"
       class="btn btn-outline-primary">

        Xem tồn kho

    </a>

    <a href="index.php?controller=warehouse&action=import"
       class="btn btn-primary">

        + Lập phiếu nhập mới

    </a>

</div>
