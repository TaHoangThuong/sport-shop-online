<!-- View Dashboard và báo cáo doanh thu dành cho Admin.
     DashboardController tự sử dụng layout admin.php. -->

<?php

// Hàm định dạng tiền để hiển thị.
$formatMoney = function ($amount): string {

    $money = number_format((float)$amount, 2, ',', '.');

    return rtrim(rtrim($money, '0'), ',') . ' ₫';
};

// Hàm định dạng ngày.
$formatDate = function (
    $value,
    string $format = 'd/m/Y'
): string {

    $timestamp = strtotime((string)$value);

    return $timestamp !== false
        ? date($format, $timestamp)
        : 'Không xác định';
};

?>

<!-- Tiêu đề trang -->
<div class="d-flex justify-content-between align-items-center
            flex-wrap gap-3 mb-4">

    <div>

        <h2 class="fw-bold mb-1">
            Dashboard và báo cáo
        </h2>

        <p class="text-secondary mb-0">
            Thống kê doanh thu từ các đơn hàng đã giao theo ngày đặt.
        </p>

    </div>

    <a href="index.php?controller=dashboard&action=auditLog"
       class="btn btn-outline-primary">

        Nhật ký hệ thống

    </a>

</div>

<!-- BỘ LỌC THỜI GIAN -->
<div class="card border-0 shadow-sm rounded-3 mb-4">

    <div class="card-body p-4">

        <h5 class="fw-bold mb-3">
            Bộ lọc báo cáo
        </h5>

        <form method="GET" data-live-filter
              action="index.php"
              class="row g-3 align-items-end">

            <input type="hidden" name="controller" value="dashboard">
            <input type="hidden" name="action" value="index">

            <!-- Từ ngày -->
            <div class="col-12 col-md-4">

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
            <div class="col-12 col-md-4">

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

            <!-- Nút lọc báo cáo -->
            <div class="col-12 col-md-auto d-flex flex-wrap gap-2">

                <button type="submit" class="btn btn-primary">

                    Lọc báo cáo

                </button>

                <a data-live-reset href="index.php?controller=dashboard&action=index"
                   class="btn btn-outline-secondary">

                    Đặt lại

                </a>

            </div>

        </form>

        <p class="form-text mt-3 mb-0">
            Bỏ trống ngày để không giới hạn thời gian tương ứng.
        </p>

    </div>

</div>

<div data-live-part="results">
<!-- Thông báo lỗi khi bộ lọc không hợp lệ -->
<?php if ($error !== ''): ?>

    <div class="alert alert-danger">

        <?= htmlspecialchars($error) ?>

    </div>

<?php elseif (empty($kpis)): ?>

    <div class="alert alert-info">

        Không có dữ liệu báo cáo để hiển thị.

    </div>

