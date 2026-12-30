<?php

$escape = static fn($value): string =>
    htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');

$money = static fn($value): string =>
    number_format((float)$value, 0, ',', '.') . ' đ';

?>

<!-- Tiêu đề trang -->
<div class="d-flex justify-content-between align-items-center
            flex-wrap gap-3 mb-4">

    <div>

        <h2 class="fw-bold mb-1">Giỏ hàng</h2>

        <p class="text-secondary mb-0">

            <?= (int)$totalQuantity ?> sản phẩm trong giỏ hàng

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

        <?= $escape($success) ?>

    </div>

<?php endif; ?>

<!-- Thông báo lỗi -->
<?php if ($error !== ''): ?>

    <div class="alert alert-danger">

        <?= $escape($error) ?>

    </div>

<?php endif; ?>

<?php if (empty($items)): ?>

    <!-- Giỏ hàng trống -->
    <div class="card border-0 shadow-sm text-center p-5">

        <h4 class="fw-bold">

            Giỏ hàng đang trống

        </h4>

        <p class="text-secondary">

            Hãy lựa chọn những sản phẩm bạn muốn mua.

        </p>

        <div>

            <a href="index.php?controller=catalog&action=index"
               class="btn btn-primary">

                Xem sản phẩm

            </a>

        </div>

    </div>

