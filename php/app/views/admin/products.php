<!-- View quản lý sản phẩm dành cho Admin.
     AdminController tự sử dụng layout admin.php. -->

<?php

// Xác định đang thêm mới hay cập nhật sản phẩm.
$isEdit = $editProduct !== null;

// Chọn phương thức xử lý trong AdminController.
$formAction = $isEdit ? 'updateProduct' : 'createProduct';

// Giá trị mặc định của biểu mẫu.
$selectedCategoryId = $editProduct->MaDM ?? $categoryId;
$selectedStatus = $editProduct->TrangThai ?? 1;

$costPrice = $editProduct->GiaVon ?? '0';
$salePrice = $editProduct->GiaBan ?? '0';

// Chuẩn hóa giá trị DECIMAL nếu PDO trả về dạng .00.
if (substr($costPrice, 0, 1) === '.') {
    $costPrice = '0' . $costPrice;
}

if (substr($salePrice, 0, 1) === '.') {
    $salePrice = '0' . $salePrice;
}

// Hàm định dạng tiền để hiển thị.
$formatMoney = function ($amount): string {

    $money = number_format((float)$amount, 2, ',', '.');

    return rtrim(rtrim($money, '0'), ',') . ' ₫';
};

// Giữ từ khóa và danh mục khi chuyển sang chế độ sửa.
$listParams = [
    'controller' => 'admin',
    'action' => 'products',
    'keyword' => $keyword,
    'category_id' => $categoryId
];

$listUrl = 'index.php?' . http_build_query($listParams);

?>

<!-- Tiêu đề trang -->
<div class="d-flex justify-content-between align-items-center
            flex-wrap gap-3 mb-4">

    <div>

        <h2 class="fw-bold mb-1">
            Quản lý sản phẩm
        </h2>

        <p class="text-secondary mb-0">
            Quản lý thông tin sản phẩm, giá vốn, giá bán và trạng thái.
        </p>

    </div>

    <div class="d-flex flex-wrap gap-2">

        <a href="index.php?controller=admin&action=categories"
           class="btn btn-outline-primary">

            Quản lý danh mục

        </a>

        <a href="<?= htmlspecialchars($listUrl) ?>#product-form"
           class="btn btn-primary">

            + Thêm sản phẩm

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
     1. BIỂU MẪU THÊM/SỬA SẢN PHẨM
     ================================================== -->

