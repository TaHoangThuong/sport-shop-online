<!-- View quản lý tồn kho dành cho Admin và Warehouse.
     WarehouseController tự sử dụng layout admin.php. -->

<?php

// Thống kê từ danh sách tồn kho đang hiển thị.
$totalVariants = count($inventory);
$totalStock = 0;
$outOfStock = 0;

foreach ($inventory as $item) {

    $totalStock += (int)$item['SoLuongTon'];

    if ((int)$item['SoLuongTon'] === 0) {
        $outOfStock++;
    }
}

?>

<!-- Tiêu đề trang -->
<div class="d-flex justify-content-between align-items-center
            flex-wrap gap-3 mb-4">

    <div>

        <h2 class="fw-bold mb-1">
            Quản lý tồn kho
        </h2>

        <p class="text-secondary mb-0">
            Theo dõi số lượng tồn kho theo từng biến thể sản phẩm.
        </p>

    </div>

    <div class="d-flex flex-wrap gap-2">

        <a href="index.php?controller=warehouse&action=history"
           class="btn btn-outline-primary">

            Lịch sử nhập kho

        </a>

        <a href="index.php?controller=warehouse&action=import"
           class="btn btn-primary">

            + Nhập kho

        </a>

    </div>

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

<!-- CÁC THẺ THỐNG KÊ TỒN KHO
     Số liệu được tính trên kết quả tìm kiếm hiện tại. -->
<div class="row g-3 mb-4" data-live-part="summary">

    <!-- Tổng số biến thể -->
    <div class="col-12 col-md-4">

        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body p-4">

                <p class="text-secondary mb-2">
                    Số biến thể hiển thị
                </p>

                <h2 class="fw-bold text-primary mb-0">

                    <?= number_format($totalVariants, 0, ',', '.') ?>

                </h2>

            </div>
        </div>

    </div>

    <!-- Tổng số lượng tồn kho -->
    <div class="col-12 col-md-4">

        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body p-4">

                <p class="text-secondary mb-2">
                    Tổng số lượng tồn kho
                </p>

                <h2 class="fw-bold text-success mb-0">

                    <?= number_format($totalStock, 0, ',', '.') ?>

                </h2>

            </div>
        </div>

    </div>

    <!-- Số biến thể hết hàng -->
    <div class="col-12 col-md-4">

        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body p-4">

                <p class="text-secondary mb-2">
                    Biến thể hết hàng
                </p>

                <h2 class="fw-bold text-danger mb-0">

                    <?= number_format($outOfStock, 0, ',', '.') ?>

                </h2>

            </div>
        </div>

    </div>

</div>

<!-- BỘ TÌM KIẾM TỒN KHO -->
<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-body p-4">

        <form method="GET" data-live-filter
              action="index.php"
              class="row g-3 align-items-end">

            <input type="hidden" name="controller" value="warehouse">
            <input type="hidden" name="action" value="inventory">

            <div class="col-12 col-md-7">

                <label for="keyword" class="form-label fw-semibold">

                    Tìm kiếm sản phẩm hoặc biến thể

                </label>

                <input type="search"
                       class="form-control"
                       id="keyword"
                       name="keyword"
                       maxlength="200"
                       placeholder="Nhập tên sản phẩm hoặc SKU biến thể..."
                       value="<?= htmlspecialchars($keyword) ?>">

            </div>

            <div class="col-12 col-md-auto d-flex flex-wrap gap-2">

                <button type="submit" class="btn btn-primary">

                    Tìm kiếm

                </button>

                <a data-live-reset href="index.php?controller=warehouse&action=inventory"
                   class="btn btn-outline-secondary">

                    Đặt lại

                </a>

            </div>

        </form>

    </div>
</div>