<?php else: ?>

    <?php

    // Chuẩn bị dữ liệu cho các thẻ KPI.
    $cards = [
        [
            'label' => 'Đơn hàng đã giao',
            'value' => number_format(
                (int)$kpis['SoDonDaGiao'], 0, ',', '.'
            ),
            'color' => 'primary'
        ],
        [
            'label' => 'Số lượng đã giao',
            'value' => number_format(
                (float)$kpis['TongSoLuong'], 0, ',', '.'
            ),
            'color' => 'primary'
        ],
        [
            'label' => 'Doanh thu sản phẩm',
            'value' => $formatMoney($kpis['DoanhThuSanPham']),
            'color' => 'success'
        ],
        [
            'label' => 'Tổng phí vận chuyển',
            'value' => $formatMoney($kpis['TongPhiShip']),
            'color' => 'warning'
        ],
        [
            'label' => 'Tổng thanh toán',
            'value' => $formatMoney($kpis['TongThanhToan']),
            'color' => 'success'
        ]
    ];

    // Tìm doanh thu cao nhất để xác định tỷ lệ thanh biểu đồ.
    $maxRevenue = 0;

    foreach ($revenueByDay as $day) {

        $maxRevenue = max(
            $maxRevenue,
            (float)$day['DoanhThuSanPham']
        );
    }

    ?>

    <!-- ==================================================
         1. CÁC THẺ THỐNG KÊ KPI
         ================================================== -->

    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3
                row-cols-xxl-5 g-3 mb-3">

        <?php foreach ($cards as $card): ?>

            <div class="col">

                <div class="card border-0 shadow-sm rounded-3
                            h-100 border-start border-4
                            border-<?= $card['color'] ?>">

                    <div class="card-body p-4">

                        <p class="small text-secondary mb-2">

                            <?= htmlspecialchars($card['label']) ?>

                        </p>

                        <h4 class="fw-bold text-<?= $card['color'] ?>
                                   text-break mb-0">

                            <?= htmlspecialchars($card['value']) ?>

                        </h4>

                    </div>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

    <p class="small text-secondary mb-4">
        Tổng thanh toán là số tiền ghi nhận trên các đơn đã giao,
        không phải số tiền thực nhận đã được xác minh.
    </p>

    <!-- ==================================================
         2. BIỂU ĐỒ DOANH THU THEO NGÀY
         ================================================== -->

    <div class="card border-0 shadow-sm rounded-3 mb-4">

        <div class="card-body p-4">

            <h5 class="fw-bold mb-2">

                Doanh thu sản phẩm theo ngày đặt

            </h5>

            <p class="small text-secondary mb-4">
                Chỉ thống kê các ngày có đơn hàng đã giao.
                Doanh thu sản phẩm chưa bao gồm phí vận chuyển.
            </p>

            <?php if (empty($revenueByDay)): ?>

                <div class="text-center text-secondary py-4">

                    Chưa có doanh thu trong khoảng thời gian đã chọn.

                </div>

            <?php else: ?>

                <!-- Biểu đồ thanh ngang bằng Bootstrap Progress.
                     Không cần sử dụng thêm thư viện Chart.js. -->
                <?php foreach ($revenueByDay as $day): ?>

                    <?php

                    $revenue = (float)$day['DoanhThuSanPham'];

                    // Tính tỷ lệ thanh theo ngày có doanh thu cao nhất.
                    $percent = $maxRevenue > 0
                        ? max(0, min(100, $revenue / $maxRevenue * 100))
                        : 0;

                    ?>

                    <div class="mb-4">

                        <!-- Ngày và doanh thu -->
                        <div class="d-flex justify-content-between
                                    align-items-center gap-2 mb-2">

                            <span class="small fw-semibold">

                                <?= $formatDate($day['Ngay']) ?>

                            </span>

                            <strong class="small text-success">

                                <?= $formatMoney($revenue) ?>

                            </strong>

                        </div>

                        <!-- Thanh biểu đồ -->
                        <div class="progress rounded-pill"
                             style="height: 16px;"
                             aria-hidden="true">

                            <div class="progress-bar bg-success rounded-pill"
                                 style="width: <?= number_format(
                                     $percent,
                                     2,
                                     '.',
                                     ''
                                 ) ?>%;">

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

                <p class="small text-secondary mb-0">
                    Thanh dài nhất tương ứng với ngày có doanh thu cao nhất.
                </p>

            <?php endif; ?>

        </div>

    </div>

    <!-- ==================================================
         3. BẢNG DANH SÁCH ĐƠN HÀNG ĐÃ GIAO
         ================================================== -->

    <div class="card border-0 shadow-sm rounded-3">

        <div class="card-header bg-white p-4">

            <div class="d-flex justify-content-between align-items-center
                        flex-wrap gap-2">

                <h5 class="fw-bold mb-0">

                    Danh sách đơn hàng đã giao

                </h5>

                <span class="text-secondary small">

                    <?= count($orders) ?> đơn hàng

                </span>

            </div>

        </div>

        <!-- Trường hợp không có đơn hàng đã giao -->
        <?php if (empty($orders)): ?>

            <div class="card-body text-center py-5">

                <h5 class="fw-semibold mb-0">
                    Không có đơn hàng đã giao trong khoảng ngày đã chọn.
                </h5>

            </div>

        <?php else: ?>

            <!-- Dữ liệu được lấy từ vw_DoanhThu_DonOnline -->
            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">

                        <tr>
                            <th class="ps-3 text-nowrap">Mã đơn</th>
                            <th class="text-nowrap">Ngày đặt</th>
                            <th class="text-nowrap">Mã KH</th>
                            <th class="text-nowrap">Mã NV</th>
                            <th class="text-center">SL</th>
                            <th class="text-end text-nowrap">Tiền hàng</th>
                            <th class="text-end text-nowrap">Phí ship</th>
                            <th class="text-end text-nowrap">
                                Tổng thanh toán
                            </th>
                            <th class="text-center">Thao tác</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($orders as $order): ?>

                            <tr>

                                <!-- Mã đơn hàng -->
                                <td class="ps-3 py-3 fw-bold text-nowrap">

                                    #<?= $order['MaDH'] ?>

                                </td>

                                <!-- Ngày đặt hàng -->
                                <td class="text-nowrap">

                                    <?= $formatDate(
                                        $order['NgayDat'],
                                        'd/m/Y H:i'
                                    ) ?>

                                </td>

                                <!-- Mã khách hàng -->
                                <td>

                                    <?= $order['MaKH'] ?>

                                </td>

                                <!-- Mã nhân viên xử lý -->
                                <td>

                                    <?= $order['MaNV_XuLy'] ?>

                                </td>

                                <!-- Tổng số lượng sản phẩm -->
                                <td class="text-center">

                                    <?= $order['TongSoLuong'] ?>

                                </td>

                                <!-- Doanh thu sản phẩm -->
                                <td class="text-end text-nowrap">

                                    <?= $formatMoney(
                                        $order['DoanhThuSanPham']
                                    ) ?>

                                </td>

                                <!-- Phí vận chuyển -->
                                <td class="text-end text-nowrap">

                                    <?= $formatMoney(
                                        $order['PhiShip']
                                    ) ?>

                                </td>

                                <!-- Tổng thanh toán -->
                                <td class="text-end fw-bold text-success
                                           text-nowrap">

                                    <?= $formatMoney(
                                        $order['TongThanhToan']
                                    ) ?>

                                </td>

                                <!-- Xem chi tiết đơn hàng -->
                                <td class="text-center">

                                    <a href="index.php?controller=order&action=detail&id=<?= $order['MaDH'] ?>"
                                       class="btn btn-outline-primary
                                              btn-sm text-nowrap">

                                        Chi tiết

                                    </a>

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