<?php else: ?>

    <?php if ($hasInvalidItems): ?>

        <div class="alert alert-warning">

            Một số sản phẩm đã hết hàng hoặc không đủ tồn kho.
            Vui lòng cập nhật số lượng hoặc xóa sản phẩm đó.

        </div>

    <?php endif; ?>

    <!-- Form đặt hàng nhiều biến thể.
         Các checkbox trong bảng sẽ gửi dữ liệu về form này. -->
    <form id="cart-checkout"
          method="GET"
          action="index.php">

        <input type="hidden"
               name="controller"
               value="order">

        <input type="hidden"
               name="action"
               value="checkout">

    </form>

    <div class="row g-4" data-cart-selection>

        <!-- ======================================== -->
        <!-- DANH SÁCH SẢN PHẨM TRONG GIỎ             -->
        <!-- ======================================== -->

        <div class="col-xl-9">

            <div class="card border-0 shadow-sm">

                <div class="card-header bg-white py-3">

                    <h5 class="fw-bold mb-0">

                        Sản phẩm trong giỏ hàng

                    </h5>

                </div>

                <div class="table-responsive">

                    <table class="table table-hover align-middle mb-0">

                        <thead class="table-light">

                            <tr>

                                <!-- Checkbox chọn tất cả -->
                                <th class="text-center">

                                    <input type="checkbox"
                                           class="form-check-input"
                                           data-cart-all
                                           aria-label="Chọn tất cả sản phẩm">

                                </th>

                                <th>Sản phẩm</th>

                                <th class="text-end text-nowrap">
                                    Đơn giá
                                </th>

                                <th>Số lượng</th>

                                <th class="text-end text-nowrap">
                                    Thành tiền
                                </th>

                                <th class="text-center">
                                    Thao tác
                                </th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($items as $item): ?>

                                <?php

                                $variantId = (int)$item['MaBienThe'];

                                $quantity = (int)$item['SoLuong'];

                                $stock = (int)$item['SoLuongTon'];

                                $isValid = $item['HopLe'];

                                $hasPrice = $item['GiaBanHienThi'] !== null
                                    && (float)$item['GiaBanHienThi'] >= 0;

                                $canUpdate = $item['MaSP'] !== null
                                    && $stock > 0
                                    && $hasPrice;

                                ?>

                                <tr>

                                    <!-- Checkbox chọn biến thể -->
                                    <td class="text-center">

                                        <input type="checkbox"
                                               class="form-check-input"
                                               form="cart-checkout"
                                               name="variant_ids[]"
                                               value="<?= $variantId ?>"
                                               data-cart-choice
                                               data-quantity="<?= $quantity ?>"
                                               data-amount="<?= (float)($item['ThanhTien'] ?? 0) ?>"
                                               aria-label="Chọn <?= $escape($item['TenSP']) ?>"
                                               <?= !$isValid ? 'disabled' : '' ?>>

                                    </td>

                                    <!-- Thông tin sản phẩm -->
                                    <td class="py-3">

                                        <?php if ($item['MaSP'] !== null): ?>

                                            <a href="index.php?controller=catalog&action=detail&id=<?= (int)$item['MaSP'] ?>"
                                               class="fw-semibold text-dark
                                                      text-decoration-none">

                                                <?= $escape($item['TenSP']) ?>

                                            </a>

                                            <div class="small text-secondary mt-1">

                                                Màu: <?= $escape($item['MauSac']) ?>

                                                | Size: <?= $escape($item['Size']) ?>

                                            </div>

                                        <?php else: ?>

                                            <strong>

                                                <?= $escape($item['TenSP']) ?>

                                            </strong>

                                        <?php endif; ?>

                                        <!-- Trạng thái -->
                                        <?php if ($isValid): ?>

                                            <span class="badge text-bg-success mt-2">

                                                Còn hàng

                                            </span>

                                        <?php else: ?>

                                            <div class="small text-danger mt-2">

                                                <?= $escape($item['ThongBao']) ?>

                                            </div>

                                        <?php endif; ?>

                                    </td>

                                    <!-- Đơn giá -->
                                    <td class="text-end text-nowrap">

                                        <?= $hasPrice
                                            ? $money($item['GiaBanHienThi'])
                                            : '---' ?>

                                    </td>

                                    <!-- Cập nhật số lượng -->
                                    <td>

                                        <?php if ($canUpdate): ?>

                                            <form method="POST"
                                                  action="index.php?controller=cart&action=update"
                                                  class="d-flex gap-2">

                                                <input type="hidden"
                                                       name="csrf_token"
                                                       value="<?= $escape($csrfToken) ?>">

                                                <input type="hidden"
                                                       name="variant_id"
                                                       value="<?= $variantId ?>">

                                                <input type="number"
                                                       name="quantity"
                                                       class="form-control
                                                              form-control-sm"
                                                       style="width: 75px;"
                                                       min="1"
                                                       max="<?= $stock ?>"
                                                       value="<?= $quantity ?>"
                                                       aria-label="Số lượng"
                                                       required>

                                                <button type="submit"
                                                        class="btn btn-outline-primary
                                                               btn-sm text-nowrap">

                                                    Cập nhật

                                                </button>

                                            </form>

                                            <small class="text-secondary">

                                                Còn <?= $stock ?> sản phẩm

                                            </small>

                                        <?php else: ?>

                                            <?= $quantity ?>

                                        <?php endif; ?>

                                    </td>

                                    <!-- Thành tiền -->
                                    <td class="text-end text-nowrap fw-bold">

                                        <?= $isValid
                                            ? $money($item['ThanhTien'])
                                            : '---' ?>

                                    </td>

                                    <!-- Xóa sản phẩm -->
                                    <td class="text-center">

                                        <form method="POST"
                                              action="index.php?controller=cart&action=remove"
                                              data-confirm="Bạn có muốn xóa sản phẩm này khỏi giỏ hàng?">

                                            <input type="hidden"
                                                   name="csrf_token"
                                                   value="<?= $escape($csrfToken) ?>">

                                            <input type="hidden"
                                                   name="variant_id"
                                                   value="<?= $variantId ?>">

                                            <button type="submit"
                                                    class="btn btn-outline-danger btn-sm">

                                                Xóa

                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

        <!-- ======================================== -->
        <!-- TỔNG TIỀN CỦA CÁC SẢN PHẨM ĐƯỢC CHỌN     -->
        <!-- ======================================== -->

        <div class="col-xl-3">

            <div class="card border-0 shadow-sm">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        Tóm tắt đơn hàng

                    </h5>

                    <!-- Số lượng được chọn -->
                    <div class="d-flex justify-content-between mb-3">

                        <span class="text-secondary">

                            Số lượng đã chọn

                        </span>

                        <strong data-selected-qty>

                            0

                        </strong>

                    </div>

                    <hr>

                    <!-- Tổng tiền được JavaScript cập nhật -->
                    <p class="text-secondary mb-1">

                        Tổng tiền hàng

                    </p>

                    <h3 class="fw-bold text-danger mb-3"
                        data-selected-total>

                        0 đ

                    </h3>

                    <p class="small text-secondary">

                        Phí vận chuyển được tính tại bước xác nhận đơn hàng.

                    </p>

                    <!-- Đặt hàng các biến thể đã tích chọn -->
                    <button type="submit"
                            form="cart-checkout"
                            class="btn btn-primary w-100"
                            data-cart-checkout>

                        <?= $isMember
                            ? 'Đặt hàng'
                            : 'Đăng nhập để đặt hàng' ?>

                    </button>

                    <a href="index.php?controller=catalog&action=index"
                       class="btn btn-outline-secondary w-100 mt-2">

                        Tiếp tục mua sắm

                    </a>

                </div>

            </div>

        </div>

    </div>

<?php endif; ?>