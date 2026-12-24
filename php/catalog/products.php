<?php
declare(strict_types=1);

session_start();

// =============================================
// 1. KIỂM TRA ĐĂNG NHẬP VÀ PHÂN QUYỀN
// =============================================

if (empty($_SESSION['role'])) {
    header('Location: ../auth/login.php');
    exit;
}

$role = strtolower((string) $_SESSION['role']);

// Cho phép cả 3 role truy cập danh mục sản phẩm
if (!in_array($role, ['admin', 'sales', 'warehouse'], true)) {
    http_response_code(403);
    exit('403 Forbidden - Ban khong co quyen truy cap.');
}

// Hàm xử lý dữ liệu hiển thị an toàn
$escape = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};

// =============================================
// 2. KHỞI TẠO BIẾN
// =============================================

$keyword = trim((string) ($_GET['keyword'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));
$size = trim((string) ($_GET['size'] ?? ''));
$color = trim((string) ($_GET['color'] ?? ''));

$products = [];
$categories = [];
$sizes = [];
$colors = [];

$error = '';
$stockMessage = '';

$pdo = null;

// =============================================
// 3. KẾT NỐI DATABASE VÀ LẤY DỮ LIỆU
// =============================================

try {
    require_once __DIR__ . '/../config/db.example.php';

    $pdo = get_db_connection($role);

    // Lấy danh sách danh mục
    $stmt = $pdo->query("
        SELECT DISTINCT MaDM, TenDM
        FROM dbo.vw_SanPham_CongKhai
        ORDER BY TenDM
    ");

    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Lấy danh sách size
    $stmt = $pdo->query("
        SELECT DISTINCT Size
        FROM dbo.vw_SanPham_CongKhai
        WHERE Size IS NOT NULL
        ORDER BY Size
    ");

    $sizes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Lấy danh sách màu sắc
    $stmt = $pdo->query("
        SELECT DISTINCT MauSac
        FROM dbo.vw_SanPham_CongKhai
        WHERE MauSac IS NOT NULL
        ORDER BY MauSac
    ");

    $colors = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Truy vấn danh sách sản phẩm
    $sql = "
        SELECT *
        FROM dbo.vw_SanPham_CongKhai
        WHERE 1 = 1
    ";

    $params = [];

    // Tìm kiếm theo tên sản phẩm hoặc thương hiệu
    if ($keyword !== '') {
        $sql .= "
            AND (
                TenSP LIKE :keyword1
                OR ThuongHieu LIKE :keyword2
            )
        ";

        $params[':keyword1'] = '%' . $keyword . '%';
        $params[':keyword2'] = '%' . $keyword . '%';
    }

    // Lọc theo danh mục
    if ($category !== '') {
        $sql .= " AND MaDM = :category";
        $params[':category'] = $category;
    }

    // Lọc theo size
    if ($size !== '') {
        $sql .= " AND Size = :size";
        $params[':size'] = $size;
    }

    // Lọc theo màu sắc
    if ($color !== '') {
        $sql .= " AND MauSac = :color";
        $params[':color'] = $color;
    }

    $sql .= " ORDER BY TenSP, Size, MauSac";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {
    // Không hiển thị thông tin kết nối hoặc mật khẩu ra giao diện
    $error = 'Không thể tải dữ liệu sản phẩm. Vui lòng kiểm tra kết nối database và quyền truy cập.';
}

// =============================================
// 4. KIỂM TRA TỒN KHO BẰNG FUNCTION
// =============================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_stock'])) {

    $maBienThe = (int) ($_POST['ma_bien_the'] ?? 0);
    $quantity = (int) ($_POST['quantity'] ?? 0);

    if ($maBienThe <= 0 || $quantity <= 0) {

        $stockMessage = 'Vui lòng nhập số lượng hợp lệ.';

    } elseif ($pdo === null) {

        $stockMessage = 'Không thể kiểm tra vì chưa kết nối được database.';

    } else {

        try {
            $stmt = $pdo->prepare("
                SELECT dbo.fn_KiemTraTonBienThe(
                    :maBienThe,
                    :quantity
                ) AS KetQua
            ");

            $stmt->execute([
                ':maBienThe' => $maBienThe,
                ':quantity' => $quantity
            ]);

            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            if ((int) ($result['KetQua'] ?? 0) === 1) {
                $stockMessage = 'Sản phẩm đủ số lượng trong kho.';
            } else {
                $stockMessage = 'Sản phẩm không đủ số lượng hoặc không còn kinh doanh.';
            }

        } catch (Throwable $e) {
            $stockMessage = 'Không thể kiểm tra tồn kho. Vui lòng thử lại.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Danh mục sản phẩm - SportStock</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet"
    >
</head>

<body class="bg-light">

<!-- =============================================
     5. THANH ĐIỀU HƯỚNG
============================================== -->

<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">

    <div class="container-fluid px-4">

        <a class="navbar-brand fw-bold" href="#">
            SportStock Online
        </a>

        <div class="ms-auto text-white">

            Xin chào,
            <?= $escape($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Người dùng') ?>

            |

            <a
                href="../auth/login.php?logout=1"
                class="btn btn-outline-light btn-sm ms-2"
            >
                Đăng xuất
            </a>

        </div>

    </div>

</nav>

<div class="container-fluid px-4 py-4">

    <!-- Tiêu đề -->

    <div class="mb-4">

        <h3 class="fw-bold">
            Danh mục sản phẩm
        </h3>

        <p class="text-muted">
            Tra cứu sản phẩm và kiểm tra tình trạng hàng hóa trong kho.
        </p>

    </div>

    <!-- =============================================
         6. THÔNG BÁO
    ============================================== -->

    <?php if ($error !== ''): ?>

        <div class="alert alert-danger">
            <?= $escape($error) ?>
        </div>

    <?php endif; ?>

    <?php if ($stockMessage !== ''): ?>

        <div class="alert alert-info">
            <?= $escape($stockMessage) ?>
        </div>

    <?php endif; ?>

    <!-- =============================================
         7. BỘ LỌC SẢN PHẨM
    ============================================== -->

    <div class="card border-0 shadow-sm mb-4">

        <div class="card-body">

            <form method="GET" class="row g-3">

                <!-- Tìm kiếm -->

                <div class="col-md-3">

                    <label class="form-label">
                        Tìm kiếm
                    </label>

                    <input
                        type="text"
                        name="keyword"
                        class="form-control"
                        placeholder="Tên sản phẩm hoặc thương hiệu"
                        value="<?= $escape($keyword) ?>"
                    >

                </div>

                <!-- Danh mục -->

                <div class="col-md-3">

                    <label class="form-label">
                        Danh mục
                    </label>

                    <select name="category" class="form-select">

                        <option value="">
                            Tất cả danh mục
                        </option>

                        <?php foreach ($categories as $item): ?>

                            <option
                                value="<?= $escape($item['MaDM']) ?>"
                                <?= $category === (string) $item['MaDM'] ? 'selected' : '' ?>
                            >
                                <?= $escape($item['TenDM']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Size -->

                <div class="col-md-2">

                    <label class="form-label">
                        Size
                    </label>

                    <select name="size" class="form-select">

                        <option value="">
                            Tất cả size
                        </option>

                        <?php foreach ($sizes as $item): ?>

                            <option
                                value="<?= $escape($item['Size']) ?>"
                                <?= $size === (string) $item['Size'] ? 'selected' : '' ?>
                            >
                                <?= $escape($item['Size']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Màu sắc -->

                <div class="col-md-2">

                    <label class="form-label">
                        Màu sắc
                    </label>

                    <select name="color" class="form-select">

                        <option value="">
                            Tất cả màu
                        </option>

                        <?php foreach ($colors as $item): ?>

                            <option
                                value="<?= $escape($item['MauSac']) ?>"
                                <?= $color === (string) $item['MauSac'] ? 'selected' : '' ?>
                            >
                                <?= $escape($item['MauSac']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Nút tìm kiếm -->

                <div class="col-md-2 d-flex align-items-end">

                    <button
                        type="submit"
                        class="btn btn-primary w-100"
                    >
                        <i class="bi bi-search"></i>
                        Tìm kiếm
                    </button>

                </div>

            </form>

        </div>

    </div>

    <!-- =============================================
         8. DANH SÁCH SẢN PHẨM
    ============================================== -->

    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white py-3">

            <h5 class="mb-0 fw-bold">

                <i class="bi bi-box-seam"></i>

                Danh sách sản phẩm

            </h5>

        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">

                        <tr>

                            <th>Mã SKU</th>
                            <th>Tên sản phẩm</th>
                            <th>Thương hiệu</th>
                            <th>Danh mục</th>
                            <th>Size</th>
                            <th>Màu sắc</th>
                            <th>Giá bán</th>
                            <th>Tồn kho</th>
                            <th>Kiểm tra</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php if ($error !== ''): ?>

                        <tr>

                            <td colspan="9" class="text-center text-danger py-4">

                                Không thể tải danh sách sản phẩm.

                            </td>

                        </tr>

                    <?php elseif (count($products) > 0): ?>

                        <?php foreach ($products as $product): ?>

                            <tr>

                                <!-- SKU -->

                                <td>
                                    <?= $escape($product['SKU_BienThe']) ?>
                                </td>

                                <!-- Tên sản phẩm -->

                                <td class="fw-semibold">
                                    <?= $escape($product['TenSP']) ?>
                                </td>

                                <!-- Thương hiệu -->

                                <td>
                                    <?= $escape($product['ThuongHieu']) ?>
                                </td>

                                <!-- Danh mục -->

                                <td>
                                    <?= $escape($product['TenDM']) ?>
                                </td>

                                <!-- Size -->

                                <td>
                                    <?= $escape($product['Size']) ?>
                                </td>

                                <!-- Màu sắc -->

                                <td>
                                    <?= $escape($product['MauSac']) ?>
                                </td>

                                <!-- Giá bán -->

                                <td class="text-primary fw-bold">

                                    <?= number_format(
                                        (float) $product['GiaBanHienThi'],
                                        0,
                                        ',',
                                        '.'
                                    ) ?> đ

                                </td>

                                <!-- Số lượng tồn -->

                                <td>

                                    <?php if ((int) $product['SoLuongTon'] > 0): ?>

                                        <span class="badge bg-success">

                                            <?= (int) $product['SoLuongTon'] ?>

                                        </span>

                                    <?php else: ?>

                                        <span class="badge bg-danger">
                                            Hết hàng
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <!-- Kiểm tra tồn kho -->

                                <td>

                                    <form method="POST" class="d-flex gap-1">

                                        <input
                                            type="hidden"
                                            name="ma_bien_the"
                                            value="<?= (int) $product['MaBienThe'] ?>"
                                        >

                                        <input
                                            type="number"
                                            name="quantity"
                                            class="form-control form-control-sm"
                                            min="1"
                                            value="1"
                                            style="width: 65px;"
                                            required
                                        >

                                        <button
                                            type="submit"
                                            name="check_stock"
                                            value="1"
                                            class="btn btn-sm btn-outline-primary"
                                        >
                                            Kiểm tra
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="9" class="text-center text-muted py-4">

                                Không tìm thấy sản phẩm phù hợp.

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <!-- Tổng số sản phẩm -->

            <div class="text-muted small">

                Tổng số biến thể sản phẩm:
                <strong><?= count($products) ?></strong>

            </div>

        </div>

    </div>

</div>

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>

</body>
</html>