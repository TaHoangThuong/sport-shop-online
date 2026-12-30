<!-- View quản lý biến thể sản phẩm dành cho Admin.
     AdminController tự sử dụng layout admin.php. -->

<?php

// Xác định đang thêm mới hay cập nhật biến thể.
$isEdit = $editVariant !== null;

// Chọn phương thức xử lý trong AdminController.
$formAction = $isEdit ? 'updateVariant' : 'createVariant';

// Giá trị mặc định của biểu mẫu.
$selectedProductId = $editVariant->MaSP ?? $productId;
$selectedStatus = $editVariant->TrangThai ?? 1;

$priceDifference = $editVariant->ChenhLechGia ?? '0';

// Chuẩn hóa giá trị DECIMAL nếu PDO trả về dạng .00 hoặc -.00.
if (substr($priceDifference, 0, 1) === '.') {

    $priceDifference = '0' . $priceDifference;

} elseif (substr($priceDifference, 0, 2) === '-.') {

    $priceDifference = '-0' . substr($priceDifference, 1);
}

// Hàm định dạng tiền để hiển thị.
$formatMoney = function ($amount): string {

    $money = number_format((float)$amount, 2, ',', '.');

    return rtrim(rtrim($money, '0'), ',') . ' ₫';
};

// Giữ điều kiện tìm kiếm khi chuyển sang chế độ sửa.
$listParams = [
    'controller' => 'admin',
    'action' => 'variants',
    'keyword' => $keyword,
    'product_id' => $productId
];

$listUrl = 'index.php?' . http_build_query($listParams);

?>

<!-- Tiêu đề trang -->
<div class="d-flex justify-content-between align-items-center
            flex-wrap gap-3 mb-4">

    <div>

        <h2 class="fw-bold mb-1">
            Quản lý biến thể sản phẩm
        </h2>

        <p class="text-secondary mb-0">
            Quản lý size, màu sắc, chênh lệch giá và trạng thái biến thể.
        </p>

    </div>

    <div class="d-flex flex-wrap gap-2">

        <a href="index.php?controller=admin&action=products"
           class="btn btn-outline-primary">

            Quản lý sản phẩm

        </a>

        <a href="<?= htmlspecialchars($listUrl) ?>#variant-form"
           class="btn btn-primary">

            + Thêm biến thể

        </a>

    </div>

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

<!-- ==================================================
     1. BIỂU MẪU THÊM/SỬA BIẾN THỂ
     ================================================== -->

