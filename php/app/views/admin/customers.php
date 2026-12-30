<!-- View tra cứu khách hàng dành cho Admin.
     AdminController tự sử dụng layout admin.php.
     Chỉ tra cứu, không thêm, sửa hoặc xóa khách hàng. -->

<?php

// Xác định có đang xem chi tiết khách hàng hay không.
$isDetail = $customer !== null;

// Giữ từ khóa tìm kiếm khi mở hoặc đóng chi tiết khách hàng.
$listParams = [
    'controller' => 'admin',
    'action' => 'customers',
    'keyword' => $keyword
];

$listUrl = 'index.php?' . http_build_query($listParams);

?>

<!-- Tiêu đề trang -->
<div class="d-flex justify-content-between align-items-center
            flex-wrap gap-3 mb-4">

    <div>

        <h2 class="fw-bold mb-1">
            Tra cứu khách hàng
        </h2>

        <p class="text-secondary mb-0">
            Tìm kiếm và xem thông tin khách hàng của cửa hàng.
        </p>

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

<!-- ==================================================
     1. BỘ TÌM KIẾM KHÁCH HÀNG
     ================================================== -->

<div class="card border-0 shadow-sm rounded-3 mb-4">

    <div class="card-body p-4">

        <form method="GET" data-live-filter
              action="index.php"
              class="row g-3 align-items-end">

            <input type="hidden" name="controller" value="admin">
            <input type="hidden" name="action" value="customers">
            <?php if ($customer !== null): ?>
                <input type="hidden" name="id" value="<?= (int)$customer->MaKH ?>">
            <?php endif; ?>

            <div class="col-12 col-md-7">

                <label for="keyword" class="form-label fw-semibold">

                    Tìm kiếm khách hàng

                </label>

                <input type="search"
                       class="form-control"
                       id="keyword"
                       name="keyword"
                       maxlength="200"
                       placeholder="Nhập họ tên hoặc số điện thoại..."
                       value="<?= htmlspecialchars($keyword) ?>">

            </div>

            <div class="col-12 col-md-auto d-flex flex-wrap gap-2">

                <button type="submit" class="btn btn-primary">

                    Tìm kiếm

                </button>

                <a data-live-reset href="index.php?controller=admin&action=customers"
                   class="btn btn-outline-secondary">

                    Đặt lại

                </a>

            </div>

        </form>

    </div>

</div>

<!-- ==================================================
     2. HIỂN THỊ CHI TIẾT KHÁCH HÀNG
     ================================================== -->

<?php if ($isDetail): ?>

    <div class="card border-0 shadow-sm rounded-3 mb-4"
         id="customer-detail">

        <div class="card-header bg-white p-4">

            <div class="d-flex justify-content-between
                        align-items-center flex-wrap gap-2">

                <h5 class="fw-bold mb-0">

                    Chi tiết khách hàng #<?= $customer->MaKH ?>

                </h5>

                <a href="<?= htmlspecialchars($listUrl) ?>"
                   class="btn btn-outline-secondary btn-sm">

                    Đóng chi tiết

                </a>

            </div>

        </div>

        <div class="card-body p-4">

            <div class="row g-4">

                <!-- Mã khách hàng -->
                <div class="col-12 col-md-6 col-xl-3">

                    <p class="small text-secondary mb-1">

                        Mã khách hàng

                    </p>

                    <p class="fw-bold mb-0">

                        #<?= $customer->MaKH ?>

                    </p>

                </div>

                <!-- Họ tên khách hàng -->
                <div class="col-12 col-md-6 col-xl-3">

                    <p class="small text-secondary mb-1">

                        Họ và tên

                    </p>

                    <p class="fw-semibold text-break mb-0">

                        <?= htmlspecialchars($customer->HoTen) ?>

                    </p>

                </div>

                <!-- Số điện thoại -->
                <div class="col-12 col-md-6 col-xl-3">

                    <p class="small text-secondary mb-1">

                        Số điện thoại

                    </p>

                    <p class="fw-semibold mb-0">

                        <?= htmlspecialchars($customer->SoDienThoai) ?>

                    </p>

                </div>

                <!-- Địa chỉ mặc định -->
                <div class="col-12 col-md-6 col-xl-3">

                    <p class="small text-secondary mb-1">

                        Địa chỉ mặc định

                    </p>

                    <p class="text-break mb-0">

                        <?= htmlspecialchars(
                            $customer->DiaChiMacDinh
                            ?: 'Chưa cập nhật địa chỉ'
                        ) ?>

                    </p>

                </div>

            </div>

            <div class="alert alert-info small mt-4 mb-0">

                Admin chỉ được phép tra cứu thông tin khách hàng,
                không được thay đổi thông tin cá nhân hoặc tài khoản.

            </div>

        </div>

    </div>