<div class="card border-0 shadow-sm rounded-3 mb-4"
     id="product-form">

    <div class="card-header bg-white p-4">

        <div class="d-flex justify-content-between align-items-center
                    flex-wrap gap-2">

            <h5 class="fw-bold mb-0">

                <?php if ($isEdit): ?>

                    Cập nhật sản phẩm #<?= $editProduct->MaSP ?>

                <?php else: ?>

                    Thêm sản phẩm mới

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

        <?php if (empty($categories)): ?>

            <div class="alert alert-warning mb-0">

                Cần tạo danh mục trước khi thêm sản phẩm.

                <a href="index.php?controller=admin&action=categories"
                   class="alert-link">

                    Thêm danh mục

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

                <!-- Mã sản phẩm khi cập nhật -->
                <?php if ($isEdit): ?>

                    <input type="hidden"
                           name="product_id"
                           value="<?= $editProduct->MaSP ?>">

                <?php endif; ?>

                <!-- Tên sản phẩm -->
                <div class="col-12 col-md-6 col-xl-4">

                    <label for="name" class="form-label fw-semibold">

                        Tên sản phẩm

                    </label>

                    <input type="text"
                           class="form-control"
                           id="name"
                           name="name"
                           maxlength="180"
                           placeholder="Nhập tên sản phẩm..."
                           value="<?= htmlspecialchars(
                               $editProduct->TenSP ?? ''
                           ) ?>"
                           required>

                </div>

                <!-- Mã SKU sản phẩm -->
                <div class="col-12 col-md-6 col-xl-4">

                    <label for="sku" class="form-label fw-semibold">

                        Mã SKU

                    </label>

                    <input type="text"
                           class="form-control"
                           id="sku"
                           name="sku"
                           maxlength="40"
                           pattern="[A-Za-z0-9_.\-]{1,40}"
                           placeholder="Ví dụ: AO-001"
                           value="<?= htmlspecialchars(
                               $editProduct->MaSKU ?? ''
                           ) ?>"
                           required>

                    <div class="form-text">
                        Mã SKU không được trùng.
                    </div>

                </div>

                <!-- Danh mục sản phẩm -->
                <div class="col-12 col-md-6 col-xl-4">

                    <label for="category_id"
                           class="form-label fw-semibold">

                        Danh mục

                    </label>

                    <select class="form-select"
                            id="category_id"
                            name="category_id"
                            required>

                        <option value="" disabled
                            <?= $selectedCategoryId === null
                                ? 'selected' : '' ?>>

                            -- Chọn danh mục --

                        </option>

                        <?php foreach ($categories as $category): ?>

                            <option value="<?= $category->MaDM ?>"
                                <?= $selectedCategoryId === $category->MaDM
                                    ? 'selected' : '' ?>>

                                <?= htmlspecialchars($category->TenDM) ?>

                                <?= $category->isActive()
                                    ? ''
                                    : ' (Ngừng hoạt động)' ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Giá vốn -->
                <div class="col-12 col-md-6 col-xl-4">

                    <label for="cost_price"
                           class="form-label fw-semibold">

                        Giá vốn

                    </label>

                    <div class="input-group">

                        <input type="text"
                               class="form-control"
                               id="cost_price"
                               name="cost_price"
                               inputmode="decimal"
                               maxlength="19"
                               pattern="[0-9]{1,16}(\.[0-9]{1,2})?"
                               value="<?= htmlspecialchars($costPrice) ?>"
                               required>

                        <span class="input-group-text">

                            ₫

                        </span>

                    </div>

                </div>

                <!-- Giá bán -->
                <div class="col-12 col-md-6 col-xl-4">

                    <label for="sale_price"
                           class="form-label fw-semibold">

                        Giá bán gốc

                    </label>

                    <div class="input-group">

                        <input type="text"
                               class="form-control"
                               id="sale_price"
                               name="sale_price"
                               inputmode="decimal"
                               maxlength="19"
                               pattern="[0-9]{1,16}(\.[0-9]{1,2})?"
                               value="<?= htmlspecialchars($salePrice) ?>"
                               required>

                        <span class="input-group-text">

                            ₫

                        </span>

                    </div>

                </div>

                <!-- Trạng thái sản phẩm -->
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

                <!-- Các nút thao tác -->
                <div class="col-12 d-flex flex-wrap gap-2 mt-4">

                    <button type="submit" class="btn btn-primary">

                        <?= $isEdit
                            ? 'Lưu thay đổi'
                            : 'Thêm sản phẩm' ?>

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

                Giá vốn và giá bán phải không âm.
                Giá bán của từng biến thể được tính bằng giá bán gốc
                cộng chênh lệch giá. Thay đổi giá vốn hoặc giá bán
                được Trigger tự động ghi vào AuditLog.

            </div>

        <?php endif; ?>

    </div>

</div>

<!-- ==================================================
     2. BỘ TÌM KIẾM VÀ LỌC DANH MỤC
     ================================================== -->

<div class="card border-0 shadow-sm rounded-3 mb-4">

    <div class="card-body p-4">

        <form method="GET" data-live-filter
              action="index.php"
              class="row g-3 align-items-end">

            <input type="hidden" name="controller" value="admin">
            <input type="hidden" name="action" value="products">
            <?php if ($editProduct !== null): ?>
                <input type="hidden" name="edit_id" value="<?= (int)$editProduct->MaSP ?>">
            <?php endif; ?>

            <!-- Tìm kiếm theo tên hoặc SKU -->
            <div class="col-12 col-md-5">

                <label for="keyword"
                       class="form-label fw-semibold">

                    Tìm kiếm sản phẩm

                </label>

                <input type="search"
                       class="form-control"
                       id="keyword"
                       name="keyword"
                       maxlength="200"
                       placeholder="Nhập tên sản phẩm hoặc mã SKU..."
                       value="<?= htmlspecialchars($keyword) ?>">

            </div>

            <!-- Lọc theo danh mục -->
            <div class="col-12 col-md-4">

                <label for="filter_category"
                       class="form-label fw-semibold">

                    Danh mục

                </label>

                <select class="form-select"
                        id="filter_category"
                        name="category_id">

                    <option value="">

                        Tất cả danh mục

                    </option>

                    <?php foreach ($categories as $category): ?>

                        <option value="<?= $category->MaDM ?>"
                            <?= $categoryId === $category->MaDM
                                ? 'selected' : '' ?>>

                            <?= htmlspecialchars($category->TenDM) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- Các nút tìm kiếm -->
            <div class="col-12 col-md-auto d-flex flex-wrap gap-2">

                <button type="submit" class="btn btn-primary">

                    Tìm kiếm

                </button>

                <a data-live-reset href="index.php?controller=admin&action=products"
                   class="btn btn-outline-secondary">

                    Đặt lại

                </a>

            </div>

        </form>

    </div>

