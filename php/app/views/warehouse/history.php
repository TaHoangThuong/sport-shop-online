<!-- View lịch sử nhập kho dành cho Admin và Warehouse.
     WarehouseController tự sử dụng layout admin.php. -->

<!-- Tiêu đề trang -->
<div class="d-flex justify-content-between align-items-center
            flex-wrap gap-3 mb-4">

    <div>

        <h2 class="fw-bold mb-1">
            Lịch sử nhập kho
        </h2>

        <p class="text-secondary mb-0">
            Tra cứu các phiếu nhập kho đã được lập.
        </p>

    </div>

    <div class="d-flex flex-wrap gap-2">

        <a href="index.php?controller=warehouse&action=inventory"
           class="btn btn-outline-primary">

            Quản lý tồn kho

        </a>

        <a href="index.php?controller=warehouse&action=import"
           class="btn btn-primary">

            + Nhập kho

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

<!-- BỘ TÌM KIẾM PHIẾU NHẬP -->
<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-body p-4">

        <!-- Gửi GET đến phương thức history() -->
        <form method="GET" data-live-filter
              action="index.php"
              class="row g-3 align-items-end">

            <input type="hidden" name="controller" value="warehouse">
            <input type="hidden" name="action" value="history">

            <div class="col-12 col-md-7">

                <label for="keyword" class="form-label fw-semibold">

                    Tìm kiếm phiếu nhập

                </label>

                <input type="search"
                       class="form-control"
                       id="keyword"
                       name="keyword"
                       maxlength="200"
                       placeholder="Nhập mã phiếu hoặc tên nhà cung cấp..."
                       value="<?= htmlspecialchars($keyword) ?>">

            </div>

            <div class="col-12 col-md-auto d-flex flex-wrap gap-2">

                <button type="submit" class="btn btn-primary">

                    Tìm kiếm

                </button>

                <a data-live-reset href="index.php?controller=warehouse&action=history"
                   class="btn btn-outline-secondary">

                    Đặt lại

                </a>

            </div>

        </form>

    </div>
</div>

<div data-live-part="results">
<!-- DANH SÁCH PHIẾU NHẬP -->
<div class="card border-0 shadow-sm rounded-3">

    <div class="card-header bg-white p-4">

        <div class="d-flex justify-content-between align-items-center
                    flex-wrap gap-2">

            <h5 class="fw-bold mb-0">
                Danh sách phiếu nhập
            </h5>

            <span class="small text-secondary">

                <?= count($receipts) ?> phiếu nhập

            </span>

        </div>

    </div>

    <!-- Trường hợp không có phiếu nhập -->
    <?php if (empty($receipts)): ?>

        <div class="card-body text-center py-5">

            <?php if ($keyword !== ''): ?>

                <h5 class="fw-bold">
                    Không tìm thấy phiếu nhập
                </h5>

                <p class="text-secondary">
                    Vui lòng thử mã phiếu hoặc tên nhà cung cấp khác.
                </p>

                <a href="index.php?controller=warehouse&action=history"
                   class="btn btn-outline-primary">

                    Xem tất cả phiếu nhập

                </a>

            <?php else: ?>

                <h5 class="fw-bold">
                    Chưa có phiếu nhập kho nào
                </h5>

                <p class="text-secondary">
                    Hãy thực hiện nhập kho để tạo phiếu nhập mới.
                </p>

                <a href="index.php?controller=warehouse&action=import"
                   class="btn btn-primary">

                    Nhập kho

                </a>

            <?php endif; ?>

        </div>

    <?php else: ?>

        <!-- Danh sách phiếu nhập được WarehouseService
             sắp xếp từ mới nhất đến cũ nhất. -->
        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0">

                <thead class="table-light">

                    <tr>
                        <th class="ps-3 text-nowrap">Mã phiếu nhập</th>
                        <th class="text-nowrap">Ngày nhập</th>
                        <th>Nhà cung cấp</th>
                        <th class="text-center">Mã NV nhập</th>
                        <th class="text-end text-nowrap">Tổng tiền nhập</th>
                        <th class="text-center">Thao tác</th>
                    </tr>

                </thead>

                <tbody>

                    <!-- Mỗi phần tử là một đối tượng ImportReceipt -->
                    <?php foreach ($receipts as $receipt): ?>

                        <?php

                        // Định dạng ngày nhập kho.
                        $timestamp = strtotime($receipt->NgayNhap ?? '');

                        $receiptDate = $timestamp !== false
                            ? date('d/m/Y H:i', $timestamp)
                            : 'Không xác định';

                        // Hiển thị số tiền với tối đa 2 chữ số thập phân.
                        // Việc định dạng chỉ phục vụ hiển thị.
                        $total = number_format(
                            (float)$receipt->TongTien,
                            2,
                            ',',
                            '.'
                        );

                        $total = rtrim(rtrim($total, '0'), ',');

                        ?>

                        <tr>

                            <!-- Mã phiếu nhập -->
                            <td class="ps-3 py-3 fw-bold text-nowrap">

                                #<?= $receipt->MaPN ?>

                            </td>

                            <!-- Ngày nhập kho -->
                            <td class="text-nowrap">

                                <?= htmlspecialchars($receiptDate) ?>

                            </td>

                            <!-- Nhà cung cấp -->
                            <td>

                                <span class="fw-semibold">

                                    <?= htmlspecialchars($receipt->NhaCungCap) ?>

                                </span>

                            </td>

                            <!-- Mã nhân viên lập phiếu nhập -->
                            <td class="text-center">

                                <?= $receipt->MaNV ?>

                            </td>

                            <!-- Tổng tiền phiếu nhập -->
                            <td class="text-end fw-bold text-nowrap">

                                <?= $total ?> ₫

                            </td>

                            <!-- Xem chi tiết phiếu nhập -->
                            <td class="text-center">

                                <!-- history() gọi showDetail() khi URL có id -->
                                <a href="index.php?controller=warehouse&action=history&id=<?= $receipt->MaPN ?>"
                                   class="btn btn-outline-primary btn-sm text-nowrap">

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