<div class="card border-0 shadow-sm rounded-3 mb-4"
     id="variant-form">

    <div class="card-header bg-white p-4">

        <div class="d-flex justify-content-between align-items-center
                    flex-wrap gap-2">

            <h5 class="fw-bold mb-0">

                <?php if ($isEdit): ?>

                    Cập nhật biến thể #<?= $editVariant->MaBienThe ?>

                <?php else: ?>

                    Thêm biến thể mới

                <?php endif; ?>

            </h5>

            <?php if ($isEdit): ?>

                <a href="<?= htmlspecialchars($listUrl) ?>"
                   class="btn btn-outline-secondary btn-sm">

                    Hủy chỉnh sửa

                </a>

            <?php endif; ?>

        </div>

    </div>

    <div class="card-body p-4">

        <!-- Cần có sản phẩm gốc trước khi thêm biến thể -->
        <?php if (empty($products)): ?>

            <div class="alert alert-warning mb-0">

                Cần tạo sản phẩm trước khi thêm biến thể.

                <a href="index.php?controller=admin&action=products"
                   class="alert-link">

                    Thêm sản phẩm

                </a>

            </div>

        <?php else: ?>

            <form method="POST"
                  action="index.php?controller=admin&action=<?= $formAction ?>"
                  class="row g-3">

                <!-- CSRF Token -->
                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars($csrfToken) ?>">

                <!-- Mã biến thể khi cập nhật -->
                <?php if ($isEdit): ?>

                    <input type="hidden"
                           name="variant_id"
                           value="<?= $editVariant->MaBienThe ?>">

                <?php endif; ?>

                <!-- Sản phẩm gốc -->
                <div class="col-12 col-md-6 col-xl-4">

                    <label for="product_id"
                           class="form-label fw-semibold">

                        Sản phẩm gốc

                    </label>

                    <?php if ($isEdit): ?>

                        <!-- Không được thay đổi MaSP của biến thể đã tạo. -->
                        <input type="text"
                               class="form-control bg-light"
                               id="product_id"
                               value="<?= htmlspecialchars(
                                   $editVariant->TenSP
                               ) ?>"
                               readonly>

                    <?php else: ?>

                        <select class="form-select"
                                id="product_id"
                                name="product_id"
                                required>

                            <option value="" disabled
                                <?= $selectedProductId === null
                                    ? 'selected' : '' ?>>

                                -- Chọn sản phẩm --

                            </option>

                            <?php foreach ($products as $product): ?>

                                <option value="<?= $product->MaSP ?>"
                                    <?= $selectedProductId === $product->MaSP
                                        ? 'selected' : '' ?>>

                                    <?= htmlspecialchars($product->TenSP) ?>

                                    (<?= htmlspecialchars($product->MaSKU) ?>)

                                    <?= $product->isActive()
                                        ? ''
                                        : ' - Ngừng hoạt động' ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    <?php endif; ?>

                </div>

                <!-- SKU biến thể -->
                <div class="col-12 col-md-6 col-xl-4">

                    <label for="sku" class="form-label fw-semibold">

                        SKU biến thể

                    </label>

                    <input type="text"
                           class="form-control"
                           id="sku"
                           name="sku"
                           maxlength="60"
                           pattern="[A-Za-z0-9_.\-]{1,60}"
                           placeholder="Ví dụ: AO-001-M-DEN"
                           value="<?= htmlspecialchars(
                               $editVariant->SKU_BienThe ?? ''
                           ) ?>"
                           required>

                    <div class="form-text">

                        Mã SKU biến thể không được trùng.

                    </div>

                </div>

                <!-- Size -->
                <div class="col-12 col-md-6 col-xl-4">

                    <label for="size" class="form-label fw-semibold">

                        Size

                    </label>

                    <input type="text"
                           class="form-control"
                           id="size"
                           name="size"
                           maxlength="20"
                           placeholder="Ví dụ: M, XL, 42..."
                           value="<?= htmlspecialchars(
                               $editVariant->Size ?? ''
                           ) ?>"
                           required>

                </div>

                <!-- Màu sắc -->
                <div class="col-12 col-md-6 col-xl-4">

                    <label for="color" class="form-label fw-semibold">

                        Màu sắc

                    </label>

                    <input type="text"
                           class="form-control"
                           id="color"
                           name="color"
                           maxlength="50"
                           placeholder="Ví dụ: Đen, Trắng..."
                           value="<?= htmlspecialchars(
                               $editVariant->MauSac ?? ''
                           ) ?>"
                           required>

                </div>

                <!-- Chênh lệch giá -->
                <div class="col-12 col-md-6 col-xl-4">

                    <label for="price_difference"
                           class="form-label fw-semibold">

                        Chênh lệch giá

                    </label>

                    <div class="input-group">

                        <input type="text"
                               class="form-control"
                               id="price_difference"
                               name="price_difference"
                               inputmode="decimal"
                               maxlength="20"
                               pattern="-?[0-9]{1,16}(\.[0-9]{1,2})?"
                               value="<?= htmlspecialchars(
                                   $priceDifference
                               ) ?>"
                               required>

                        <span class="input-group-text">

                            ₫

                        </span>

                    </div>

                    <div class="form-text">

                        Chênh lệch giá có thể âm, dương hoặc bằng 0.

                    </div>

                </div>

                <!-- Trạng thái biến thể -->
                <div class="col-12 col-md-6 col-xl-4">

                    <label for="status" class="form-label fw-semibold">

                        Trạng thái

                    </label>

                    <select class="form-select"
                            id="status"
                            name="status"
                            required>

                        <option value="1"
                            <?= $selectedStatus === 1 ? 'selected' : '' ?>>

                            Đang hoạt động

                        </option>

                        <option value="0"
                            <?= $selectedStatus === 0 ? 'selected' : '' ?>>

                            Ngừng hoạt động

                        </option>

                    </select>

                </div>

                <!-- Thông tin tồn kho chỉ dùng để hiển thị -->
                <div class="col-12 col-md-6 col-xl-4">

                    <label for="current_stock"
                           class="form-label fw-semibold">

                        Tồn kho hiện tại

                    </label>

                    <input type="number"
                           class="form-control bg-light"
                           id="current_stock"
                           value="<?= $editVariant->SoLuongTon ?? 0 ?>"
                           readonly>

                    <div class="form-text">

                        Không được cập nhật tồn kho trực tiếp tại đây.

                    </div>

                </div>

                <!-- Các nút thao tác -->
                <div class="col-12 d-flex flex-wrap gap-2 mt-4">

                    <button type="submit" class="btn btn-primary">

                        <?= $isEdit
                            ? 'Lưu thay đổi'
                            : 'Thêm biến thể' ?>

                    </button>

                    <?php if ($isEdit): ?>

                        <a href="<?= htmlspecialchars($listUrl) ?>"
                           class="btn btn-outline-secondary">

                            Hủy

                        </a>

                    <?php endif; ?>

                </div>

            </form>

            <div class="alert alert-info small mt-4 mb-0">

                Giá bán biến thể = Giá bán gốc + Chênh lệch giá.
                Giá bán cuối cùng không được âm.
                Biến thể mới có tồn kho bằng 0.
                Muốn tăng tồn kho, hãy thực hiện chức năng nhập kho.

            </div>

        <?php endif; ?>

    </div>

