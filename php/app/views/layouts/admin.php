<?php

require_once __DIR__ . '/../../libs/Session.php';

$layoutUser = Session::getUser();
$layoutRole = Session::getRole();

// Kiểm tra quyền truy cập khu vực quản lý.
// Controller vẫn phải kiểm tra quyền trước khi xử lý nghiệp vụ.
if ($layoutUser === null ||
    !Session::hasRole('ADMIN', 'SALES', 'WAREHOUSE')) {

    $statusCode = 403;
    require __DIR__ . '/../errors/error.php';
    return;
}

// Tên hiển thị của các vai trò nội bộ.
$layoutRoleNames = [
    'ADMIN' => 'Quản trị viên',
    'SALES' => 'Nhân viên bán hàng',
    'WAREHOUSE' => 'Nhân viên kho'
];

?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars(
            $title ?? 'Quản lý | SportShop Online',
            ENT_QUOTES,
            'UTF-8'
        ) ?>
    </title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- CSS dùng chung -->
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="d-flex flex-column min-vh-100">

    <!-- ==================== HEADER ==================== -->

    <nav class="navbar navbar-dark bg-dark py-3">
        <div class="container-fluid px-3 px-md-4 gap-3">

            <!-- Tên hệ thống -->
            <a class="navbar-brand"
               href="index.php?controller=home&amp;action=index">
                SPORTSHOP ONLINE
            </a>

            <!-- Thông tin người dùng -->
            <div class="d-flex align-items-center flex-wrap gap-3">

                <div class="text-white">

                    <span class="fw-semibold">
                        <?= htmlspecialchars(
                            $layoutUser['username'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </span>

                    <span class="badge text-bg-light ms-1">
                        <?= htmlspecialchars(
                            $layoutRoleNames[$layoutRole],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </span>

                </div>

                <!-- Đăng xuất -->
                <form method="POST"
                      action="index.php?controller=auth&amp;action=logout"
                      data-confirm="Bạn có muốn đăng xuất không?"
                      class="m-0">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= htmlspecialchars(
                               Session::csrfToken(),
                               ENT_QUOTES,
                               'UTF-8'
                           ) ?>">

                    <button type="submit"
                            class="btn btn-outline-light btn-sm">
                        Đăng xuất
                    </button>

                </form>

            </div>
        </div>
    </nav>

    <!-- ==================== KHU VỰC QUẢN LÝ ==================== -->

    <div class="container-fluid flex-grow-1">
        <div class="row h-100">

            <!-- ==================== SIDEBAR ==================== -->

            <aside class="col-12 col-md-4 col-lg-3 col-xl-2
                          bg-white border-end border-bottom p-3">

                <!-- Nút thu gọn menu trên điện thoại -->
                <button class="btn btn-outline-dark w-100 d-md-none mb-3"
                        type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#adminMenu"
                        aria-expanded="false"
                        aria-controls="adminMenu">
                    Menu quản lý
                </button>

                <nav class="collapse d-md-block" id="adminMenu">

                    <div class="list-group list-group-flush">

                        <!-- Menu chung -->
                        <a class="list-group-item list-group-item-action"
                           href="index.php?controller=home&amp;action=index">
                            Trang chủ
                        </a>

                        <a class="list-group-item list-group-item-action"
                           href="index.php?controller=catalog&amp;action=index">
                            Xem sản phẩm
                        </a>

                        <!-- Chức năng dành riêng cho ADMIN -->
                        <?php if ($layoutRole === 'ADMIN'): ?>

                            <p class="small text-secondary fw-semibold
                                      mt-4 mb-2 px-3">
                                GIÁM SÁT
                            </p>

                            <a class="list-group-item list-group-item-action"
                               href="index.php?controller=dashboard&amp;action=index">
                                Dashboard và báo cáo
                            </a>

                            <a class="list-group-item list-group-item-action"
                               href="index.php?controller=dashboard&amp;action=auditLog">
                                Nhật ký hệ thống
                            </a>

                            <p class="small text-secondary fw-semibold
                                      mt-4 mb-2 px-3">
                                QUẢN TRỊ
                            </p>

                            <a class="list-group-item list-group-item-action"
                               href="index.php?controller=admin&amp;action=employees">
                                Quản lý nhân viên
                            </a>

                            <a class="list-group-item list-group-item-action"
                               href="index.php?controller=admin&amp;action=customers">
                                Tra cứu khách hàng
                            </a>

                            <a class="list-group-item list-group-item-action"
                               href="index.php?controller=admin&amp;action=categories">
                                Quản lý danh mục
                            </a>

                            <a class="list-group-item list-group-item-action"
                               href="index.php?controller=admin&amp;action=products">
                                Quản lý sản phẩm
                            </a>

                            <a class="list-group-item list-group-item-action"
                               href="index.php?controller=admin&amp;action=variants">
                                Quản lý biến thể
                            </a>

                        <?php endif; ?>

                        <!-- Chức năng dành cho ADMIN và SALES -->
                        <?php if (Session::hasRole('ADMIN', 'SALES')): ?>

                            <p class="small text-secondary fw-semibold
                                      mt-4 mb-2 px-3">
                                BÁN HÀNG
                            </p>

                            <a class="list-group-item list-group-item-action"
                               href="index.php?controller=order&amp;action=manage">
                                Quản lý đơn hàng
                            </a>

                            <a class="list-group-item list-group-item-action"
                               href="index.php?controller=order&amp;action=pos">
                                Lập đơn bán hàng
                            </a>

                        <?php endif; ?>

                        <!-- Chức năng dành cho ADMIN và WAREHOUSE -->
                        <?php if (Session::hasRole('ADMIN', 'WAREHOUSE')): ?>

                            <p class="small text-secondary fw-semibold
                                      mt-4 mb-2 px-3">
                                KHO HÀNG
                            </p>

                            <a class="list-group-item list-group-item-action"
                               href="index.php?controller=warehouse&amp;action=inventory">
                                Quản lý tồn kho
                            </a>

                            <a class="list-group-item list-group-item-action"
                               href="index.php?controller=warehouse&amp;action=import">
                                Nhập kho
                            </a>

                            <a class="list-group-item list-group-item-action"
                               href="index.php?controller=warehouse&amp;action=history">
                                Lịch sử nhập kho
                            </a>

                        <?php endif; ?>

                    </div>

                </nav>
            </aside>

            <!-- ==================== NỘI DUNG ==================== -->

            <main class="col-12 col-md-8 col-lg-9 col-xl-10 p-3 p-md-4">

                <!-- Nội dung View được Controller truyền vào -->
                <?= $content ?>

            </main>

        </div>
    </div>

    <!-- ==================== FOOTER ==================== -->

    <footer class="bg-white text-center py-3 mt-auto">

        <span class="text-muted small">
            &copy; <?= date('Y') ?> SportShop Online |
            Hệ thống quản lý cửa hàng thể thao
        </span>

    </footer>

    <!-- Bootstrap JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- JavaScript dùng chung -->
    <script src="js/main.js"></script>

</body>
</html>