</div>

<div data-live-part="results">
<!-- ==================================================
     3. BẢNG DANH SÁCH SẢN PHẨM
     ================================================== -->

<div class="card border-0 shadow-sm rounded-3">

    <div class="card-header bg-white p-4">

        <div class="d-flex justify-content-between align-items-center
                    flex-wrap gap-2">

            <h5 class="fw-bold mb-0">

                Danh sách sản phẩm

            </h5>

            <span class="small text-secondary">

                <?= count($products) ?> sản phẩm

            </span>

        </div>

    </div>

    <!-- Trường hợp không có sản phẩm -->
    <?php if (empty($products)): ?>

        <div class="card-body text-center py-5">

            <?php if ($keyword !== '' || $categoryId !== null): ?>

                <h5 class="fw-bold">

                    Không tìm thấy sản phẩm

                </h5>

                <p class="text-secondary">

                    Vui lòng thử từ khóa hoặc danh mục khác.

                </p>

                <a href="index.php?controller=admin&action=products"
                   class="btn btn-outline-primary">

                    Xem tất cả sản phẩm

                </a>

            <?php else: ?>

                <h5 class="fw-bold">

                    Chưa có sản phẩm nào

                </h5>

                <a href="#product-form"
                   class="btn btn-primary mt-2">

                    Thêm sản phẩm

                </a>

            <?php endif; ?>

        </div>

    <?php else: ?>

        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0">

                <thead class="table-light">

                    <tr>
                        <th class="ps-3 text-nowrap">Mã SP</th>
                        <th>Tên sản phẩm / SKU</th>
                        <th>Danh mục</th>
                        <th class="text-end text-nowrap">Giá vốn</th>
                        <th class="text-end text-nowrap">Giá bán gốc</th>
                        <th>Trạng thái</th>
                        <th class="text-center">Thao tác</th>
                    </tr>

                </thead>

                <tbody>

                    <!-- Mỗi phần tử là một đối tượng Product -->
                    <?php foreach ($products as $product): ?>

                        <?php

                        // Đánh dấu sản phẩm đang được chỉnh sửa.
                        $isSelected = $isEdit
                            && $product->MaSP === $editProduct->MaSP;

                        // Tạo URL sửa và giữ điều kiện lọc hiện tại.
                        $editUrl = 'index.php?' . http_build_query(
                            array_merge($listParams, [
                                'edit_id' => $product->MaSP
                            ])
                        ) . '#product-form';

                        ?>

                        <tr class="<?= $isSelected ? 'table-active' : '' ?>">

                            <!-- Mã sản phẩm -->
                            <td class="ps-3 py-3 fw-semibold text-nowrap">

                                #<?= $product->MaSP ?>

                            </td>

                            <!-- Tên sản phẩm và mã SKU -->
                            <td>

                                <div class="fw-semibold text-break">

                                    <?= htmlspecialchars($product->TenSP) ?>

                                </div>

                                <div class="small text-secondary">

                                    SKU:
                                    <?= htmlspecialchars($product->MaSKU) ?>

                                </div>

                            </td>

                            <!-- Tên danh mục -->
                            <td>

                                <?= htmlspecialchars($product->TenDM) ?>

                            </td>

                            <!-- Giá vốn -->
                            <td class="text-end text-nowrap">

                                <?= $formatMoney($product->GiaVon) ?>

                            </td>

                            <!-- Giá bán gốc -->
                            <td class="text-end text-nowrap
                                       fw-bold text-success">

                                <?= $formatMoney($product->GiaBan) ?>

                            </td>

                            <!-- Trạng thái sản phẩm -->
                            <td>

                                <?php if ($product->isActive()): ?>

                                    <span class="badge text-bg-success">

                                        Đang hoạt động

                                    </span>

                                <?php else: ?>

                                    <span class="badge text-bg-secondary">

                                        Ngừng hoạt động

                                    </span>

                                <?php endif; ?>

                            </td>

                            <!-- Các nút thao tác -->
                            <td>

                                <div class="d-flex justify-content-center
                                            flex-wrap gap-2">

                                    <!-- Sửa sản phẩm -->
                                    <a href="<?= htmlspecialchars($editUrl) ?>"
                                       class="btn btn-outline-primary btn-sm">

                                        Sửa

                                    </a>

                                    <!-- Quản lý biến thể thuộc sản phẩm -->
                                    <a href="index.php?controller=admin&action=variants&product_id=<?= $product->MaSP ?>"
                                       class="btn btn-outline-secondary
                                              btn-sm text-nowrap">

                                        Biến thể

                                    </a>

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
