<!-- View nhật ký hệ thống dành cho Admin.
     DashboardController tự sử dụng layout admin.php. -->

<?php

// Danh sách hành động được ghi nhận bởi Trigger.
$actionLabels = [
    'INSERT' => 'Thêm mới',
    'UPDATE' => 'Cập nhật'
];

// Màu hiển thị hành động.
$actionColors = [
    'INSERT' => 'success',
    'UPDATE' => 'primary'
];

?>

<!-- Tiêu đề trang -->
<div class="d-flex justify-content-between align-items-center
            flex-wrap gap-3 mb-4">

    <div>

        <h2 class="fw-bold mb-1">
            Nhật ký hệ thống
        </h2>

        <p class="text-secondary mb-0">
            Theo dõi lịch sử thay đổi giá vốn, giá bán và số lượng tồn kho.
        </p>

    </div>

    <a href="index.php?controller=dashboard&action=index"
       class="btn btn-outline-primary">

        Quay lại Dashboard

    </a>

</div>

<!-- BỘ LỌC AUDIT LOG -->
<div class="card border-0 shadow-sm rounded-3 mb-4">

    <div class="card-body p-4">

        <h5 class="fw-bold mb-4">

            Tìm kiếm và lọc nhật ký

        </h5>

        <form method="GET" data-live-filter
              action="index.php"
              class="row g-3 align-items-end">

            <!-- Tham số điều hướng của Router -->
            <input type="hidden" name="controller" value="dashboard">
            <input type="hidden" name="action" value="auditLog">

            <!-- Từ ngày -->
            <div class="col-12 col-md-6 col-xl-3">

                <label for="from_date" class="form-label fw-semibold">

                    Từ ngày

                </label>

                <input type="date"
                       class="form-control"
                       id="from_date"
                       name="from_date"
                       min="1753-01-01"
                       max="9999-12-31"
                       value="<?= htmlspecialchars($fromDate) ?>">

            </div>

            <!-- Đến ngày -->
            <div class="col-12 col-md-6 col-xl-3">

                <label for="to_date" class="form-label fw-semibold">

                    Đến ngày

                </label>

                <input type="date"
                       class="form-control"
                       id="to_date"
                       name="to_date"
                       min="1753-01-01"
                       max="9999-12-31"
                       value="<?= htmlspecialchars($toDate) ?>">

            </div>

            <!-- Từ khóa tìm kiếm -->
            <div class="col-12 col-md-6 col-xl-4">

                <label for="keyword" class="form-label fw-semibold">

                    Từ khóa tìm kiếm

                </label>

                <input type="search"
                       class="form-control"
                       id="keyword"
                       name="keyword"
                       maxlength="200"
                       placeholder="SQL Login hoặc đối tượng..."
                       value="<?= htmlspecialchars($keyword) ?>">

            </div>

            <!-- Lọc theo hành động -->
            <div class="col-12 col-md-6 col-xl-2">

                <label for="log_action" class="form-label fw-semibold">

                    Hành động

                </label>

                <!-- Dùng log_action để không trùng action của Router -->
                <select class="form-select"
                        id="log_action"
                        name="log_action">

                    <option value="">
                        Tất cả
                    </option>

                    <?php foreach ($actionLabels as $code => $label): ?>

                        <option value="<?= $code ?>"
                            <?= $logAction === $code ? 'selected' : '' ?>>

                            <?= htmlspecialchars($label) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- Nút tìm kiếm và đặt lại -->
            <div class="col-12 d-flex flex-wrap gap-2 mt-4">

                <button type="submit" class="btn btn-primary">

                    Tìm kiếm

                </button>

                <a data-live-reset href="index.php?controller=dashboard&action=auditLog"
                   class="btn btn-outline-secondary">

                    Đặt lại

                </a>

            </div>

        </form>

    </div>

</div>

<div data-live-part="results">
<!-- Thông báo lỗi khi bộ lọc không hợp lệ -->
<?php if ($error !== ''): ?>

    <div class="alert alert-danger">

        <?= htmlspecialchars($error) ?>

    </div>