</div>

<!-- ==================================================
     2. BỘ TÌM KIẾM VÀ LỌC SẢN PHẨM
     ================================================== -->

<div class="card border-0 shadow-sm rounded-3 mb-4">

    <div class="card-body p-4">

        <form method="GET" data-live-filter
              action="index.php"
              class="row g-3 align-items-end">

            <input type="hidden" name="controller" value="admin">
            <input type="hidden" name="action" value="variants">
            <?php if ($editVariant !== null): ?>
                <input type="hidden" name="edit_id" value="<?= (int)$editVariant->MaBienThe ?>">
            <?php endif; ?>

            <!-- Từ khóa tìm kiếm -->
            <div class="col-12 col-md-5">

                <label for="keyword" class="form-label fw-semibold">

                    Tìm kiếm biến thể

                </label>

                <input type="search"
                       class="form-control"
                       id="keyword"
                       name="keyword"
                       maxlength="200"
                       placeholder="Nhập SKU, tên sản phẩm, size hoặc màu..."
                       value="<?= htmlspecialchars($keyword) ?>">

            </div>

            <!-- Lọc theo sản phẩm gốc -->
            <div class="col-12 col-md-4">

                <label for="filter_product"
                       class="form-label fw-semibold">

                    Sản phẩm

                </label>

                <select class="form-select"
                        id="filter_product"
                        name="product_id">

                    <option value="">

                        Tất cả sản phẩm

                    </option>

                    <?php foreach ($products as $product): ?>

                        <option value="<?= $product->MaSP ?>"
                            <?= $productId === $product->MaSP
                                ? 'selected' : '' ?>>

                            <?= htmlspecialchars($product->TenSP) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- Các nút tìm kiếm -->
            <div class="col-12 col-md-auto d-flex flex-wrap gap-2">

                <button type="submit" class="btn btn-primary">

                    Tìm kiếm

                </button>

                <a data-live-reset href="index.php?controller=admin&action=variants"
                   class="btn btn-outline-secondary">

                    Đặt lại

                </a>

            </div>

        </form>

    </div>

</div>

<div data-live-part="results">
<!-- ==================================================
     3. BẢNG DANH SÁCH BIẾN THỂ
     ================================================== -->

