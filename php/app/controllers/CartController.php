<?php

require_once __DIR__ . '/../libs/Controller.php';
require_once __DIR__ . '/../libs/Session.php';

// Controller xử lý các chức năng của giỏ hàng.
class CartController extends Controller
{
    // ==================================================
    // 1. HIỂN THỊ GIỎ HÀNG
    // ==================================================

    public function index(): void
    {
        if (!$this->checkRole()) {
            return;
        }

        // Gọi CartService theo vai trò hiện tại.
        $cartService = $this->service(
            'CartService',
            Session::getRole()
        );

        // Lấy danh sách sản phẩm và thông tin tổng hợp.
        $summary = $cartService->getSummary();

        // Lấy thông báo từ Session.
        $success = $_SESSION['cart_success'] ?? '';
        $error = $_SESSION['cart_error'] ?? '';

        // Xóa thông báo sau khi lấy để chỉ hiển thị một lần.
        unset($_SESSION['cart_success'], $_SESSION['cart_error']);

        // Truyền dữ liệu sang View.
        $this->view('cart/index', [
            'title'           => 'Giỏ hàng - SportShop Online',
            'items'           => $summary['items'],
            'totalQuantity'   => $summary['totalQuantity'],
            'subtotal'        => $summary['subtotal'],
            'hasInvalidItems' => $summary['hasInvalidItems'],
            'isMember'        => Session::hasRole('MEMBER'),
            'success'         => $success,
            'error'           => $error,
            'csrfToken'       => Session::csrfToken()
        ], 'main');
    }

    // ==================================================
    // 2. THÊM SẢN PHẨM VÀO GIỎ HÀNG
    // ==================================================

    public function add(): void
    {
        $this->changeCart('add');
    }

    // ==================================================
    // 3. CẬP NHẬT SỐ LƯỢNG SẢN PHẨM
    // ==================================================

    public function update(): void
    {
        $this->changeCart('update');
    }

    // ==================================================
    // 4. XÓA SẢN PHẨM KHỎI GIỎ HÀNG
    // ==================================================

    public function remove(): void
    {
        $this->changeCart('remove');
    }

    // ==================================================
    // 5. XỬ LÝ CHUNG CHO THÊM, CẬP NHẬT VÀ XÓA
    // ==================================================

    private function changeCart(string $action): void
    {
        // Kiểm tra quyền, phương thức POST và CSRF Token.
        if (!$this->checkPost()) {
            return;
        }

        // Xóa thông báo cũ.
        unset($_SESSION['cart_success'], $_SESSION['cart_error']);

        try {
            // Lấy mã biến thể từ biểu mẫu.
            $variantId = $this->getPositiveInt(
                'variant_id',
                'Mã biến thể không hợp lệ.'
            );

            // Gọi CartService.
            $cartService = $this->service(
                'CartService',
                Session::getRole()
            );

            // Thêm sản phẩm.
            if ($action === 'add') {

                $quantity = $this->getPositiveInt(
                    'quantity',
                    'Số lượng không hợp lệ.'
                );

                $cartService->add($variantId, $quantity);

                $_SESSION['cart_success'] =
                    'Đã thêm sản phẩm vào giỏ hàng.';

            // Cập nhật số lượng.
            } elseif ($action === 'update') {

                $quantity = $this->getPositiveInt(
                    'quantity',
                    'Số lượng không hợp lệ.'
                );

                $cartService->update($variantId, $quantity);

                $_SESSION['cart_success'] =
                    'Đã cập nhật số lượng sản phẩm.';

            // Xóa sản phẩm.
            } elseif ($action === 'remove') {

                $cartService->remove($variantId);

                $_SESSION['cart_success'] =
                    'Đã xóa sản phẩm khỏi giỏ hàng.';
            }

        } catch (InvalidArgumentException $e) {

            // Thông báo lỗi nghiệp vụ từ CartService.
            $_SESSION['cart_error'] = $e->getMessage();

        } catch (PDOException $e) {

            // Ghi lỗi CSDL vào log, không hiển thị chi tiết cho người dùng.
            error_log($e->getMessage());

            $_SESSION['cart_error'] =
                'Không thể cập nhật giỏ hàng. Vui lòng thử lại.';
        }

        // Nếu JavaScript gọi AJAX, trả thông báo JSON và không điều hướng.
        if ($action === 'add'
            && str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            $error = $_SESSION['cart_error'] ?? '';
            $success = $_SESSION['cart_success'] ?? '';
            unset($_SESSION['cart_success'], $_SESSION['cart_error']);

            http_response_code($error === '' ? 200 : 400);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => $error === '',
                'message' => $error !== '' ? $error : $success
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        // Dự phòng khi JavaScript bị tắt: quay lại đúng trang đã thêm.
        // Chỉ chấp nhận các route cố định, không nhận URL chuyển hướng tùy ý.
        $page = $_POST['return_page'] ?? '';
        $location = 'index.php?controller=cart&action=index';
        if ($action === 'add' && $page === 'detail') {
            $productId = filter_var($_POST['product_id'] ?? '', FILTER_VALIDATE_INT);
            if ($productId && $productId > 0) {
                $location = 'index.php?controller=catalog&action=detail&id=' . $productId;
            }
        } elseif ($action === 'add' && $page === 'home') {
            $location = 'index.php?controller=home&action=index';
        } elseif ($action === 'add' && $page === 'catalog') {
            $location = 'index.php?controller=catalog&action=index';
        }

        header('Location: ' . $location, true, 303);
        exit;
    }

    // ==================================================
    // 6. KIỂM TRA QUYỀN SỬ DỤNG GIỎ HÀNG
    // ==================================================

    private function checkRole(): bool
    {
        // Chỉ Guest và Member được sử dụng giỏ hàng.
        if (!Session::hasRole('GUEST', 'MEMBER')) {

            http_response_code(403);
            echo 'Bạn không có quyền sử dụng giỏ hàng.';

            return false;
        }

        return true;
    }

    // ==================================================
    // 7. KIỂM TRA YÊU CẦU POST VÀ CSRF TOKEN
    // ==================================================

    private function checkPost(): bool
    {
        if (!$this->checkRole()) {
            return false;
        }

        // Chỉ chấp nhận POST khi thay đổi giỏ hàng.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {

            http_response_code(405);
            header('Allow: POST');

            echo 'Phương thức truy cập không hợp lệ.';

            return false;
        }

        // Kiểm tra CSRF Token gửi từ biểu mẫu.
        $token = $_POST['csrf_token'] ?? '';

        if (!is_string($token) || !Session::checkCsrf($token)) {

            http_response_code(403);
            echo 'Yêu cầu không hợp lệ. Vui lòng tải lại trang.';

            return false;
        }

        return true;
    }

    // ==================================================
    // 8. KIỂM TRA DỮ LIỆU SỐ NGUYÊN DƯƠNG
    // ==================================================

    private function getPositiveInt(
        string $field,
        string $message
    ): int {
        // Dữ liệu phải là số nguyên dương trong giới hạn INT của SQL Server.
        $value = filter_var(
            $_POST[$field] ?? '',
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => 2147483647
                ]
            ]
        );

        if ($value === false) {
            throw new InvalidArgumentException($message);
        }

        return $value;
    }
}