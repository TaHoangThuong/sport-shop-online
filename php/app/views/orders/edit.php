<!-- View sửa đơn hàng.
     Member sử dụng layout main.php.
     Admin và Sales sử dụng layout admin.php.
     Layout được OrderController lựa chọn tự động. -->

<!-- Tiêu đề trang -->
<div class="d-flex justify-content-between align-items-center
            flex-wrap gap-3 mb-4">

    <div>

        <h2 class="fw-bold mb-2">
            Sửa đơn hàng #<?= $order->MaDH ?>
        </h2>

        <span class="badge text-bg-warning">
            <?= htmlspecialchars($order->getStatusName()) ?>
        </span>

    </div>

    <a href="index.php?controller=order&action=detail&id=<?= $order->MaDH ?>"
       class="btn btn-outline-secondary">

        Quay lại chi tiết đơn hàng

    </a>

</div>

<!-- Thông báo lỗi -->
<?php if ($error !== ''): ?>

    <div class="alert alert-danger">
        <?= htmlspecialchars($error) ?>
    </div>

<?php endif; ?>

<!-- Thông báo thành công -->
<?php if ($success !== ''): ?>

    <div class="alert alert-success">
        <?= htmlspecialchars($success) ?>
    </div>

<?php endif; ?>

<!-- Lưu ý khi sửa đơn hàng -->
<div class="alert alert-info mb-4">

    Bạn chỉ có thể thay đổi địa chỉ giao hàng và phương thức thanh toán
    của đơn hàng đang chờ xác nhận. Sản phẩm, số lượng và đơn giá
    không được thay đổi.

</div>

<div class="row g-4">

    <!-- CỘT TRÁI: BIỂU MẪU SỬA ĐƠN HÀNG -->
    <div class="col-12 col-lg-7">

        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-4">

                <h5 class="fw-bold mb-4">
                    Cập nhật thông tin đơn hàng
                </h5>

                <form method="POST"
                      action="index.php?controller=order&action=update">

                    <!-- CSRF Token -->
                    <input type="hidden"
                           name="csrf_token"
                           value="<?= htmlspecialchars($csrfToken) ?>">

                    <!-- Mã đơn hàng cần sửa -->
                    <input type="hidden"
                           name="order_id"
                           value="<?= $order->MaDH ?>">

                    <!-- Địa chỉ giao hàng -->
                    <div class="mb-4">

                        <label for="address"
                               class="form-label fw-semibold">

                            Địa chỉ giao hàng

                        </label>

                        <textarea class="form-control"
                                  id="address"
                                  name="address"
                                  rows="4"
                                  maxlength="250"
                                  placeholder="Nhập địa chỉ giao hàng..."
                                  required><?= htmlspecialchars($order->DiaChiGiao) ?></textarea>

                    </div>

                    <!-- Phương thức thanh toán -->
                    <div class="mb-4">

                        <label class="form-label fw-semibold">
                            Phương thức thanh toán
                        </label>

                        <!-- Thanh toán COD -->
                        <div class="border rounded-3 p-3 mb-3">

                            <div class="form-check">

                                <input type="radio"
                                       class="form-check-input"
                                       id="payment_cod"
                                       name="payment_method"
                                       value="COD"
                                       <?= $order->PhuongThucTT === 'COD'
                                           ? 'checked' : '' ?>
                                       required>

                                <label class="form-check-label fw-semibold"
                                       for="payment_cod">

                                    Thanh toán khi nhận hàng (COD)

                                </label>

                                <p class="small text-secondary mt-1 mb-0">
                                    Thanh toán khi nhận được sản phẩm.
                                </p>

                            </div>

                        </div>

                        <!-- Thanh toán chuyển khoản -->
                        <div class="border rounded-3 p-3">

                            <div class="form-check">

                                <input type="radio"
                                       class="form-check-input"
                                       id="payment_transfer"
                                       name="payment_method"
                                       value="CHUYEN_KHOAN"
                                       <?= $order->PhuongThucTT === 'CHUYEN_KHOAN'
                                           ? 'checked' : '' ?>
                                       required>

                                <label class="form-check-label fw-semibold"
                                       for="payment_transfer">

                                    Chuyển khoản ngân hàng

                                </label>

                                <p class="small text-secondary mt-1 mb-0">
                                    Ghi nhận phương thức chuyển khoản,
                                    chưa tích hợp thanh toán trực tuyến.
                                </p>

                            </div>

                        </div>

                    </div>

                    <!-- Các nút thao tác -->
                    <div class="d-flex flex-wrap gap-2">

                        <button type="submit" class="btn btn-primary">

                            Lưu thay đổi

                        </button>

                        <a href="index.php?controller=order&action=detail&id=<?= $order->MaDH ?>"
                           class="btn btn-outline-secondary">

                            Quay lại

                        </a>

                    </div>

                </form>

            </div>
        </div>

    </div>

    <!-- CỘT PHẢI: THÔNG TIN ĐƠN HÀNG HIỆN TẠI -->
    <div class="col-12 col-lg-5">

        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-4">

                <h5 class="fw-bold mb-4">
                    Thông tin đơn hàng
                </h5>

                <!-- Mã đơn hàng -->
                <p class="small text-secondary mb-1">
                    Mã đơn hàng
                </p>

                <p class="fw-bold">
                    #<?= $order->MaDH ?>
                </p>

                <!-- Tên khách hàng -->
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

                <!-- Trạng thái đơn hàng -->
                <p class="small text-secondary mb-1">
                    Trạng thái
                </p>

                <p>
                    <span class="badge text-bg-warning">

                        <?= htmlspecialchars($order->getStatusName()) ?>

                    </span>
                </p>

                <!-- Mã nhân viên xử lý: chỉ Admin và Sales -->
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

                <!-- Phí vận chuyển chỉ hiển thị,
                     không cho người dùng thay đổi qua biểu mẫu. -->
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

                <!-- Tổng tiền đơn hàng -->
                <p class="text-secondary mb-2">
                    Tổng tiền đơn hàng
                </p>

                <h3 class="fw-bold text-success text-break mb-3">

                    <?= number_format(
                        (float)$order->TongTien,
                        0, ',', '.'
                    ) ?> ₫

                </h3>

                <p class="small text-secondary mb-0">
                    Phí vận chuyển được giữ nguyên.
                    Tổng tiền được tính lại bởi Stored Procedure
                    khi cập nhật đơn hàng.
                </p>

            </div>
        </div>

    </div>

</div>