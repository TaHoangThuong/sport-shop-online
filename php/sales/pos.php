<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Kiểm tra quyền truy cập (Sales hoặc Admin)
$role = strtoupper((string) ($_SESSION['role'] ?? ''));
if ($role !== 'SALES' && $role !== 'ADMIN') {
    http_response_code(403);
    die('<h3>403 Forbidden</h3><p>Bạn không có quyền truy cập màn hình đặt đơn online.</p>');
}

$configFile = dirname(__DIR__) . '/config/db.example.php';
$localFile  = dirname(__DIR__) . '/config/db.local.php';
if (!is_file($configFile) || !is_file($localFile)) {
    http_response_code(500);
    die('<h3>500 Config Error</h3><p>Thiếu cấu hình CSDL (db.example.php hoặc db.local.php).</p>');
}

require_once $configFile;
$roleKey = $role === 'ADMIN' ? 'admin' : 'sales';
$pdo     = get_db_connection($roleKey);

$maNV    = (int) ($_SESSION['user_id'] ?? 2); // ID nhân viên bán hàng đang đăng nhập
$message = '';
$msgType = '';

// Xử lý khi submit form đặt đơn online
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $maKH         = !empty($_POST['MaKH']) ? (int) $_POST['MaKH'] : null;
    $diaChiGiao   = trim((string) ($_POST['DiaChiGiao'] ?? ''));
    $phuongThucTT = (string) ($_POST['PhuongThucTT'] ?? 'COD');
    $phiShip      = (float) ($_POST['PhiShip'] ?? 0);
    $maBienThe    = (int) ($_POST['MaBienThe'] ?? 0);
    $soLuong      = (int) ($_POST['SoLuong'] ?? 0);

    if ($diaChiGiao === '' || $maBienThe <= 0 || $soLuong <= 0) {
        $message = 'Vui lòng nhập đầy đủ địa chỉ giao hàng, chọn biến thể và số lượng > 0.';
        $msgType = 'warning';
    } else {
        try {
            $maDHOut = 0;
            $sql = 'DECLARE @OutID INT;
                    EXEC dbo.sp_TaoDonHangOnline
                        @MaKH         = ?,
                        @MaNV_XuLy    = ?,
                        @DiaChiGiao   = ?,
                        @PhuongThucTT = ?,
                        @PhiShip      = ?,
                        @MaBienThe    = ?,
                        @SoLuong      = ?,
                        @MaDHOut      = @OutID OUTPUT;
                    SELECT @OutID AS MaDHOut;';

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $maKH,
                $maNV,
                $diaChiGiao,
                $phuongThucTT,
                $phiShip,
                $maBienThe,
                $soLuong,
            ]);

            // Duyệt qua result set để lấy giá trị @MaDHOut
            do {
                if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    if (isset($row['MaDHOut'])) {
                        $maDHOut = (int) $row['MaDHOut'];
                    }
                }
            } while ($stmt->nextRowset());

            $message = "Đặt đơn online thành công! Mã đơn hàng: <strong>#{$maDHOut}</strong> (Trạng thái: CHO_XAC_NHAN).";
            $msgType = 'success';
        } catch (PDOException $e) {
            error_log('pos.php sp_TaoDonHangOnline error: ' . $e->getMessage());
            $errText = $e->getMessage();
            $message = '<strong>Giao dịch đã ROLLBACK!</strong> Chi tiết: ' . htmlspecialchars($errText, ENT_QUOTES, 'UTF-8');
            $msgType = 'danger';
        }
    }
}

// Lấy danh sách khách hàng và biến thể sản phẩm (không lấy GiaVon để an toàn RBAC)
$khachHangs = [];
$bienThes   = [];

try {
    $khachHangs = $pdo->query(
        'SELECT MaKH, HoTen, SoDienThoai, DiaChiMacDinh FROM dbo.KhachHang ORDER BY MaKH DESC'
    )->fetchAll(PDO::FETCH_ASSOC);

    $bienThes = $pdo->query('
        SELECT bt.MaBienThe,
               bt.SKU_BienThe,
               sp.TenSP,
               bt.Size,
               bt.MauSac,
               (sp.GiaBan + ISNULL(bt.ChenhLechGia, 0)) AS DonGia,
               bt.SoLuongTon
        FROM dbo.BienTheSanPham AS bt
        INNER JOIN dbo.SanPham AS sp ON bt.MaSP = sp.MaSP
        WHERE bt.TrangThai = 1 AND sp.TrangThai = 1
        ORDER BY sp.TenSP, bt.Size
    ')->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('pos.php load catalog error: ' . $e->getMessage());
    if ($message === '') {
        $message = 'Không thể tải danh mục/khách hàng (kiểm tra quyền SELECT/View trong 06_security_roles.sql): '
            . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        $msgType = 'danger';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Đặt đơn hàng Online - SportStock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="text-primary mb-0">SportStock - Đặt đơn hàng Online (POS)</h3>
            <span class="badge bg-secondary">Vai trò: <?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?></span>
        </div>

        <?php if ($message !== ''): ?>
            <div class="alert alert-<?= htmlspecialchars($msgType, ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show" role="alert">
                <?= $message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white fw-bold">
                Tạo đơn hàng mới (gọi sp_TaoDonHangOnline)
            </div>
            <div class="card-body">
                <form method="POST" class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Khách hàng</label>
                        <select name="MaKH" class="form-select">
                            <option value="">-- Khách lẻ (NULL) --</option>
                            <?php foreach ($khachHangs as $kh): ?>
                                <option value="<?= (int) $kh['MaKH'] ?>">
                                    <?= htmlspecialchars((string) $kh['HoTen'], ENT_QUOTES, 'UTF-8') ?>
                                    (<?= htmlspecialchars((string) ($kh['SoDienThoai'] ?? ''), ENT_QUOTES, 'UTF-8') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Phương thức thanh toán</label>
                        <select name="PhuongThucTT" class="form-select">
                            <option value="COD">COD (Thanh toán khi nhận hàng)</option>
                            <option value="CHUYEN_KHOAN">Chuyển khoản</option>
                        </select>
                    </div>

                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Chọn sản phẩm (Size - Màu sắc)</label>
                        <select name="MaBienThe" class="form-select" required>
                            <option value="">-- Chọn sản phẩm --</option>
                            <?php foreach ($bienThes as $bt): ?>
                                <option value="<?= (int) $bt['MaBienThe'] ?>">
                                    <?= htmlspecialchars((string) $bt['TenSP'], ENT_QUOTES, 'UTF-8') ?>
                                    | Size: <?= htmlspecialchars((string) $bt['Size'], ENT_QUOTES, 'UTF-8') ?>
                                    | Màu: <?= htmlspecialchars((string) $bt['MauSac'], ENT_QUOTES, 'UTF-8') ?>
                                    | Giá: <?= number_format((float) $bt['DonGia'], 0, ',', '.') ?>đ
                                    | Tồn kho: <?= (int) $bt['SoLuongTon'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Số lượng</label>
                        <input type="number" name="SoLuong" class="form-control" min="1" value="1" required>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Phí ship (VNĐ)</label>
                        <input type="number" name="PhiShip" class="form-control" min="0" step="1000" value="30000">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Địa chỉ giao hàng</label>
                        <input type="text" name="DiaChiGiao" class="form-control" placeholder="Nhập địa chỉ nhận hàng..." required>
                    </div>

                    <div class="col-12 text-end">
                        <button type="submit" class="btn btn-primary px-4">Xác nhận đặt đơn</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>