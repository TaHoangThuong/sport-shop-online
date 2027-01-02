<?php

require_once __DIR__ . '/../../libs/Session.php';

$layoutUser = Session::getUser();
$layoutRole = Session::getRole();

?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars(
            $title ?? 'SportShop Online',
            ENT_QUOTES,
            'UTF-8'
        ) ?>
    </title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- CSS dùng chung -->
    <?php
    $cssFile = __DIR__ . '/../../../public/css/style.css';

    if (is_readable($cssFile)) {
        $cssContent = file_get_contents($cssFile);

        if ($cssContent !== false) {
            $cssContent = str_replace(
                '../images/',
                'images/',
                $cssContent
            );

            echo '<style>';
            echo $cssContent;
            echo '</style>';
        }
    }
    ?>

</head>

<body class="d-flex flex-column min-vh-100">

    <!-- ==================== HEADER ==================== -->

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark py-3">
        <div class="container">

            <!-- Tên website -->
            <a class="navbar-brand"
               href="index.php?controller=home&amp;action=index">
                SPORTSHOP ONLINE
            </a>

            <!-- Nút mở menu trên điện thoại -->
            <button class="navbar-toggler"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#mainNavbar"
                    aria-controls="mainNavbar"
                    aria-expanded="false"
                    aria-label="Mở menu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNavbar">

                <!-- Menu điều hướng -->
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 gap-lg-1">

                    <li class="nav-item">
                        <a class="nav-link text-white"
                           href="index.php?controller=home&amp;action=index">
                            Trang chủ
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link text-white"
                           href="index.php?controller=catalog&amp;action=index">
                            Sản phẩm
                        </a>
                    </li>

                    <!-- Guest và Member -->
                    <?php if (Session::hasRole('GUEST', 'MEMBER')): ?>
                        <li class="nav-item">
                            <a class="nav-link text-white"
                               href="index.php?controller=cart&amp;action=index">
                                Giỏ hàng
                            </a>
                        </li>
                    <?php endif; ?>

                    <!-- Member -->
                    <?php if (Session::hasRole('MEMBER')): ?>
                        <li class="nav-item">
                            <a class="nav-link text-white"
                               href="index.php?controller=order&amp;action=myOrders">
                                Đơn hàng của tôi
                            </a>
                        </li>
                    <?php endif; ?>

                </ul>

                <!-- Khu vực tài khoản -->
                <div class="d-flex align-items-center flex-wrap gap-2">

                    <?php if ($layoutUser === null): ?>

                        <!-- Chưa đăng nhập -->
                        <a class="btn btn-outline-light btn-sm"
                           href="index.php?controller=auth&amp;action=login">
                            Đăng nhập
                        </a>

                        <a class="btn btn-primary btn-sm"
                           href="index.php?controller=auth&amp;action=register">
                            Đăng ký
                        </a>

                    <?php else: ?>

                        <!-- Tài khoản đã đăng nhập -->
                        <?php if ($layoutRole === 'MEMBER'): ?>

                            <a class="text-white text-decoration-none"
                               href="index.php?controller=auth&amp;action=profile">
                                Xin chào,
                                <?= htmlspecialchars(
                                    $layoutUser['username'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </a>

                            <a class="btn btn-outline-light btn-sm"
                               href="index.php?controller=auth&amp;action=profile">
                                Tài khoản
                            </a>

                        <?php else: ?>

                            <span class="text-white">
                                <?= htmlspecialchars(
                                    $layoutUser['username'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </span>

                        <?php endif; ?>

                        <!-- Điều hướng nhân viên theo vai trò -->
                        <?php if ($layoutRole === 'ADMIN'): ?>

                            <a class="btn btn-primary btn-sm"
                               href="index.php?controller=dashboard&amp;action=index">
                                Quản trị
                            </a>

                        <?php elseif ($layoutRole === 'SALES'): ?>

                            <a class="btn btn-primary btn-sm"
                               href="index.php?controller=order&amp;action=manage">
                                Quản lý bán hàng
                            </a>

                        <?php elseif ($layoutRole === 'WAREHOUSE'): ?>

                            <a class="btn btn-primary btn-sm"
                               href="index.php?controller=warehouse&amp;action=inventory">
                                Quản lý kho
                            </a>

                        <?php endif; ?>

                        <!-- Đăng xuất bằng POST -->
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

                    <?php endif; ?>

                </div>

            </div>
        </div>
    </nav>

    <!-- ==================== NỘI DUNG ==================== -->

    <main class="container py-4 flex-grow-1">
        <!-- Nội dung View được Controller truyền vào -->
        <!-- Thông báo giỏ hàng khi dùng POST thông thường (không AJAX). -->
        <?php foreach (['cart_success' => 'success', 'cart_error' => 'danger'] as $key => $type): ?>
            <?php if (!empty($_SESSION[$key])): ?>
                <div class="alert alert-<?= $type ?>">
                    <?= htmlspecialchars((string)$_SESSION[$key], ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php unset($_SESSION[$key]); ?>
            <?php endif; ?>
        <?php endforeach; ?>
        <?= $content ?>
    </main>

    <!-- ==================== FOOTER ==================== -->

    <footer class="bg-white py-4 mt-auto">
        <div class="container text-center">

            <div class="fw-bold mb-1">SPORTSHOP ONLINE</div>

            <div class="text-muted small">
                &copy; <?= date('Y') ?> SportShop Online.
            </div>

        </div>
    </footer>

    <!-- Bootstrap JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- JavaScript dùng chung -->
    <script src="js/main.js"></script>

</body>
</html>