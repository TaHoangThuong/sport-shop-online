<?php
// Layout dùng chung cho trang đăng nhập và đăng ký.
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars(
            $title ?? 'Tài khoản | SportShop Online',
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
        <div class="container gap-2">

            <a class="navbar-brand"
               href="index.php?controller=home&amp;action=index">
                SPORTSHOP ONLINE
            </a>

            <a class="btn btn-outline-light btn-sm"
               href="index.php?controller=home&amp;action=index">
                Về trang chủ
            </a>

        </div>
    </nav>

    <!-- ==================== NỘI DUNG ==================== -->

    <main class="container py-5 flex-grow-1">

        <!-- Hiển thị View login.php hoặc register.php -->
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