<?php

// Lớp Controller cơ sở của dự án SportShop Online.
abstract class Controller
{
    // 1. Nạp Service và truyền vai trò kết nối.
    protected function service(
        string $name,
        string $role = 'GUEST'
    ): object {
        // Chỉ chấp nhận tên Service hợp lệ.
        if (!preg_match('/^[A-Za-z][A-Za-z0-9_]*Service$/D', $name)) {
            throw new InvalidArgumentException('Tên Service không hợp lệ.');
        }

        $serviceFile = __DIR__ . '/../services/' . $name . '.php';

        // Kiểm tra file Service có tồn tại không.
        if (!is_file($serviceFile)) {
            throw new RuntimeException('Không tìm thấy Service: ' . $name);
        }

        require_once $serviceFile;

        if (!class_exists($name, false)) {
            throw new RuntimeException('Không tìm thấy lớp: ' . $name);
        }

        // Vai trò phải do Controller xác định, không lấy từ URL/form.
        return new $name($role);
    }

    // 2. Nạp View và truyền dữ liệu.
    protected function view(
        string $name,
        array $data = [],
        ?string $layout = null
    ): void {
        // Kiểm tra tên View để tránh truy cập sai đường dẫn.
        if (!preg_match('/^[A-Za-z0-9_-]+(?:\/[A-Za-z0-9_-]+)*$/D', $name)) {
            throw new InvalidArgumentException('Tên View không hợp lệ.');
        }

        $viewFile = __DIR__ . '/../views/' . $name . '.php';

        if (!is_file($viewFile)) {
            throw new RuntimeException('Không tìm thấy View: ' . $name);
        }

        // Kiểm tra layout nếu được sử dụng.
        $layoutFile = null;

        if ($layout !== null) {
            if (!preg_match('/^[A-Za-z0-9_-]+$/D', $layout)) {
                throw new InvalidArgumentException('Tên layout không hợp lệ.');
            }

            $layoutFile = __DIR__ . '/../views/layouts/' . $layout . '.php';

            if (!is_file($layoutFile)) {
                throw new RuntimeException('Không tìm thấy layout: ' . $layout);
            }
        }

        // Chuyển các phần tử trong mảng data thành biến của View.
        extract($data, EXTR_SKIP);

        // Nếu không sử dụng layout thì hiển thị View trực tiếp.
        if ($layoutFile === null) {
            require $viewFile;
            return;
        }

        // Thu nội dung View vào biến $content.
        ob_start();

        try {
            require $viewFile;
            $content = ob_get_clean();
        } catch (Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        // Hiển thị layout chứa nội dung View.
        require $layoutFile;
    }
}