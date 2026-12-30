<?php

require_once __DIR__ . '/Controller.php';

// Điều hướng các yêu cầu đến Controller và phương thức tương ứng.
class Router
{
    // Danh sách Controller, action và phương thức HTTP được phép.
    private const ROUTES = [
        'home' => [
            'index' => ['GET']
        ],

        'auth' => [
            'login' => ['GET', 'POST'],
            'register' => ['GET', 'POST'],
            'logout' => ['POST'],
            'profile' => ['GET'],
            'updateProfile' => ['POST']
        ],

        'catalog' => [
            'index' => ['GET'],
            'detail' => ['GET']
        ],

        'cart' => [
            'index' => ['GET'],
            'add' => ['POST'],
            'update' => ['POST'],
            'remove' => ['POST']
        ],

        'order' => [
            'checkout' => ['GET'],
            'buyNow' => ['POST'],
            'create' => ['POST'],
            'success' => ['GET'],
            'myOrders' => ['GET'],
            'detail' => ['GET'],
            'manage' => ['GET'],
            'pos' => ['GET'],
            'edit' => ['GET'],
            'update' => ['POST'],
            'cancel' => ['POST'],
            'updateStatus' => ['POST']
        ],

        'warehouse' => [
            'inventory' => ['GET'],
            'history' => ['GET'],
            'import' => ['GET', 'POST']
        ],

        'dashboard' => [
            'index' => ['GET'],
            'auditLog' => ['GET']
        ],

        'admin' => [
            'employees' => ['GET'],
            'createEmployee' => ['POST'],
            'updateEmployee' => ['POST'],

            'customers' => ['GET'],

            'categories' => ['GET'],
            'createCategory' => ['POST'],
            'updateCategory' => ['POST'],

            'products' => ['GET'],
            'createProduct' => ['POST'],
            'updateProduct' => ['POST'],

            'variants' => ['GET'],
            'createVariant' => ['POST'],
            'updateVariant' => ['POST']
        ]
    ];

    // Phương thức chính xử lý yêu cầu từ public/index.php.
    public function dispatch(): void
    {
        // 1. Lấy Controller và action từ URL.
        // Mặc định gọi CatalogController::home().
        $controllerName = $_GET['controller'] ?? 'home';
        $action = $_GET['action'] ?? 'index';
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        // 2. Kiểm tra Controller và action có được khai báo không.
        if (!is_string($controllerName)
            || !is_string($action)
            || !isset(self::ROUTES[$controllerName][$action])) {
            $this->showError(404);
            return;
        }

        // 3. Kiểm tra phương thức GET hoặc POST.
        $allowedMethods = self::ROUTES[$controllerName][$action];

        if (!in_array($method, $allowedMethods, true)) {
            header('Allow: ' . implode(', ', $allowedMethods));
            $this->showError(405);
            return;
        }

        // 4. Tạo tên lớp và đường dẫn đến Controller.
        // Ví dụ: catalog -> CatalogController.
        // Giữ nguyên URL controller=home&action=index sau khi gộp.
        $className = $controllerName === 'home'
            ? 'CatalogController'
            : ucfirst($controllerName) . 'Controller';

        $methodName = $controllerName === 'home' ? 'home' : $action;

        $controllerFile = __DIR__
            . '/../controllers/'
            . $className
            . '.php';

        // Kiểm tra file Controller có tồn tại không.
        if (!is_file($controllerFile)) {
            $this->showError(404);
            return;
        }

        try {
            // 5. Nạp file Controller.
            require_once $controllerFile;

            // Kiểm tra lớp có tồn tại và kế thừa Controller cơ sở.
            if (!class_exists($className, false)
                || !is_subclass_of($className, Controller::class)) {
                throw new RuntimeException(
                    'Controller không hợp lệ.'
                );
            }

            // 6. Khởi tạo đối tượng Controller.
            $controller = new $className();

            // Kiểm tra phương thức xử lý có tồn tại và được phép gọi.
            if (!method_exists($controller, $methodName)
                || !is_callable([$controller, $methodName])) {
                $this->showError(404);
                return;
            }

            // 7. Gọi phương thức xử lý yêu cầu.
            // Controller chịu trách nhiệm kiểm tra quyền và gọi Service.
            $controller->$methodName();

        } catch (Throwable $e) {
            // Ghi lỗi phía máy chủ, không hiển thị lỗi SQL chi tiết.
            error_log($e->getMessage());

            $this->showError(500);
        }
    }

    // Hiển thị thông báo hoặc trang lỗi tương ứng.
    private function showError(int $statusCode): void
    {
        http_response_code($statusCode);

        $messages = [
            403 => 'Bạn không có quyền truy cập.',
            404 => 'Không tìm thấy trang yêu cầu.',
            405 => 'Phương thức truy cập không được phép.',
            500 => 'Hệ thống gặp lỗi. Vui lòng thử lại sau.'
        ];

        $title = 'Lỗi ' . $statusCode;
        $message = $messages[$statusCode] ?? 'Đã xảy ra lỗi.';

        $errorFile = __DIR__ . '/../views/errors/error.php';

        // Sử dụng View lỗi nếu file đã được xây dựng.
        if (in_array($statusCode, [403, 404, 500], true)
            && is_file($errorFile) && filesize($errorFile) > 0) {
            require $errorFile;
        } else {
            // Hiển thị thông báo nếu View lỗi chưa được xây dựng.
            echo htmlspecialchars(
                $title . ': ' . $message,
                ENT_QUOTES,
                'UTF-8'
            );
        }
    }
}
