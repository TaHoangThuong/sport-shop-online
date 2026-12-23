<?php
declare(strict_types=1);
session_start();
$_SESSION['role'] = 'ADMIN'; // TAM THOI DE TEST GIAO DIEN - NHO XOA TRUOC KHI COMMIT
// 1. Kiem tra phien dang nhap & phan quyen RBAC (Chi cho phep ADMIN)
$role = strtoupper((string)($_SESSION['role'] ?? ''));
if ($role === '') {
    header('Location: ../auth/login.php');
    exit;
}
if ($role !== 'ADMIN') {
    http_response_code(403);
    echo '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8">'
       . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">'
       . '<title>403 - Không có quyền truy cập</title></head><body class="bg-light d-flex align-items-center vh-100">'
       . '<div class="container text-center"><div class="alert alert-danger shadow-sm d-inline-block p-4">'
       . '<h3 class="mb-2">403 - Truy cập bị từ chối</h3>'
       . '<p class="mb-3">Trang Quản trị (Admin Dashboard) chỉ dành cho vai trò <strong>ADMIN</strong>.</p>'
       . '<a href="../auth/login.php" class="btn btn-outline-danger btn-sm">Quay lại đăng nhập</a>'
       . '</div></div></body></html>';
    exit;
}

// 2. Ket noi SQL Server dung ham chuan cua nhom (khong dung sa, khong gia dinh $conn)
require_once __DIR__ . '/../config/db.example.php';

$flashSuccess = '';
$flashError   = '';

