<?php
// Hàm hỗ trợ hiển thị dữ liệu an toàn.
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">

            <div class="mb-4">
                <h2 class="fw-bold">Thông tin cá nhân</h2>
                <p class="text-muted mb-0">
                    Xem và cập nhật thông tin tài khoản của bạn.
                </p>
            </div>

            <!-- Thông báo thành công -->
            <?php if (!empty($success)): ?>
                <div class="alert alert-success" role="alert">
                    <?= $escape($success) ?>
                </div>
            <?php endif; ?>

            <!-- Thông báo lỗi -->
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" role="alert">
                    <?= $escape($error) ?>
                </div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm rounded-3">

                <div class="card-header bg-dark text-white py-3">
                    <h5 class="mb-0">Hồ sơ khách hàng</h5>
                </div>

                <div class="card-body p-4">

                    <form method="POST"
                          action="index.php?controller=auth&amp;action=updateProfile">

                        <!-- Token CSRF -->
                        <input type="hidden"
                               name="csrf_token"
                               value="<?= $escape($csrfToken) ?>">

                        <div class="row">

                            <!-- Mã khách hàng -->
                            <div class="col-md-6 mb-3">
                                <label for="customer_id" class="form-label">
                                    Mã khách hàng
                                </label>

                                <input type="text"
                                       id="customer_id"
                                       class="form-control bg-light"
                                       value="<?= $escape($customer->MaKH) ?>"
                                       readonly>
                            </div>

                            <!-- Tên đăng nhập -->
                            <div class="col-md-6 mb-3">
                                <label for="username" class="form-label">
                                    Tên đăng nhập
                                </label>

                                <input type="text"
                                       id="username"
                                       class="form-control bg-light"
                                       value="<?= $escape($customer->TenDangNhap) ?>"
                                       readonly>
                            </div>

                            <!-- Họ và tên -->
                            <div class="col-md-6 mb-3">
                                <label for="full_name" class="form-label">
                                    Họ và tên
                                    <span class="text-danger">*</span>
                                </label>

                                <input type="text"
                                       name="full_name"
                                       id="full_name"
                                       class="form-control"
                                       value="<?= $escape($customer->HoTen) ?>"
                                       maxlength="120"
                                       autocomplete="name"
                                       required>
                            </div>

                            <!-- Số điện thoại -->
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">
                                    Số điện thoại
                                    <span class="text-danger">*</span>
                                </label>

                                <input type="tel"
                                       name="phone"
                                       id="phone"
                                       class="form-control"
                                       value="<?= $escape($customer->SoDienThoai) ?>"
                                       pattern="\+?[0-9]{8,15}"
                                       maxlength="16"
                                       autocomplete="tel"
                                       required>
                            </div>

                            <!-- Địa chỉ mặc định -->
                            <div class="col-12 mb-3">
                                <label for="address" class="form-label">
                                    Địa chỉ mặc định
                                </label>

                                <textarea name="address"
                                          id="address"
                                          class="form-control"
                                          rows="3"
                                          maxlength="250"
                                          autocomplete="street-address"
                                          placeholder="Nhập địa chỉ nhận hàng mặc định"><?= $escape($customer->DiaChiMacDinh) ?></textarea>

                                <div class="form-text">
                                    Địa chỉ này có thể được sử dụng khi đặt hàng online.
                                </div>
                            </div>

                        </div>

                        <hr class="my-4">

                        <!-- Các nút thao tác -->
                        <div class="d-flex justify-content-between flex-wrap gap-2">

                            <a href="index.php?controller=home&amp;action=index"
                               class="btn btn-outline-secondary">
                                Quay lại trang chủ
                            </a>

                            <div class="d-flex gap-2">
                                <button type="reset"
                                        class="btn btn-outline-dark">
                                    Đặt lại
                                </button>

                                <button type="submit"
                                        class="btn btn-primary">
                                    Lưu thay đổi
                                </button>
                            </div>

                        </div>

                    </form>

                </div>
            </div>

            <!-- Liên kết lịch sử đơn hàng -->
            <div class="card border-0 shadow-sm mt-4">
                <div class="card-body d-flex justify-content-between
                            align-items-center flex-wrap gap-3">

                    <div>
                        <h6 class="fw-bold mb-1">Đơn hàng của tôi</h6>
                        <p class="text-muted small mb-0">
                            Tra cứu lịch sử và theo dõi trạng thái đơn hàng.
                        </p>
                    </div>

                    <a href="index.php?controller=order&amp;action=myOrders"
                       class="btn btn-outline-primary">
                        Xem đơn hàng
                    </a>

                </div>
            </div>

        </div>
    </div>
</div>