<div data-live-part="results">
<!-- DANH SÁCH TỒN KHO -->
<div class="card border-0 shadow-sm rounded-3">

    <div class="card-header bg-white p-4">

        <div class="d-flex justify-content-between align-items-center
                    flex-wrap gap-2">

            <h5 class="fw-bold mb-0">
                Danh sách biến thể sản phẩm
            </h5>

            <span class="small text-secondary">
                <?= $totalVariants ?> biến thể
            </span>

        </div>

    </div>

    <!-- Trường hợp không có dữ liệu -->
    <?php if (empty($inventory)): ?>

        <div class="card-body text-center py-5">

            <?php if ($keyword !== ''): ?>

                <h5 class="fw-bold">
                    Không tìm thấy biến thể
                </h5>

                <p class="text-secondary">
                    Vui lòng thử từ khóa tìm kiếm khác.
                </p>

                <a href="index.php?controller=warehouse&action=inventory"
                   class="btn btn-outline-primary">

                    Xem tất cả biến thể

                </a>

            <?php else: ?>

                <h5 class="fw-bold mb-0">
                    Chưa có biến thể sản phẩm.
                </h5>

            <?php endif; ?>

        </div>

    <?php else: ?>

        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0">

                <thead class="table-light">

                    <tr>
                        <th class="ps-3">SKU biến thể</th>
                        <th>Sản phẩm</th>
                        <th>Size</th>
                        <th>Màu sắc</th>
                        <th class="text-center text-nowrap">Tồn kho</th>
                        <th class="text-center">Trạng thái nhập</th>
                        <th class="text-center">Thao tác</th>
                    </tr>

                </thead>

                <tbody>

                    <!-- getInventory() trả về mảng dữ liệu báo cáo -->
                    <?php foreach ($inventory as $item): ?>

                        <?php

                        $variantId = (int)$item['MaBienThe'];

                        $stock = (int)$item['SoLuongTon'];

                        // CoTheNhap được tính trong câu truy vấn SQL.
                        // Biến thể hết hàng vẫn được nhập nếu còn hoạt động.
                        $canImport = (int)$item['CoTheNhap'] === 1;

                        ?>

                        <tr>

                            <!-- Mã SKU biến thể -->
                            <td class="ps-3 py-3">

                                <div class="fw-semibold">

                                    <?= htmlspecialchars($item['SKU_BienThe']) ?>

                                </div>

                                <div class="small text-secondary">

                                    Mã biến thể: #<?= $variantId ?>

                                </div>

                            </td>

                            <!-- Tên sản phẩm và danh mục -->
                            <td>

                                <div class="fw-semibold">

                                    <?= htmlspecialchars($item['TenSP']) ?>

                                </div>

                                <?php if ($item['TenDM'] !== null): ?>

                                    <div class="small text-secondary">

                                        <?= htmlspecialchars($item['TenDM']) ?>

                                    </div>

                                <?php endif; ?>

                            </td>

                            <!-- Size -->
                            <td>

                                <?= htmlspecialchars($item['Size']) ?>

                            </td>

                            <!-- Màu sắc -->
                            <td>

                                <?= htmlspecialchars($item['MauSac']) ?>

                            </td>

                            <!-- Số lượng tồn kho -->
                            <td class="text-center">

                                <?php if ($stock === 0): ?>

                                    <span class="badge text-bg-danger">

                                        0 - Hết hàng

                                    </span>

                                <?php else: ?>

                                    <span class="fw-bold text-success">

                                        <?= number_format($stock, 0, ',', '.') ?>

                                    </span>

                                <?php endif; ?>

                            </td>

                            <!-- Trạng thái được phép nhập kho -->
                            <td class="text-center">

                                <?php if ($canImport): ?>

                                    <span class="badge text-bg-success">

                                        Được nhập

                                    </span>

                                <?php else: ?>

                                    <span class="badge text-bg-secondary">

                                        Không được nhập

                                    </span>

                                    <div class="small text-secondary mt-1">
                                        <?= htmlspecialchars((string)($item['LyDoKhongNhap'] ?? '')) ?>
                                    </div>

                                <?php endif; ?>

                            </td>

                            <!-- Nút nhập kho theo biến thể -->
                            <td class="text-center">

                                <?php if ($canImport): ?>

                                    <a href="index.php?controller=warehouse&action=import&variant_id=<?= $variantId ?>"
                                       class="btn btn-outline-primary btn-sm text-nowrap">

                                        Nhập kho

                                    </a>

                                <?php else: ?>

                                    <button type="button"
                                            class="btn btn-outline-secondary btn-sm"
                                            disabled>

                                        Nhập kho

                                    </button>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</div>
</div>
