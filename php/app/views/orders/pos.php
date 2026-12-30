<!-- View lập đơn bán hàng dành cho Admin và Sales.
     OrderController tự sử dụng layout admin.php. -->

<?php

// Lấy tên sản phẩm đã được chọn.
$selectedProductName = '';

foreach ($products as $product) {
    if ($product->MaSP === $selectedProductId) {
        $selectedProductName = $product->TenSP;
        break;
    }
}

// Kiểm tra có biến thể nào đủ điều kiện bán hay không.
$hasAvailableVariant = false;

foreach ($variants as $variant) {
    if ($variant->hasStock()
        && $variant->GiaBanHienThi !== null
        && (float)$variant->GiaBanHienThi >= 0) {

        $hasAvailableVariant = true;
        break;
    }
}

?>

<!-- Tiêu đề trang -->
<div class="d-flex justify-content-between align-items-center
            flex-wrap gap-3 mb-4">

    <div>

        <h2 class="fw-bold mb-1">
            Lập đơn bán hàng
        </h2>

        <p class="text-secondary mb-0">
            Tạo đơn hàng cho khách hàng thành viên.
        </p>

    </div>

    <a href="index.php?controller=order&action=manage"
       class="btn btn-outline-secondary">

        Quay lại quản lý đơn hàng

    </a>

</div>

<div data-live-part="errors">
<!-- Thông báo lỗi -->
<?php if ($error !== ''): ?>

    <div class="alert alert-danger">
        <?= htmlspecialchars($error) ?>
    </div>

<?php endif; ?>
</div>

<!-- Thông báo thành công -->
<?php if ($success !== ''): ?>

    <div class="alert alert-success">
        <?= htmlspecialchars($success) ?>
    </div>

<?php endif; ?>

<!-- BƯỚC 1: CHỌN SẢN PHẨM -->
<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-body p-4">

        <h5 class="fw-bold mb-3">
            1. Chọn sản phẩm
        </h5>

        <?php if (empty($products)): ?>

            <p class="text-secondary mb-0">
                Chưa có sản phẩm đang được mở bán.
            </p>

        <?php else: ?>

            <!-- Gửi GET đến phương thức pos() để tải biến thể -->
            <form method="GET" data-live-filter
                  action="index.php"
                  class="row g-3 align-items-end">

                <input type="hidden" name="controller" value="order">
                <input type="hidden" name="action" value="pos">

                <div class="col-12 col-lg-8">

                    <label for="product_id"
                           class="form-label fw-semibold">

                        Sản phẩm

                    </label>

                    <select class="form-select"
                            id="product_id"
                            name="product_id">

                        <option value="">
                            -- Chọn sản phẩm --
                        </option>

                        <?php foreach ($products as $product): ?>

                            <option value="<?= $product->MaSP ?>"
                                <?= $selectedProductId === $product->MaSP
                                    ? 'selected' : '' ?>>

                                <?= htmlspecialchars($product->TenSP) ?>

                                (<?= htmlspecialchars($product->MaSKU) ?>)

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="col-12 col-lg-auto">

                    <button type="submit" class="btn btn-primary">

                        Tải biến thể

                    </button>

                </div>

            </form>

        <?php endif; ?>

    </div>
</div>

<div data-live-part="results">
<!-- Kiểm tra sản phẩm đã chọn -->
<?php if ($selectedProductId === null): ?>

    <?php if (!empty($products)): ?>

        <div class="alert alert-info">
            Chọn sản phẩm để tải biến thể và lập đơn hàng.
        </div>

    <?php endif; ?>

<?php elseif (empty($variants)): ?>

    <div class="alert alert-warning">
        Sản phẩm không có biến thể đang mở bán.
        Vui lòng chọn sản phẩm khác.
    </div>

<?php elseif (!$hasAvailableVariant): ?>

    <div class="alert alert-warning">
        Không có biến thể còn hàng với giá bán hợp lệ.
        Vui lòng chọn sản phẩm khác.
    </div>