try {
    $pdo = get_db_connection('admin');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Throwable $e) {
    die('Lỗi kết nối CSDL (profile admin): ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}

// 3. Xu ly POST: Cap nhat trang thai don hang online (hoac huy don & hoan kho)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_order_status') {
    $maDH       = filter_input(INPUT_POST, 'ma_dh', FILTER_VALIDATE_INT);
    $trangThai  = trim((string)($_POST['trang_thai'] ?? ''));
    $maVanDon   = trim((string)($_POST['ma_van_don'] ?? ''));
    $allowed    = ['CHO_XAC_NHAN', 'DANG_GIAO', 'DA_GIAO', 'DA_HUY'];

    if (!$maDH || !in_array($trangThai, $allowed, true)) {
        $flashError = 'Dữ liệu đơn hàng hoặc trạng thái không hợp lệ.';
    } else {
        try {
            if ($trangThai === 'DA_HUY') {
                // Goi Stored Procedure cua TV2 de hoan ton kho an toan trong Transaction
                $stmtCancel = $pdo->prepare('EXEC dbo.sp_HuyDonHang_HoanKho @MaDH = :maDH');
                $stmtCancel->execute([':maDH' => $maDH]);
                $flashSuccess = "Đã hủy đơn #$maDH và hoàn trả tồn kho qua sp_HuyDonHang_HoanKho.";
            } else {
                // Kiem tra trang thai hien tai, chan sua don da ket thuc (DA_GIAO / DA_HUY)
                $stmtCheck = $pdo->prepare('SELECT TrangThai FROM dbo.DonHangOnline WHERE MaDH = :maDH');
                $stmtCheck->execute([':maDH' => $maDH]);
                $currentStatus = $stmtCheck->fetchColumn();

                if ($currentStatus === false) {
                    $flashError = "Không tìm thấy đơn hàng #$maDH.";
                } elseif (in_array($currentStatus, ['DA_GIAO', 'DA_HUY'], true)) {
                    $flashError = "Đơn #$maDH đang ở trạng thái $currentStatus, không thể thay đổi thêm.";
                } else {
                    $stmtUpd = $pdo->prepare(
                        'UPDATE dbo.DonHangOnline
                         SET TrangThai = :trangThai,
                             MaVanDon  = CASE WHEN :maVanDon <> \'\' THEN :maVanDon2 ELSE MaVanDon END
                         WHERE MaDH = :maDH'
                    );
                    $stmtUpd->execute([
                        ':trangThai' => $trangThai,
                        ':maVanDon'  => $maVanDon,
                        ':maVanDon2' => $maVanDon,
                        ':maDH'      => $maDH,
                    ]);
                    $flashSuccess = "Đã cập nhật đơn #$maDH sang trạng thái $trangThai.";
                }
            }
        } catch (PDOException $e) {
            $flashError = 'Lỗi SQL Server khi cập nhật đơn #' . $maDH . ': ' . $e->getMessage();
        }
    }
}

// 4. Lay thong tin phien SQL hien tai (phuc vu minh chung bao cao Word)
$sqlContext = $pdo->query('SELECT SUSER_SNAME() AS SqlLogin, USER_NAME() AS DbUser, DB_NAME() AS DbName')
                  ->fetch(PDO::FETCH_ASSOC) ?: ['SqlLogin' => 'N/A', 'DbUser' => 'N/A', 'DbName' => 'N/A'];

// 5. KPI tong quan he thong
$kpi = $pdo->query(
    "SELECT
        ISNULL(SUM(CASE WHEN TrangThai = 'DA_GIAO' THEN TongTien ELSE 0 END), 0) AS DoanhThuDaGiao,
        ISNULL(SUM(CASE WHEN TrangThai <> 'DA_HUY' THEN TongTien ELSE 0 END), 0) AS TongGiaTriDonHopLe,
        SUM(CASE WHEN TrangThai = 'CHO_XAC_NHAN' THEN 1 ELSE 0 END)              AS DonChoXacNhan,
        SUM(CASE WHEN TrangThai = 'DANG_GIAO'    THEN 1 ELSE 0 END)              AS DonDangGiao,
        COUNT(*)                                                                  AS TongSoDon
     FROM dbo.DonHangOnline"
)->fetch(PDO::FETCH_ASSOC);

$totalLogs = (int)$pdo->query('SELECT COUNT(*) FROM dbo.AuditLog')->fetchColumn();

// 6. Bao cao doanh thu tong hop dung GROUPING SETS + ROLLUP (Murach SQL Server Ch.5)
$revenueRows = $pdo->query(
    "SELECT
        ISNULL(dm.LoaiNganh, 'TONG_CONG')         AS LoaiNganh,
        ISNULL(dh.TrangThai, 'TAT_CA_TRANG_THAI') AS TrangThaiDon,
        COUNT(DISTINCT dh.MaDH)                   AS SoDonHang,
        SUM(ct.SoLuong)                           AS TongSoLuong,
        SUM(ct.SoLuong * ct.DonGia)               AS DoanhThuHang
     FROM dbo.DonHangOnline dh
     INNER JOIN dbo.ChiTietDonHang ct ON dh.MaDH = ct.MaDH
     INNER JOIN dbo.BienTheSanPham bt ON ct.MaBienThe = bt.MaBienThe
     INNER JOIN dbo.SanPham sp        ON bt.MaSP = sp.MaSP
     INNER JOIN dbo.DanhMuc dm        ON sp.MaDM = dm.MaDM
     WHERE dh.TrangThai <> 'DA_HUY'
     GROUP BY GROUPING SETS (ROLLUP(dm.LoaiNganh, dh.TrangThai))
     ORDER BY GROUPING(dm.LoaiNganh), dm.LoaiNganh, GROUPING(dh.TrangThai), dh.TrangThai"
)->fetchAll(PDO::FETCH_ASSOC);

// 7. Danh sach don hang online (co bo loc theo trang thai)
$filterStatus = trim((string)($_GET['status'] ?? ''));
$orderSql = "SELECT
                dh.MaDH,
                ISNULL(kh.HoTen, N'Khách vãng lai') AS TenKhachHang,
                ISNULL(kh.SoDienThoai, '-')         AS SoDienThoai,
                nd.HoTen                            AS NhanVienXuLy,
                dh.NgayDat,
                dh.DiaChiGiao,
                dh.PhuongThucTT,
                dh.PhiShip,
                dh.MaVanDon,
                dh.TongTien,
                dh.TrangThai
             FROM dbo.DonHangOnline dh
             LEFT JOIN dbo.KhachHang kh ON dh.MaKH = kh.MaKH
             INNER JOIN dbo.NguoiDung nd ON dh.MaNV_XuLy = nd.MaND";

if (in_array($filterStatus, ['CHO_XAC_NHAN', 'DANG_GIAO', 'DA_GIAO', 'DA_HUY'], true)) {
    $stmtOrders = $pdo->prepare($orderSql . ' WHERE dh.TrangThai = :st ORDER BY dh.NgayDat DESC');
    $stmtOrders->execute([':st' => $filterStatus]);
    $orders = $stmtOrders->fetchAll(PDO::FETCH_ASSOC);
} else {
    $orders = $pdo->query($orderSql . ' ORDER BY dh.NgayDat DESC')->fetchAll(PDO::FETCH_ASSOC);
}

// 8. Nhat ky kiem toan (AuditLog - 50 ban ghi moi nhat)
$auditLogs = $pdo->query(
    'SELECT TOP 50 MaLog, ThoiGian, SqlUser, DoiTuong, HanhDong, GiaTriCu, GiaTriMoi
     FROM dbo.AuditLog
     ORDER BY ThoiGian DESC, MaLog DESC'
)->fetchAll(PDO::FETCH_ASSOC);

// Helper dinh dang tien & mau badge Bootstrap
function formatVnd(mixed $amount): string {
    return number_format((float)$amount, 0, ',', '.') . ' đ';
}

function statusBadge(string $status): string {
    return match ($status) {
        'CHO_XAC_NHAN' => '<span class="badge text-bg-warning">Chờ xác nhận</span>',
        'DANG_GIAO'    => '<span class="badge text-bg-info">Đang giao</span>',
        'DA_GIAO'      => '<span class="badge text-bg-success">Đã giao</span>',
        'DA_HUY'       => '<span class="badge text-bg-danger">Đã hủy</span>',
        default        => '<span class="badge text-bg-secondary">' . htmlspecialchars($status, ENT_QUOTES, 'UTF-8') . '</span>',
    };
}

function h(mixed $val): string {
    return htmlspecialchars((string)($val ?? ''), ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - SportShop Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm mb-4">
    <div class="container-fluid px-4">
        <a class="navbar-brand fw-bold" href="dashboard.php">
            <i class="bi bi-trophy-fill text-warning me-2"></i>SportShop Admin
        </a>
        <div class="d-flex flex-wrap align-items-center gap-2 text-white small">
            <span class="badge text-bg-primary">
                <i class="bi bi-database me-1"></i>DB: <?= h($sqlContext['DbName']) ?>
            </span>
            <span class="badge text-bg-secondary">
                <i class="bi bi-person-badge me-1"></i>SUSER_SNAME(): <?= h($sqlContext['SqlLogin']) ?>
            </span>
            <span class="badge text-bg-success">
                USER_NAME(): <?= h($sqlContext['DbUser']) ?>
            </span>
            <a href="../catalog/products.php" class="btn btn-outline-light btn-sm ms-2">Catalog</a>
            <a href="../sales/pos.php" class="btn btn-outline-light btn-sm">POS</a>
            <a href="../warehouse/import.php" class="btn btn-outline-light btn-sm">Nhập kho</a>
            <a href="../auth/login.php?logout=1" class="btn btn-danger btn-sm">
                <i class="bi bi-box-arrow-right"></i> Đăng xuất
            </a>
        </div>
    </div>
</nav>

<div class="container-fluid px-4 pb-5">

    <!-- Thong bao ket qua thao tac -->
    <?php if ($flashSuccess !== ''): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><?= h($flashSuccess) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if ($flashError !== ''): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?= h($flashError) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- 4 The KPI Tong quan -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-success">
                <div class="card-body">
                    <div class="text-muted small text-uppercase fw-semibold">Doanh thu đã giao</div>
                    <div class="fs-4 fw-bold text-success mt-1"><?= formatVnd($kpi['DoanhThuDaGiao']) ?></div>
                    <div class="small text-muted">Tổng hợp lệ: <?= formatVnd($kpi['TongGiaTriDonHopLe']) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-warning">
                <div class="card-body">
                    <div class="text-muted small text-uppercase fw-semibold">Đơn chờ xác nhận</div>
                    <div class="fs-4 fw-bold text-warning mt-1"><?= (int)$kpi['DonChoXacNhan'] ?> đơn</div>
                    <div class="small text-muted">Tổng số đơn: <?= (int)$kpi['TongSoDon'] ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-info">
                <div class="card-body">
                    <div class="text-muted small text-uppercase fw-semibold">Đơn đang giao</div>
                    <div class="fs-4 fw-bold text-info mt-1"><?= (int)$kpi['DonDangGiao'] ?> đơn</div>
                    <div class="small text-muted">Theo dõi mã vận đơn</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-dark">
                <div class="card-body">
                    <div class="text-muted small text-uppercase fw-semibold">Bản ghi AuditLog</div>
                    <div class="fs-4 fw-bold text-dark mt-1"><?= $totalLogs ?> log</div>
                    <div class="small text-muted">Giám sát biến động giá & kho</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabs dieu huong 3 chuc nang cua TV5 -->
    <ul class="nav nav-tabs mb-3" id="adminTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#tab-orders" type="button">
                <i class="bi bi-cart-check me-1"></i>Quản lý Đơn hàng Online
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tab-revenue" type="button">
                <i class="bi bi-bar-chart-line me-1"></i>Báo cáo Doanh thu (ROLLUP)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tab-audit" type="button">
                <i class="bi bi-shield-lock me-1"></i>Nhật ký Kiểm toán (AuditLog)
            </button>
        </li>
    </ul>

    <div class="tab-content">
        <!-- TAB 1: QUAN LY DON HANG ONLINE -->
        <div class="tab-pane fade show active" id="tab-orders">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center py-3">
                    <h5 class="mb-0 fw-bold">Danh sách Đơn hàng Online</h5>
                    <div class="btn-group btn-group-sm">
                        <a href="dashboard.php" class="btn <?= $filterStatus === '' ? 'btn-dark' : 'btn-outline-dark' ?>">Tất cả</a>
                        <a href="?status=CHO_XAC_NHAN" class="btn <?= $filterStatus === 'CHO_XAC_NHAN' ? 'btn-warning' : 'btn-outline-warning' ?>">Chờ xác nhận</a>
                        <a href="?status=DANG_GIAO" class="btn <?= $filterStatus === 'DANG_GIAO' ? 'btn-info' : 'btn-outline-info' ?>">Đang giao</a>
                        <a href="?status=DA_GIAO" class="btn <?= $filterStatus === 'DA_GIAO' ? 'btn-success' : 'btn-outline-success' ?>">Đã giao</a>
                        <a href="?status=DA_HUY" class="btn <?= $filterStatus === 'DA_HUY' ? 'btn-danger' : 'btn-outline-danger' ?>">Đã hủy</a>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Mã ĐH</th>
                                <th>Khách hàng</th>
                                <th>Ngày đặt</th>
                                <th>Thanh toán / Ship</th>
                                <th>Tổng tiền</th>
                                <th>Trạng thái</th>
                                <th style="min-width: 310px;">Cập nhật trạng thái & Mã vận đơn</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($orders)): ?>
                                <tr><td colspan="7" class="text-center text-muted py-4">Không có đơn hàng nào.</td></tr>
                            <?php else: ?>
                                <?php foreach ($orders as $o): ?>
                                    <?php $isLocked = in_array($o['TrangThai'], ['DA_GIAO', 'DA_HUY'], true); ?>
                                    <tr>
                                        <td class="fw-bold">#<?= (int)$o['MaDH'] ?></td>
                                        <td>
                                            <div class="fw-semibold"><?= h($o['TenKhachHang']) ?></div>
                                            <div class="text-muted"><?= h($o['SoDienThoai']) ?> · NV: <?= h($o['NhanVienXuLy']) ?></div>
                                        </td>
                                        <td><?= h(substr((string)$o['NgayDat'], 0, 16)) ?></td>
                                        <td>
                                            <span class="badge text-bg-light border"><?= h($o['PhuongThucTT']) ?></span>
                                            <div class="text-muted">Ship: <?= formatVnd($o['PhiShip']) ?></div>
                                        </td>
                                        <td class="fw-bold text-primary"><?= formatVnd($o['TongTien']) ?></td>
                                        <td>
                                            <?= statusBadge((string)$o['TrangThai']) ?>
                                            <?php if (!empty($o['MaVanDon'])): ?>
                                                <div class="text-muted mt-1"><i class="bi bi-truck"></i> <?= h($o['MaVanDon']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($isLocked): ?>
                                                <span class="text-muted fst-italic">Đơn đã đóng (không sửa được)</span>
                                            <?php else: ?>
                                                <form method="POST" class="d-flex gap-1 align-items-center">
                                                    <input type="hidden" name="action" value="update_order_status">
                                                    <input type="hidden" name="ma_dh" value="<?= (int)$o['MaDH'] ?>">
                                                    <input type="text" name="ma_van_don" class="form-control form-control-sm"
                                                           placeholder="Mã vận đơn" value="<?= h($o['MaVanDon']) ?>" style="max-width: 115px;">
                                                    <select name="trang_thai" class="form-select form-select-sm" style="max-width: 135px;">
                                                        <option value="CHO_XAC_NHAN" <?= $o['TrangThai'] === 'CHO_XAC_NHAN' ? 'selected' : '' ?>>Chờ xác nhận</option>
                                                        <option value="DANG_GIAO"    <?= $o['TrangThai'] === 'DANG_GIAO' ? 'selected' : '' ?>>Đang giao</option>
                                                        <option value="DA_GIAO">Đã giao</option>
                                                        <option value="DA_HUY">Hủy & hoàn kho</option>
                                                    </select>
                                                    <button type="submit" class="btn btn-primary btn-sm">Lưu</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 2: BAO CAO DOANH THU (GROUPING SETS / ROLLUP) -->
        <div class="tab-pane fade" id="tab-revenue">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 fw-bold">Báo cáo Doanh thu theo Ngành hàng & Trạng thái (không tính đơn ĐÃ HỦY)</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0 small">
                        <thead class="table-dark">
                            <tr>
                                <th>Loại ngành</th>
                                <th>Trạng thái đơn</th>
                                <th class="text-end">Số đơn</th>
                                <th class="text-end">Tổng SL bán</th>
                                <th class="text-end">Doanh thu tiền hàng</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($revenueRows as $r): ?>
                                <?php
                                    $isGrandTotal = ($r['LoaiNganh'] === 'TONG_CONG');
                                    $isSubTotal   = (!$isGrandTotal && $r['TrangThaiDon'] === 'TAT_CA_TRANG_THAI');
                                    $rowClass     = $isGrandTotal ? 'table-primary fw-bold' : ($isSubTotal ? 'table-secondary fw-semibold' : '');
                                ?>
                                <tr class="<?= $rowClass ?>">
                                    <td><?= h($r['LoaiNganh']) ?></td>
                                    <td><?= $isSubTotal || $isGrandTotal ? h($r['TrangThaiDon']) : statusBadge((string)$r['TrangThaiDon']) ?></td>
                                    <td class="text-end"><?= (int)$r['SoDonHang'] ?></td>
                                    <td class="text-end"><?= (int)$r['TongSoLuong'] ?></td>
                                    <td class="text-end"><?= formatVnd($r['DoanhThuHang']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 3: AUDIT LOG -->
        <div class="tab-pane fade" id="tab-audit">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold">Nhật ký Kiểm toán & Bảo mật (50 bản ghi mới nhất)</h5>
                    <span class="badge text-bg-dark">Nguồn: dbo.AuditLog</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Thời gian</th>
                                <th>SQL User</th>
                                <th>Đối tượng</th>
                                <th>Hành động</th>
                                <th>Giá trị cũ</th>
                                <th>Giá trị mới</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($auditLogs)): ?>
                                <tr><td colspan="7" class="text-center text-muted py-4">Chưa có bản ghi kiểm toán nào.</td></tr>
                            <?php else: ?>
                                <?php foreach ($auditLogs as $log): ?>
                                    <tr>
                                        <td>#<?= (int)$log['MaLog'] ?></td>
                                        <td><?= h(substr((string)$log['ThoiGian'], 0, 19)) ?></td>
                                        <td><code><?= h($log['SqlUser']) ?></code></td>
                                        <td class="fw-semibold"><?= h($log['DoiTuong']) ?></td>
                                        <td><span class="badge text-bg-secondary"><?= h($log['HanhDong']) ?></span></td>
                                        <td class="text-muted"><?= h($log['GiaTriCu'] ?? '-') ?></td>
                                        <td><?= h($log['GiaTriMoi'] ?? '-') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>