<div class="card border-0 shadow-sm rounded-3">

    <div class="card-header bg-white p-4">

        <div class="d-flex justify-content-between align-items-center
                    flex-wrap gap-2">

            <h5 class="fw-bold mb-0">

                Danh sách biến thể

            </h5>

            <span class="small text-secondary">

                <?= count($variants) ?> biến thể

            </span>

        </div>

    </div>

    <!-- Trường hợp không có biến thể -->
    <?php if (empty($variants)): ?>

        <div class="card-body text-center py-5">

            <?php if ($keyword !== '' || $productId !== null): ?>

                <h5 class="fw-bold">

                    Không tìm thấy biến thể

                </h5>

                <p class="text-secondary">

                    Vui lòng thử từ khóa hoặc sản phẩm khác.

                </p>

                <a href="index.php?controller=admin&action=variants"
                   class="btn btn-outline-primary">

                    Xem tất cả biến thể

                </a>

            <?php else: ?>

                <h5 class="fw-bold">

                    Chưa có biến thể sản phẩm

                </h5>

                <a href="#variant-form"
                   class="btn btn-primary mt-2">

                    Thêm biến thể

                </a>

            <?php endif; ?>

        </div>

    <?php else: ?>

        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0">

                <thead class="table-light">

                    <tr>
                        <th class="ps-3 text-nowrap">Mã BT</th>
                        <th>Sản phẩm / SKU</th>
                        <th>Size</th>
                        <th>Màu sắc</th>
                        <th class="text-end text-nowrap">Chênh lệch giá</th>
                        <th class="text-end text-nowrap">Giá bán</th>
                        <th class="text-center text-nowrap">Tồn kho</th>
                        <th>Trạng thái</th>
                        <th class="text-center">Thao tác</th>
                    </tr>

                </thead>

                <tbody>

                    <!-- Mỗi phần tử là một đối tượng ProductVariant -->
                    <?php foreach ($variants as $variant): ?>

                        <?php

                        // Đánh dấu biến thể đang được chỉnh sửa.
                        $isSelected = $isEdit
                            && $variant->MaBienThe
                                === $editVariant->MaBienThe;

                        // Tạo URL sửa và giữ điều kiện tìm kiếm.
                        $editUrl = 'index.php?' . http_build_query(
                            array_merge($listParams, [
                                'edit_id' => $variant->MaBienThe
                            ])
                        ) . '#variant-form';

                        ?>

                        <tr class="<?= $isSelected ? 'table-active' : '' ?>">

                            <!-- Mã biến thể -->
                            <td class="ps-3 py-3 fw-semibold">

                                #<?= $variant->MaBienThe ?>

                            </td>

                            <!-- Sản phẩm gốc và SKU biến thể -->
                            <td>

                                <div class="fw-semibold text-break">

                                    <?= htmlspecialchars($variant->TenSP) ?>

                                </div>

                                <div class="small text-secondary">

                                    SKU:
                                    <?= htmlspecialchars(
                                        $variant->SKU_BienThe
                                    ) ?>

                                </div>

                            </td>

                            <!-- Size -->
                            <td>

                                <?= htmlspecialchars($variant->Size) ?>

                            </td>

                            <!-- Màu sắc -->
                            <td>

                                <?= htmlspecialchars($variant->MauSac) ?>

                            </td>

                            <!-- Chênh lệch giá -->
                            <td class="text-end text-nowrap">

                                <?= $formatMoney(
                                    $variant->ChenhLechGia
                                ) ?>

                            </td>

                            <!-- Giá bán biến thể -->
                            <td class="text-end text-nowrap
                                       fw-bold text-success">

                                <?= $formatMoney(
                                    $variant->GiaBanHienThi
                                ) ?>

                            </td>

                            <!-- Tồn kho hiện tại -->
                            <td class="text-center">

                                <?php if ($variant->hasStock()): ?>

                                    <span class="fw-semibold">

                                        <?= number_format(
                                            $variant->SoLuongTon,
                                            0, ',', '.'
                                        ) ?>

                                    </span>

                                <?php else: ?>

                                    <span class="badge text-bg-danger">

                                        Hết hàng

                                    </span>

                                <?php endif; ?>

                            </td>

                            <!-- Trạng thái biến thể -->
                            <td>

                                <?php if ($variant->isActive()): ?>

                                    <span class="badge text-bg-success">

                                        Đang hoạt động

                                    </span>

                                <?php else: ?>

                                    <span class="badge text-bg-secondary">

                                        Ngừng hoạt động

                                    </span>

                                <?php endif; ?>

                            </td>

                            <!-- Nút sửa biến thể -->
                            <td class="text-center">

                                <a href="<?= htmlspecialchars($editUrl) ?>"
                                   class="btn btn-outline-primary btn-sm">

                                    Sửa

                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</div>
</div>
