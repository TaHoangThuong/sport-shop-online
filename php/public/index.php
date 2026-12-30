<?php

// Điểm tiếp nhận tất cả yêu cầu của website SportShop Online.
header('Content-Type: text/html; charset=UTF-8');

try {
    // 1. Nạp các thành phần cần thiết.
    require_once __DIR__ . '/../app/libs/Session.php';
    require_once __DIR__ . '/../app/libs/Router.php';

    // 2. Khởi tạo Session trước khi hiển thị giao diện.
    Session::start();

    // 3. Khởi tạo Router.
    $router = new Router();

    // 4. Điều hướng yêu cầu đến Controller tương ứng.
    // Mặc định gọi CatalogController::home().
    $router->dispatch();

} catch (Throwable $e) {
    // 5. Ghi lỗi phía máy chủ để phục vụ kiểm tra.
    error_log($e->getMessage());

    // Trả về mã lỗi HTTP 500.
    if (!headers_sent()) {
        http_response_code(500);
    }

    // Hiển thị trang lỗi nếu đã được xây dựng.
    $title = 'Lỗi 500';
    $message = 'Hệ thống gặp lỗi. Vui lòng thử lại sau.';

    $statusCode = 500;
    $errorFile = __DIR__ . '/../app/views/errors/error.php';

    if (is_file($errorFile) && filesize($errorFile) > 0) {
        require $errorFile;
    } else {
        echo htmlspecialchars(
            $message,
            ENT_QUOTES,
            'UTF-8'
        );
    }
}
