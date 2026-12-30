<?php
// Một View dùng chung cho ba mã lỗi, nhận mã từ Router hoặc layout.
$errors = [
    403 => [
        'heading' => 'Không có quyền truy cập',
        'description' => 'Bạn không có quyền truy cập trang này hoặc thực hiện chức năng được yêu cầu.',
        'color' => 'danger'
    ],
    404 => [
        'heading' => 'Không tìm thấy trang',
        'description' => 'Trang bạn yêu cầu không tồn tại, đã bị di chuyển hoặc đường dẫn không chính xác.',
        'color' => 'primary'
    ],
    500 => [
        'heading' => 'Lỗi hệ thống',
        'description' => 'Hệ thống gặp sự cố trong quá trình xử lý yêu cầu. Vui lòng quay lại trang chủ hoặc thử lại sau.',
        'color' => 'danger'
    ]
];

$statusCode = $statusCode ?? 500;
if (!is_int($statusCode) || !isset($errors[$statusCode])) {
    $statusCode = 500;
}

$errorInfo = $errors[$statusCode];
http_response_code($statusCode);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= $statusCode ?> - <?= htmlspecialchars($errorInfo['heading'], ENT_QUOTES, 'UTF-8') ?> | SportShop Online</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

    <main class="container min-vh-100 d-flex align-items-center justify-content-center">

        <div class="col-md-8 col-lg-6">

            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body text-center p-4 p-md-5">

                    <div class="fw-bold text-dark mb-4">
                        SPORTSHOP ONLINE
                    </div>

                    <h1 class="display-1 fw-bold text-<?= $errorInfo['color'] ?> mb-3">
                        <?= $statusCode ?>
                    </h1>

                    <h2 class="h3 fw-bold mb-3">
                        <?= htmlspecialchars($errorInfo['heading'], ENT_QUOTES, 'UTF-8') ?>
                    </h2>

                    <p class="text-muted mb-4">
                        <?= htmlspecialchars($errorInfo['description'], ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <div class="d-flex justify-content-center flex-wrap gap-2">

                        <a href="index.php?controller=home&amp;action=index"
                           class="btn btn-primary px-4">
                            Về trang chủ
                        </a>

                        <?php if ($statusCode === 404): ?>
                        <a href="index.php?controller=catalog&amp;action=index"
                           class="btn btn-outline-secondary px-4">
                            Xem sản phẩm
                        </a>
                        <?php endif; ?>

                    </div>

                </div>
            </div>

        </div>

    </main>

</body>
</html>