<?php else: ?>

    <!-- Thông tin giới hạn hiển thị -->
    <div class="alert alert-info small mb-4">

        Hiển thị tối đa 200 bản ghi mới nhất thỏa mãn điều kiện tìm kiếm.
        Nhật ký được ghi tự động bởi Trigger và chỉ được phép tra cứu.

    </div>

    <!-- BẢNG DANH SÁCH NHẬT KÝ -->
    <div class="card border-0 shadow-sm rounded-3">

        <div class="card-header bg-white p-4">

            <div class="d-flex justify-content-between align-items-center
                        flex-wrap gap-2">

                <h5 class="fw-bold mb-0">

                    Danh sách nhật ký

                </h5>

                <span class="small text-secondary">

                    <?= count($logs) ?> bản ghi

                </span>

            </div>

        </div>

        <!-- Trường hợp không có nhật ký -->
        <?php if (empty($logs)): ?>

            <div class="card-body text-center py-5">

                <?php if ($fromDate !== ''
                    || $toDate !== ''
                    || $keyword !== ''
                    || $logAction !== ''): ?>

                    <h5 class="fw-bold">

                        Không tìm thấy nhật ký

                    </h5>

                    <p class="text-secondary">

                        Không có bản ghi phù hợp với điều kiện tìm kiếm.

                    </p>

                    <a href="index.php?controller=dashboard&action=auditLog"
                       class="btn btn-outline-primary">

                        Xem tất cả nhật ký

                    </a>

                <?php else: ?>

                    <h5 class="fw-bold">

                        Chưa có nhật ký hệ thống

                    </h5>

                    <p class="text-secondary mb-0">

                        Nhật ký sẽ được ghi khi phát sinh thao tác
                        thêm mới biến thể hoặc cập nhật giá và tồn kho.

                    </p>

                <?php endif; ?>

            </div>

        <?php else: ?>

            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">

                        <tr>
                            <th class="ps-3 text-nowrap">Mã log</th>
                            <th class="text-nowrap">Thời gian</th>
                            <th class="text-nowrap">SQL Login</th>
                            <th>Đối tượng</th>
                            <th class="text-center">Hành động</th>
                            <th class="text-nowrap">Giá trị cũ</th>
                            <th class="text-nowrap">Giá trị mới</th>
                        </tr>

                    </thead>

                    <tbody>

                        <!-- Mỗi phần tử là một đối tượng AuditLog -->
                        <?php foreach ($logs as $log): ?>

                            <?php

                            // Xác định màu tương ứng với hành động.
                            $actionColor =
                                $actionColors[$log->HanhDong]
                                ?? 'secondary';

                            // Định dạng thời gian phát sinh nhật ký.
                            $timestamp = strtotime(
                                $log->ThoiGian ?? ''
                            );

                            $logTime = $timestamp !== false
                                ? date('d/m/Y H:i:s', $timestamp)
                                : 'Không xác định';

                            ?>

                            <tr>

                                <!-- Mã nhật ký -->
                                <td class="ps-3 py-3 fw-semibold text-nowrap">

                                    #<?= htmlspecialchars($log->MaLog) ?>

                                </td>

                                <!-- Thời gian -->
                                <td class="text-nowrap">

                                    <?= htmlspecialchars($logTime) ?>

                                </td>

                                <!-- Tài khoản SQL Login thực hiện thao tác -->
                                <td>

                                    <span class="fw-semibold text-primary">

                                        <?= htmlspecialchars($log->SqlUser) ?>

                                    </span>

                                </td>

                                <!-- Đối tượng bị thay đổi -->
                                <td>

                                    <div class="text-break">

                                        <?= htmlspecialchars($log->DoiTuong) ?>

                                    </div>

                                </td>

                                <!-- Hành động INSERT hoặc UPDATE -->
                                <td class="text-center">

                                    <span class="badge text-bg-<?= $actionColor ?>">

                                        <?= htmlspecialchars(
                                            $log->getActionName()
                                        ) ?>

                                    </span>

                                    <div class="small text-secondary mt-1">

                                        <?= htmlspecialchars($log->HanhDong) ?>

                                    </div>

                                </td>

                                <!-- Giá trị trước khi thay đổi -->
                                <td>

                                    <?php if ($log->GiaTriCu !== null): ?>

                                        <span class="text-danger text-break">

                                            <?= htmlspecialchars(
                                                $log->GiaTriCu
                                            ) ?>

                                        </span>

                                    <?php else: ?>

                                        <span class="text-secondary">

                                            NULL

                                        </span>

                                    <?php endif; ?>

                                </td>

                                <!-- Giá trị sau khi thay đổi -->
                                <td>

                                    <?php if ($log->GiaTriMoi !== null): ?>

                                        <span class="text-success fw-semibold
                                                     text-break">

                                            <?= htmlspecialchars(
                                                $log->GiaTriMoi
                                            ) ?>

                                        </span>

                                    <?php else: ?>

                                        <span class="text-secondary">

                                            NULL

                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </div>

<?php endif; ?>
</div>