<?php endif; ?>

<div data-live-part="results">
<!-- ==================================================
     3. BẢNG DANH SÁCH KHÁCH HÀNG
     ================================================== -->

<div class="card border-0 shadow-sm rounded-3">

    <div class="card-header bg-white p-4">

        <div class="d-flex justify-content-between align-items-center
                    flex-wrap gap-2">

            <h5 class="fw-bold mb-0">

                Danh sách khách hàng

            </h5>

            <span class="small text-secondary">

                <?= count($customers) ?> khách hàng

            </span>

        </div>

    </div>

    <!-- Trường hợp không có khách hàng -->
    <?php if (empty($customers)): ?>

        <div class="card-body text-center py-5">

            <?php if ($keyword !== ''): ?>

                <h5 class="fw-bold">

                    Không tìm thấy khách hàng

                </h5>

                <p class="text-secondary">

                    Vui lòng thử họ tên hoặc số điện thoại khác.

                </p>

                <a href="index.php?controller=admin&action=customers"
                   class="btn btn-outline-primary">

                    Xem tất cả khách hàng

                </a>

            <?php else: ?>

                <h5 class="fw-bold mb-0">

                    Chưa có khách hàng trong hệ thống.

                </h5>

            <?php endif; ?>

        </div>

    <?php else: ?>

        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0">

                <thead class="table-light">

                    <tr>
                        <th class="ps-3 text-nowrap">Mã KH</th>
                        <th>Họ và tên</th>
                        <th class="text-nowrap">Số điện thoại</th>
                        <th>Địa chỉ mặc định</th>
                        <th class="text-center">Thao tác</th>
                    </tr>

                </thead>

                <tbody>

                    <!-- Mỗi phần tử là một đối tượng Customer -->
                    <?php foreach ($customers as $item): ?>

                        <?php

                        // Đánh dấu khách hàng đang được xem chi tiết.
                        $isSelected = $isDetail
                            && $item->MaKH === $customer->MaKH;

                        // Tạo URL xem chi tiết và giữ từ khóa tìm kiếm.
                        $detailUrl = 'index.php?' . http_build_query(
                            array_merge($listParams, [
                                'id' => $item->MaKH
                            ])
                        ) . '#customer-detail';

                        ?>

                        <tr class="<?= $isSelected ? 'table-active' : '' ?>">

                            <!-- Mã khách hàng -->
                            <td class="ps-3 py-3 fw-semibold text-nowrap">

                                #<?= $item->MaKH ?>

                            </td>

                            <!-- Họ tên khách hàng -->
                            <td>

                                <span class="fw-semibold text-break">

                                    <?= htmlspecialchars($item->HoTen) ?>

                                </span>

                            </td>

                            <!-- Số điện thoại -->
                            <td class="text-nowrap">

                                <?= htmlspecialchars($item->SoDienThoai) ?>

                            </td>

                            <!-- Địa chỉ mặc định -->
                            <td class="text-break">

                                <?php if (!empty($item->DiaChiMacDinh)): ?>

                                    <?= htmlspecialchars(
                                        $item->DiaChiMacDinh
                                    ) ?>

                                <?php else: ?>

                                    <span class="text-secondary">

                                        Chưa cập nhật

                                    </span>

                                <?php endif; ?>

                            </td>

                            <!-- Xem chi tiết khách hàng -->
                            <td class="text-center">

                                <a href="<?= htmlspecialchars($detailUrl) ?>"
                                   class="btn btn-outline-primary
                                          btn-sm text-nowrap">

                                    Xem chi tiết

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