<?php else: ?>

    <!-- Form tạo đơn hàng, gửi POST đến phương thức create() -->
    <form method="POST"
          action="index.php?controller=order&action=create">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars($csrfToken) ?>">

        <div class="row g-4">

            <!-- CỘT TRÁI: THÔNG TIN LẬP ĐƠN -->
            <div class="col-12 col-lg-7">

                <!-- BƯỚC 2: CHỌN BIẾN THỂ VÀ SỐ LƯỢNG -->
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-3">
                            2. Chọn biến thể và số lượng
                        </h5>

                        <div class="alert alert-light border">

                            Sản phẩm đã chọn:

                            <strong>
                                <?= htmlspecialchars($selectedProductName) ?>
                            </strong>

                        </div>

                        <!-- Chọn biến thể -->
                        <div class="mb-3">

                            <label for="variant_id"
                                   class="form-label fw-semibold">

                                Biến thể sản phẩm

                            </label>

                            <select class="form-select"
                                    id="variant_id"
                                    name="variant_id"
                                    required>

                                <option value="">
                                    -- Chọn biến thể --
                                </option>

                                <?php foreach ($variants as $variant): ?>

                                    <?php

                                    $canSell = $variant->hasStock()
                                        && $variant->GiaBanHienThi !== null
                                        && (float)$variant->GiaBanHienThi >= 0;

                                    ?>

                                    <option value="<?= $variant->MaBienThe ?>"
                                            data-price="<?= htmlspecialchars($variant->GiaBanHienThi ?? '') ?>"
                                            data-stock="<?= $variant->SoLuongTon ?>"
                                            <?= $canSell ? '' : 'disabled' ?>>

                                        <?= htmlspecialchars($variant->SKU_BienThe) ?>

                                        | Size <?= htmlspecialchars($variant->Size) ?>

                                        | <?= htmlspecialchars($variant->MauSac) ?>

                                        | <?= number_format(
                                            (float)$variant->GiaBanHienThi,
                                            0, ',', '.'
                                        ) ?> ₫

                                        | <?= $canSell
                                            ? 'Còn: ' . $variant->SoLuongTon
                                            : 'Không thể bán' ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <!-- Số lượng -->
                        <div class="mb-3">

                            <label for="quantity"
                                   class="form-label fw-semibold">

                                Số lượng

                            </label>

                            <input type="number"
                                   class="form-control"
                                   id="quantity"
                                   name="quantity"
                                   min="1"
                                   max="2147483647"
                                   step="1"
                                   value="1"
                                   required>

                            <div class="form-text" id="stock_hint">

                                Chọn biến thể để xem tồn kho hiện tại.

                            </div>

                        </div>

                    </div>
                </div>

                <!-- BƯỚC 3: THÔNG TIN KHÁCH HÀNG -->
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-4">
                            3. Thông tin khách hàng
                        </h5>

                        <!-- Tìm và chọn khách hàng thành viên -->
                        <div class="mb-3">

                            <label for="customer_id" class="form-label fw-semibold">
                                Mã khách hàng
                            </label>

                            <select class="form-select"
                                    id="customer_id"
                                    name="customer_id"
                                    required>
                                <option value="">-- Chọn thành viên --</option>
                                <?php foreach ($customers as $customer): ?>
                                    <option value="<?= (int)$customer['MaKH'] ?>"
                                            data-address="<?= htmlspecialchars((string)$customer['DiaChiMacDinh'], ENT_QUOTES, 'UTF-8') ?>">
                                        #<?= (int)$customer['MaKH'] ?> -
                                        <?= htmlspecialchars((string)$customer['HoTen']) ?>
                                        (<?= htmlspecialchars((string)$customer['SoDienThoai']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <div class="form-text" id="customer_search_hint">
                                <?= count($customers) ?> khách hàng thành viên
                            </div>

                        </div>

                        <!-- Địa chỉ giao hàng -->
                        <div class="mb-4">

                            <label for="address"
                                   class="form-label fw-semibold">

                                Địa chỉ giao hàng

                            </label>

                            <textarea class="form-control"
                                      id="address"
                                      name="address"
                                      rows="3"
                                      maxlength="250"
                                      placeholder="Nhập địa chỉ giao hàng..."
                                      required></textarea>

                        </div>

                        <!-- Phương thức thanh toán -->
                        <fieldset>

                            <legend class="h6 fw-semibold mb-3">
                                Phương thức thanh toán
                            </legend>

                            <div class="border rounded-3 p-3 mb-3">

                                <div class="form-check">

                                    <input type="radio"
                                           class="form-check-input"
                                           id="payment_cod"
                                           name="payment_method"
                                           value="COD"
                                           checked
                                           required>

                                    <label class="form-check-label"
                                           for="payment_cod">

                                        Thanh toán khi nhận hàng (COD)

                                    </label>

                                </div>

                            </div>

                            <div class="border rounded-3 p-3">

                                <div class="form-check">

                                    <input type="radio"
                                           class="form-check-input"
                                           id="payment_transfer"
                                           name="payment_method"
                                           value="CHUYEN_KHOAN"
                                           required>

                                    <label class="form-check-label"
                                           for="payment_transfer">

                                        Chuyển khoản ngân hàng

                                    </label>

                                </div>

                            </div>

                        </fieldset>

                        <p class="form-text mb-0 mt-3">
                            Hệ thống chỉ ghi nhận phương thức thanh toán,
                            chưa tích hợp cổng thanh toán trực tuyến.
                        </p>

                    </div>
                </div>

            </div>

            <!-- CỘT PHẢI: TÓM TẮT ĐƠN HÀNG -->
            <div class="col-12 col-lg-5">

                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-4">
                            Tóm tắt đơn hàng
                        </h5>

                        <!-- Đơn giá -->
                        <div class="d-flex justify-content-between mb-3">

                            <span class="text-secondary">
                                Đơn giá
                            </span>

                            <strong id="unit_price">
                                --
                            </strong>

                        </div>

                        <!-- Tiền hàng -->
                        <div class="d-flex justify-content-between mb-3">

                            <span class="text-secondary">
                                Tiền hàng
                            </span>

                            <strong id="subtotal">
                                --
                            </strong>

                        </div>

                        <!-- Phí vận chuyển -->
                        <div class="d-flex justify-content-between mb-3">

                            <span class="text-secondary">
                                Phí vận chuyển
                            </span>

                            <strong id="shipping_fee"
                                    data-value="<?= htmlspecialchars($shippingFee) ?>">

                                <?= number_format(
                                    (float)$shippingFee,
                                    0, ',', '.'
                                ) ?> ₫

                            </strong>

                        </div>

                        <hr>

                        <!-- Tổng tiền dự kiến -->
                        <p class="text-secondary mb-2">
                            Tổng tiền dự kiến
                        </p>

                        <h3 class="fw-bold text-success text-break mb-3"
                            id="estimated_total">

                            --

                        </h3>

                        <p class="small text-secondary">
                            Giá bán và tồn kho sẽ được kiểm tra lại.
                            Tổng tiền chính thức được tính bởi Stored Procedure.
                        </p>

                        <!-- Tạo đơn hàng -->
                        <button type="submit"
                                class="btn btn-primary btn-lg w-100"
                                id="create_order">

                            Tạo đơn hàng

                        </button>

                        <a href="index.php?controller=order&action=manage"
                           class="btn btn-outline-secondary w-100 mt-2">

                            Quay lại danh sách

                        </a>

                    </div>
                </div>

            </div>

        </div>

    </form>

<?php endif; ?>
</div>
