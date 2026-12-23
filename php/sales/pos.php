<?php
session_start();

// Kiểm tra quyền truy cập (Sales hoặc Admin)
$role = strtoupper($_SESSION['role'] ?? '');
if ($role !== 'SALES' && $role !== 'ADMIN') {
    http_response_code(403);
    die('<h3>403 Forbidden</h3><p>Bạn không có quyền truy cập màn hình đặt đơn online.</p>');
}

require_once __DIR__ . '/../config/db.local.php'; // Sử dụng biến kết nối PDO $conn

$maNV    = $_SESSION['user_id'] ?? 2; // ID nhân viên bán hàng đang đăng nhập
$message = '';
$msgType = '';

// Xử lý khi submit form đặt đơn online
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $maKH         = !empty($_POST['MaKH']) ? (int)$_POST['MaKH'] : null;
    $diaChiGiao   = trim($_POST['DiaChiGiao'] ?? '');
    $phuongThucTT = $_POST['PhuongThucTT'] ?? 'COD';
    $phiShip      = (float)($_POST['PhiShip'] ?? 0);
    $maBienThe    = (int)($_POST['MaBienThe'] ?? 0);
    $soLuong      = (int)($_POST['SoLuong'] ?? 0);

    if ($diaChiGiao === '' || $maBienThe <= 0 || $soLuong <= 0) {
        $message = 'Vui lòng nhập đầy đủ địa chỉ giao hàng, chọn biến thể và số lượng > 0.';
        $msgType = 'warning';
    } else {
        try {
            $maDHOut = 0;
            $sql = "DECLARE @OutID INT;
                    EXEC sp_TaoDonHangOnline
                        @MaKH         = ?,
                        @MaNV_XuLy    = ?,
                        @DiaChiGiao   = ?,
                        @PhuongThucTT = ?,
                        @PhiShip      = ?,
                        @MaBienThe    = ?,
                        @SoLuong      = ?,
                        @MaDHOut      = @OutID OUTPUT;
                    SELECT @OutID AS MaDHOut;";

            $stmt = $conn->prepare($sql);
            $stmt->execute([
                $maKH,
                $maNV,
                $diaChiGiao,
                $phuongThucTT,
                $phiShip,
                $maBienThe,
                $soLuong
            ]);

            // Duyệt qua result set để lấy giá trị @MaDHOut
            do {
                if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    if (isset($row['MaDHOut'])) {
                        $maDHOut = (int)$row['MaDHOut'];
                    }
                }
            } while ($stmt->nextRowset());

            $message = "Đặt đơn online thành công! Mã đơn hàng: <strong>#$maDHOut</strong> (Trạng thái: CHO_XAC_NHAN).";
            $msgType = 'success';
        } catch (PDOException $e) {
            // Hiển thị thông báo rollback từ SQL Server (THROW 50000 / 50005...)
            $errText = $e->getMessage();
            $message = "<strong>Giao dịch đã ROLLBACK!</strong> Chi tiết: " . htmlspecialchars($errText);
            $msgType = 'danger';
        }
    }
}

// Lấy danh sách khách hàng
$khachHangs = $conn->query("SELECT MaKH, HoTen, SoDienThoai, DiaChiMacDinh FROM KhachHang ORDER BY MaKH DESC")->fetchAll(PDO::FETCH_ASSOC);

// Lấy danh sách biến thể sản phẩm (không lấy GiaVon để an toàn RBAC)
$bienThes = $conn->query("
    SELECT bt.MaBienThe, bt.SKU_BienThe, sp.TenSP, bt.Size, bt.MauSac,
           (sp.GiaBan + bt.ChenhLechGia) AS DonGia, bt.SoLuongTon
    FROM BienTheSanPham bt
    INNER JOIN SanPham sp ON bt.MaSP = sp.MaSP
    WHERE bt.TrangThai = 1 AND sp.TrangThai = 1
    ORDER BY sp.TenSP, bt.Size
")->fetchAll(PDO::FETCH_ASSOC);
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
            <span class="badge bg-secondary">Vai trò: <?= htmlspecialchars($role) ?></span>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?= $msgType ?> alert-dismissible fade show" role="alert">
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
                                <option value="<?= $kh['MaKH'] ?>">
                                    <?= htmlspecialchars($kh['HoTen']) ?> (<?= htmlspecialchars($kh['SoDienThoai']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Phương thức thanh toán</label>
                        <select name="PhuongThucTT" class="form-select">
                            <option value="COD">COD (Thanh toán khi nhận hàng)</option>
                            <option value="CHUYEN_KHOAN">CHUYEN_KHOAN</option>
                        </select>
                    </div>

                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Chọn sản phẩm / Biến thể (Size - Màu sắc)</label>
                        <select name="MaBienThe" class="form-select" required>
                            <option value="">-- Chọn biến thể --</option>
                            <?php foreach ($bienThes as $bt): ?>
                                <option value="<?= $bt['MaBienThe'] ?>">
                                    <?= htmlspecialchars($bt['TenSP']) ?> | Size: <?= htmlspecialchars($bt['Size']) ?>
                                    | Màu: <?= htmlspecialchars($bt['MauSac']) ?>
                                    | Giá: <?= number_format($bt['DonGia'], 0, ',', '.') ?>đ
                                    | Tồn kho: <?= $bt['SoLuongTon'] ?>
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