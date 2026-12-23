<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$role = strtoupper((string) ($_SESSION['role'] ?? ''));
if (!in_array($role, ['WAREHOUSE', 'ADMIN'], true)) {
    if ($role === '') {
        header('Location: ../auth/login.php');
        exit;
    }

    http_response_code(403);
    exit('403 Forbidden - Bạn không có quyền truy cập màn hình nhập kho.');
}

$maNV = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
if ($maNV === false || $maNV === null) {
    http_response_code(403);
    exit('Phiên đăng nhập không có mã nhân viên hợp lệ. Vui lòng đăng nhập lại.');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = (string) $_SESSION['csrf_token'];

$message = '';
$messageType = '';
$variants = [];
$pdo = null;
$form = [
    'NhaCungCap' => '',
    'MaBienThe' => '',
    'SoLuong' => '1',
    'DonGiaNhap' => '',
];

try {
    require_once __DIR__ . '/../config/db.example.php';
    $pdo = get_db_connection($role === 'ADMIN' ? 'admin' : 'warehouse');
} catch (Throwable $e) {
    $message = 'Không thể kết nối cơ sở dữ liệu: ' . $e->getMessage();
    $messageType = 'danger';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo instanceof PDO) {
    foreach ($form as $field => $default) {
        $postedValue = $_POST[$field] ?? $default;
        $form[$field] = is_string($postedValue) ? trim($postedValue) : '';
    }

    $postedToken = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals($csrfToken, $postedToken)) {
        $message = 'Phiên gửi biểu mẫu không hợp lệ. Vui lòng tải lại trang và thử lại.';
        $messageType = 'danger';
    } else {
        $maBienThe = filter_var($form['MaBienThe'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        $soLuong = filter_var($form['SoLuong'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 2147483647],
        ]);
        $giaHopLe = preg_match('/^\d{1,16}(?:\.\d{1,2})?$/D', $form['DonGiaNhap']) === 1;
        $nhaCungCap = $form['NhaCungCap'];

        if ($nhaCungCap === '' || $maBienThe === false || $soLuong === false || !$giaHopLe) {
            $message = 'Vui lòng nhập nhà cung cấp, chọn biến thể, số lượng lớn hơn 0 và đơn giá không âm (tối đa 2 chữ số thập phân).';
            $messageType = 'warning';
        } else {
            try {
                $sql = 'DECLARE @MaPNOut INT;
                        EXEC dbo.sp_NhapKho_BienThe
                            @MaNV = ?,
                            @NhaCungCap = ?,
                            @MaBienThe = ?,
                            @SoLuong = ?,
                            @DonGiaNhap = ?,
                            @MaPNOut = @MaPNOut OUTPUT;
                        SELECT @MaPNOut AS MaPNOut;';
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $maNV,
                    $nhaCungCap,
                    $maBienThe,
                    $soLuong,
                    $form['DonGiaNhap'],
                ]);

                $maPN = null;
                do {
                    $row = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($row !== false && isset($row['MaPNOut'])) {
                        $maPN = (int) $row['MaPNOut'];
                    }
                } while ($stmt->nextRowset());

                if ($maPN === null || $maPN < 1) {
                    throw new RuntimeException('Stored procedure không trả về mã phiếu nhập.');
                }

                $message = "Nhập kho thành công. Mã phiếu nhập: #{$maPN}. Biến động tồn kho và giá sản phẩm (nếu có) được ghi vào AuditLog.";
                $messageType = 'success';
                $form['NhaCungCap'] = '';
                $form['SoLuong'] = '1';
                $form['DonGiaNhap'] = '';
            } catch (Throwable $e) {
                $message = 'Không thể hoàn tất phiếu nhập; giao dịch đã bị hủy nếu phát sinh lỗi. Chi tiết: ' . $e->getMessage();
                $messageType = 'danger';
            }
        }
    }
}

if ($pdo instanceof PDO) {
    try {
        $variants = $pdo->query(
            'SELECT bt.MaBienThe, bt.SKU_BienThe, sp.TenSP, bt.Size, bt.MauSac, bt.SoLuongTon
             FROM dbo.BienTheSanPham AS bt
             INNER JOIN dbo.SanPham AS sp ON sp.MaSP = bt.MaSP
             WHERE bt.TrangThai = 1 AND sp.TrangThai = 1
             ORDER BY sp.TenSP, bt.Size, bt.MauSac'
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        if ($message === '') {
            $message = 'Không thể tải danh sách biến thể: ' . $e->getMessage();
            $messageType = 'danger';
        }
    }
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nhập kho - SportStock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 text-primary mb-0">SportStock - Nhập kho theo biến thể</h1>
        <span class="badge bg-secondary">Vai trò: <?= h($role) ?></span>
    </div>

    <?php if ($message !== ''): ?>
        <div class="alert alert-<?= h($messageType) ?>" role="alert"><?= h($message) ?></div>
    <?php endif; ?>

    <section class="card shadow-sm">
        <div class="card-header bg-primary text-white fw-bold">
            Lập phiếu nhập (gọi sp_NhapKho_BienThe)
        </div>
        <div class="card-body">
            <form method="post" class="row g-3">
                <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                <div class="col-md-6">
                    <label for="NhaCungCap" class="form-label">Nhà cung cấp</label>
                    <input id="NhaCungCap" name="NhaCungCap" class="form-control" maxlength="150"
                           value="<?= h($form['NhaCungCap']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label for="MaBienThe" class="form-label">Biến thể (sản phẩm / size / màu)</label>
                    <select id="MaBienThe" name="MaBienThe" class="form-select" required>
                        <option value="">-- Chọn biến thể --</option>
                        <?php foreach ($variants as $variant): ?>
                            <?php $variantId = (string) $variant['MaBienThe']; ?>
                            <option value="<?= h($variantId) ?>" <?= $form['MaBienThe'] === $variantId ? 'selected' : '' ?>>
                                <?= h((string) $variant['TenSP']) ?> |
                                SKU: <?= h((string) $variant['SKU_BienThe']) ?> |
                                Size: <?= h((string) $variant['Size']) ?> |
                                Màu: <?= h((string) $variant['MauSac']) ?> |
                                Tồn: <?= (int) $variant['SoLuongTon'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="SoLuong" class="form-label">Số lượng nhập</label>
                    <input id="SoLuong" name="SoLuong" type="number" class="form-control" min="1"
                           value="<?= h($form['SoLuong']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label for="DonGiaNhap" class="form-label">Đơn giá nhập (VNĐ)</label>
                    <input id="DonGiaNhap" name="DonGiaNhap" type="number" class="form-control"
                           min="0" step="0.01" value="<?= h($form['DonGiaNhap']) ?>" required>
                </div>
                <div class="col-12">
                    <p class="form-text mb-0">
                        Thao tác nhập kho được thực hiện trong giao dịch SQL; trigger ghi nhận thay đổi tồn kho
                        và thay đổi giá vào AuditLog.
                    </p>
                </div>
                <div class="col-12 text-end">
                    <button type="submit" class="btn btn-primary px-4" <?= $pdo instanceof PDO ? '' : 'disabled' ?>>
                        Tạo phiếu nhập
                    </button>
                </div>
            </form>
        </div>
    </section>
</main>
</body>
</html>