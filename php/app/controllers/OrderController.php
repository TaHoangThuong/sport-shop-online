<?php

require_once __DIR__ . '/../libs/Controller.php';
require_once __DIR__ . '/../libs/Session.php';

// Controller xử lý đặt hàng và quản lý đơn hàng.
class OrderController extends Controller
{
    // Mã nhân viên phụ trách đơn hàng online.
    // Theo dữ liệu mẫu, tài khoản sales thường có MaND = 2.
    // Cần kiểm tra lại MaND thực tế trong bảng NguoiDung.
    private const MA_NV_ONLINE = 2;

    // Phí vận chuyển do backend xác định.
    // POS bán tại quầy không tính vận chuyển; đơn online dùng shippingFee().
    private const PHI_SHIP = '0.00';

    // 1. Mua ngay: chọn một biến thể, không thay đổi giỏ hàng.
    public function buyNow(): void
    {
        if (!Session::hasRole('GUEST', 'MEMBER')
            || !Session::checkCsrf($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            echo 'Yêu cầu không hợp lệ.';
            return;
        }

        try {
            $variantId = $this->positiveInt($_POST['variant_id'] ?? '', 'Chọn biến thể hợp lệ.');
            $quantity = $this->positiveInt($_POST['quantity'] ?? '', 'Số lượng không hợp lệ.');
            // Kiểm tra lại giá và tồn, kể cả khi biểu mẫu bị sửa.
            $this->directItem($variantId, $quantity, Session::getRole());
            $_SESSION['buy_now'] = ['variant_id' => $variantId, 'quantity' => $quantity];
            unset($_SESSION['return_to_cart'], $_SESSION['checkout_after_login']);

            if (Session::hasRole('GUEST')) {
                $_SESSION['flash_success'] = 'Đăng nhập để tiếp tục đặt hàng.';
                $this->redirect('auth', 'login');
            }
            $this->redirect('order', 'checkout', ['source' => 'direct']);

        } catch (InvalidArgumentException $e) {
            $_SESSION['cart_error'] = $e->getMessage();
            $this->redirect('catalog', 'index');
        }
    }

    // 2. Hiển thị trang xác nhận: đặt từ giỏ hoặc mua ngay.
    public function checkout(): void
    {
        if (Session::hasRole('GUEST')) {
            // Ghi nhớ chính các sản phẩm Guest đã tích trước khi đăng nhập.
            $raw = $_GET['variant_ids'] ?? [];
            if (!$raw && isset($_GET['variant_id'])) {
                $raw = [$_GET['variant_id']];
            }
            $selected = [];
            if (is_array($raw) && count($raw) <= 100) {
                foreach ($raw as $id) {
                    $id = filter_var($id, FILTER_VALIDATE_INT, [
                        'options' => ['min_range' => 1, 'max_range' => 2147483647]
                    ]);
                    if ($id !== false) {
                        $selected[] = $id;
                    }
                }
            }
            unset($_SESSION['buy_now']);
            $_SESSION['return_to_cart'] = true;
            $_SESSION['checkout_after_login'] = array_values(array_unique($selected));
            $this->redirect('auth', 'login');
        }
        if (!$this->checkRole('MEMBER')) {
            return;
        }

        try {
            $source = ($_GET['source'] ?? '') === 'direct' ? 'direct' : 'cart';
            $ids = $_GET['variant_ids'] ?? [];
            // Tương thích đường dẫn cũ chọn một biến thể.
            if (!$ids && isset($_GET['variant_id'])) {
                $ids = [$_GET['variant_id']];
            }
            if (!is_array($ids)) {
                throw new InvalidArgumentException('Danh sách sản phẩm không hợp lệ.');
            }

            $selection = $this->checkoutSelection($source, $ids);

            $customer = $this->service('CustomerService', 'MEMBER')->getProfile();
            if ($customer === null) {
                throw new InvalidArgumentException('Không tìm thấy hồ sơ khách hàng.');
            }

            // Lưu danh sách và số lượng đã xem; token chỉ dùng cho một lần xác nhận.
            $token = bin2hex(random_bytes(32));
            $_SESSION['checkout_draft'] = [
                'token' => $token,
                'source' => $source,
                'ids' => array_column($selection['items'], 'MaBienThe'),
                'quantities' => array_column($selection['items'], 'SoLuong', 'MaBienThe')
            ];

            $shippingFee = $this->shippingFee($selection['totalQuantity']);
            $this->renderOrderView('checkout', [
                'title' => 'Xác nhận đặt hàng | SportShop Online',
                'items' => $selection['items'],
                'totalQuantity' => $selection['totalQuantity'],
                'subtotal' => $selection['subtotal'],
                'shippingFee' => $shippingFee,
                'total' => $selection['subtotal'] + $shippingFee,
                'address' => $customer->DiaChiMacDinh ?? '',
                'checkoutToken' => $token,
                'source' => $source,
                'canCreateOrder' => self::MA_NV_ONLINE > 0
            ]);

        } catch (InvalidArgumentException $e) {
            $_SESSION['cart_error'] = $e->getMessage();
            unset($_SESSION['order_error']);
            $this->redirect('cart', 'index');
        }
    }

    // 3. Tạo đơn nhiều biến thể cho Member; giữ nguyên POS một biến thể.
    public function create(): void
    {
        if (!$this->checkPost('MEMBER', 'SALES', 'ADMIN')) {
            return;
        }

        $isMember = Session::hasRole('MEMBER');
        $draft = null;
        unset($_SESSION['order_success'], $_SESSION['order_error']);

        try {
            $address = $this->textInput('address');
            $paymentMethod = $this->textInput('payment_method');
            $orderService = $this->getOrderService();

            if ($isMember) {
                $draft = $_SESSION['checkout_draft'] ?? null;
                $token = $_POST['checkout_token'] ?? '';
                if (!is_array($draft) || !is_string($token)
                    || !hash_equals($draft['token'], $token)) {
                    $draft = null;
                    throw new InvalidArgumentException('Trang xác nhận đã hết hiệu lực. Vui lòng chọn lại sản phẩm.');
                }

                $selection = $this->checkoutSelection($draft['source'], $draft['ids']);
                $quantities = array_column($selection['items'], 'SoLuong', 'MaBienThe');
                if ($quantities !== $draft['quantities']) {
                    throw new InvalidArgumentException('Số lượng đã thay đổi. Vui lòng xác nhận lại đơn.');
                }

                // Giá và phí ship được SQL Server tính lại; không lấy tổng tiền từ trình duyệt.
                // Xóa token trước khi thực thi để hạn chế gửi trùng biểu mẫu.
                unset($_SESSION['checkout_draft']);
                $orderId = $orderService->createOnlineOrder(
                    Session::getCustomerId(), self::MA_NV_ONLINE,
                    $address, $paymentMethod, $quantities
                );

                // Chỉ xóa các dòng được chọn khi đơn đã tạo thành công.
                if ($draft['source'] === 'cart') {
                    $cartService = $this->service('CartService', 'MEMBER');
                    foreach ($draft['ids'] as $variantId) {
                        $cartService->remove($variantId);
                    }
                } else {
                    unset($_SESSION['buy_now']);
                }

            } else {
                // POS của nhân viên vẫn sử dụng thủ tục cũ.
                $orderId = $orderService->createOrder(
                    $this->positiveInt($_POST['customer_id'] ?? '', 'Mã khách hàng không hợp lệ.'),
                    Session::getEmployeeId(),
                    $address,
                    $paymentMethod,
                    self::PHI_SHIP,
                    $this->positiveInt($_POST['variant_id'] ?? '', 'Mã biến thể không hợp lệ.'),
                    $this->positiveInt($_POST['quantity'] ?? '', 'Số lượng không hợp lệ.')
                );
            }

            $_SESSION['last_created_order_id'] = $orderId;
            $_SESSION['order_success'] = 'Đặt hàng thành công.';
            $this->redirect('order', 'success', ['id' => $orderId]);

        } catch (InvalidArgumentException $e) {
            $this->createError($e->getMessage(), $isMember, $draft);
        } catch (PDOException $e) {
            $message = $this->procedureError($e);
            if ($message !== null) {
                $this->createError($message, $isMember, $draft);
            }
            $_SESSION['order_error'] = 'Không thể xác nhận kết quả tạo đơn. Hãy kiểm tra danh sách đơn trước khi đặt lại.';
            $this->redirectOrderList();
        } catch (RuntimeException $e) {
            error_log($e->getMessage());
            $_SESSION['order_error'] = 'Không thể xác nhận kết quả tạo đơn. Hãy kiểm tra danh sách đơn.';
            $this->redirectOrderList();
        }
    }

    // ==================================================
    // 3. HIỂN THỊ TRANG ĐẶT HÀNG THÀNH CÔNG
    // ==================================================

    public function success(): void
    {
        if (!$this->checkRole('MEMBER', 'SALES', 'ADMIN')) {
            return;
        }

        $orderService = $this->getOrderService();

        $order = $this->findOrder($orderService);

        if ($order === null) {
            return;
        }

        // Trang thành công chỉ dành cho đơn vừa được tạo.
        if (($_SESSION['last_created_order_id'] ?? null)
            !== $order->MaDH) {

            $this->redirect('order', 'detail', [
                'id' => $order->MaDH
            ]);

            return;
        }

        $items = $orderService->getOrderItems($order->MaDH);

        $this->renderOrderView('success', [
            'title' => 'Đặt hàng thành công - SportShop Online',
            'order' => $order,
            'items' => $items
        ]);
    }

    // ==================================================
    // 4. MEMBER XEM DANH SÁCH ĐƠN HÀNG CỦA MÌNH
    // ==================================================

    public function myOrders(): void
    {
        if (!$this->checkRole('MEMBER')) {
            return;
        }

        $this->orderList(
            'my_orders',
            'Đơn hàng của tôi - SportShop Online'
        );
    }

    // ==================================================
    // 5. XEM CHI TIẾT ĐƠN HÀNG
    // ==================================================

    public function detail(): void
    {
        if (!$this->checkRole('MEMBER', 'SALES', 'ADMIN')) {
            return;
        }

        $orderService = $this->getOrderService();

        $order = $this->findOrder($orderService);

        if ($order === null) {
            return;
        }

        $items = $orderService->getOrderItems($order->MaDH);

        // Chỉ đơn đang chờ xác nhận mới được sửa hoặc hủy.
        $canEdit = $order->isPending();
        $canCancel = $order->isPending();

        // Chỉ Admin/Sales được chuyển trạng thái giao hàng.
        $canUpdateStatus = Session::hasRole('ADMIN', 'SALES')
            && ($order->isPending() || $order->isShipping());

        $this->renderOrderView('detail', [
            'title' => 'Chi tiết đơn hàng - SportShop Online',
            'order' => $order,
            'items' => $items,
            'canEdit' => $canEdit,
            'canCancel' => $canCancel,
            'canUpdateStatus' => $canUpdateStatus
        ]);
    }

    // ==================================================
    // 6. ADMIN VÀ SALES QUẢN LÝ ĐƠN HÀNG
    // ==================================================

    public function manage(): void
    {
        if (!$this->checkRole('ADMIN', 'SALES')) {
            return;
        }

        $this->orderList(
            'manage',
            'Quản lý đơn hàng - SportShop Online'
        );
    }

    // ==================================================
    // 7. ADMIN VÀ SALES LẬP ĐƠN BÁN HÀNG
    // ==================================================

    public function pos(): void
    {
        if (!$this->checkRole('ADMIN', 'SALES')) {
            return;
        }

        $productService = $this->service(
            'ProductService',
            Session::getRole()
        );

        // Lấy danh sách sản phẩm đang mở bán.
        $products = $productService->getProducts();

        $variants = [];
        $selectedProductId = null;
        $error = '';

        // Chọn sản phẩm để hiển thị biến thể tương ứng.
        $rawProductId = $_GET['product_id'] ?? '';

        if ($rawProductId !== '') {

            try {
                $selectedProductId = $this->positiveInt(
                    $rawProductId,
                    'Mã sản phẩm không hợp lệ.'
                );

                $variants = $productService
                    ->getVariantsByProductId($selectedProductId);

            } catch (InvalidArgumentException $e) {

                $error = $e->getMessage();
            }
        }

        // Chỉ tải danh sách thành viên khi nhân viên đã chọn sản phẩm.
        // Stored Procedure vẫn kiểm tra lại khách hàng khi tạo đơn.
        $customers = $selectedProductId !== null
            ? $this->getOrderService()->getMemberCustomers()
            : [];

        $this->renderOrderView('pos', [
            'customers' => $customers,
            'title' => 'Lập đơn bán hàng - SportShop Online',
            'products' => $products,
            'variants' => $variants,
            'selectedProductId' => $selectedProductId,
            'shippingFee' => self::PHI_SHIP,
            'error' => $error
        ]);
    }

    // ==================================================
    // 8. HIỂN THỊ BIỂU MẪU SỬA ĐƠN HÀNG
    // ==================================================

    public function edit(): void
    {
        if (!$this->checkRole('MEMBER', 'SALES', 'ADMIN')) {
            return;
        }

        $orderService = $this->getOrderService();

        $order = $this->findOrder($orderService);

        if ($order === null) {
            return;
        }

        // Chỉ sửa được đơn đang chờ xác nhận.
        if (!$order->isPending()) {

            $_SESSION['order_error'] =
                'Chỉ được sửa đơn hàng đang chờ xác nhận.';

            $this->redirect('order', 'detail', [
                'id' => $order->MaDH
            ]);

            return;
        }

        $this->renderOrderView('edit', [
            'title' => 'Sửa đơn hàng - SportShop Online',
            'order' => $order
        ]);
    }

    // ==================================================
    // 9. CẬP NHẬT THÔNG TIN ĐƠN HÀNG
    // ==================================================

    public function update(): void
    {
        $this->changeOrder(
            'update',
            ['MEMBER', 'SALES', 'ADMIN']
        );
    }

    // ==================================================
    // 10. HỦY ĐƠN HÀNG
    // ==================================================

    public function cancel(): void
    {
        $this->changeOrder(
            'cancel',
            ['MEMBER', 'SALES', 'ADMIN']
        );
    }

    // ==================================================
    // 11. CẬP NHẬT TRẠNG THÁI ĐƠN HÀNG
    // ==================================================

    public function updateStatus(): void
    {
        $this->changeOrder(
            'updateStatus',
            ['SALES', 'ADMIN']
        );
    }

    // ==================================================
    // 12. XỬ LÝ CHUNG CHO SỬA, HỦY VÀ CHUYỂN TRẠNG THÁI
    // ==================================================

    private function changeOrder(
        string $action,
        array $roles
    ): void {

        if (!$this->checkPost(...$roles)) {
            return;
        }

        unset($_SESSION['order_success'], $_SESSION['order_error']);

        $orderId = null;
        $canViewOrder = false;

        try {
            $orderId = $this->positiveInt(
                $_POST['order_id'] ?? '',
                'Mã đơn hàng không hợp lệ.'
            );

            $orderService = $this->getOrderService();

            $order = $orderService->getOrderById($orderId);

            if ($order === null) {

                throw new InvalidArgumentException(
                    'Không tìm thấy đơn hàng hoặc không có quyền truy cập.'
                );
            }

            $canViewOrder = true;

            // Sửa thông tin đơn hàng.
            if ($action === 'update') {

                $orderService->updateOrder(
                    $orderId,
                    $this->textInput('address'),
                    $this->textInput('payment_method'),

                    // Giữ nguyên phí ship của đơn hàng.
                    $order->PhiShip
                );

                $_SESSION['order_success'] =
                    'Đã cập nhật đơn hàng thành công.';

            // Hủy đơn hàng và hoàn kho.
            } elseif ($action === 'cancel') {

                $orderService->cancelOrder($orderId);

                $_SESSION['order_success'] =
                    'Đã hủy đơn hàng và hoàn lại tồn kho.';

            // Cập nhật trạng thái giao hàng.
            } elseif ($action === 'updateStatus') {

                $orderService->updateStatus(
                    $orderId,
                    $this->textInput('new_status'),
                    $this->textInput('tracking_number')
                );

                $_SESSION['order_success'] =
                    'Đã cập nhật trạng thái đơn hàng.';
            }

        } catch (InvalidArgumentException $e) {

            $_SESSION['order_error'] = $e->getMessage();

        } catch (PDOException $e) {

            $_SESSION['order_error'] =
                $this->procedureError($e)
                ?? 'Không thể xác nhận kết quả thao tác. '
                . 'Vui lòng kiểm tra lại trạng thái đơn hàng.';
        }

        // Quay lại trang chi tiết nếu có quyền xem đơn hàng.
        if ($canViewOrder) {

            $this->redirect('order', 'detail', [
                'id' => $orderId
            ]);

        } else {
            $this->redirectOrderList();
        }
    }

    // Lấy các dòng đã chọn; giỏ hàng vẫn lưu mã biến thể và số lượng trong Session.
    private function checkoutSelection(string $source, array $ids): array
    {
        if ($source === 'direct') {
            $buy = $_SESSION['buy_now'] ?? null;
            if (!is_array($buy)) {
                throw new InvalidArgumentException('Vui lòng chọn lại sản phẩm muốn mua ngay.');
            }
            $items = [$this->directItem(
                $this->positiveInt($buy['variant_id'] ?? '', 'Mã biến thể không hợp lệ.'),
                $this->positiveInt($buy['quantity'] ?? '', 'Số lượng không hợp lệ.'),
                'MEMBER'
            )];
        } else {
            if (!$ids || count($ids) > 100) {
                throw new InvalidArgumentException('Chọn từ 1 đến 100 biến thể trong giỏ hàng.');
            }
            $cart = $this->service('CartService', 'MEMBER');
            $available = array_column($cart->getItems(), null, 'MaBienThe');
            $items = [];
            foreach ($ids as $id) {
                $id = $this->positiveInt($id, 'Mã biến thể không hợp lệ.');
                if (!isset($available[$id]) || !$available[$id]['HopLe']) {
                    throw new InvalidArgumentException('Có sản phẩm đã hết hàng hoặc không còn trong giỏ.');
                }
                $items[$id] = $available[$id]; // Không tính lặp biến thể.
            }
            $items = array_values($items);
        }

        return [
            'items' => $items,
            'totalQuantity' => array_sum(array_column($items, 'SoLuong')),
            'subtotal' => round(array_sum(array_column($items, 'ThanhTien')), 2)
        ];
    }

    // Dữ liệu mua ngay được lấy lại từ ProductService.
    private function directItem(int $variantId, int $quantity, string $role): array
    {
        $productService = $this->service('ProductService', $role);
        $variant = $productService->getVariantById($variantId);
        if ($variant === null || $variant->GiaBanHienThi === null
            || (float)$variant->GiaBanHienThi < 0 || !$variant->hasEnoughStock($quantity)) {
            throw new InvalidArgumentException('Biến thể không còn mở bán hoặc không đủ tồn kho.');
        }
        $item = get_object_vars($variant);
        $item['SoLuong'] = $quantity;
        $item['ThanhTien'] = round((float)$variant->GiaBanHienThi * $quantity, 2);
        return $item;
    }

    // Phí ship mô phỏng cho một đơn online (cùng quy tắc với SP mới).
    private function shippingFee(int $totalQuantity): int
    {
        return min(50000, 25000 + 5000 * max(0, $totalQuantity - 1));
    }

    // ==================================================
    // 14. HIỂN THỊ DANH SÁCH ĐƠN HÀNG
    // ==================================================

    private function orderList(
        string $view,
        string $title
    ): void {

        $status = $_GET['status'] ?? '';

        $orders = [];
        $error = '';

        $allowedStatuses = [
            '',
            'CHO_XAC_NHAN',
            'DANG_GIAO',
            'DA_GIAO',
            'DA_HUY'
        ];

        if (!is_string($status)
            || !in_array($status, $allowedStatuses, true)) {

            http_response_code(400);

            $status = '';
            $error = 'Trạng thái lọc không hợp lệ.';

        } else {

            $orderService = $this->getOrderService();

            $orders = $orderService->getOrders($status);
        }

        $this->renderOrderView($view, [
            'title' => $title,
            'orders' => $orders,
            'status' => $status,
            'error' => $error
        ]);
    }

    // ==================================================
    // 15. TÌM ĐƠN HÀNG THEO MÃ TRÊN URL
    // ==================================================

    private function findOrder(
        OrderService $orderService
    ): ?Order {

        try {
            $orderId = $this->positiveInt(
                $_GET['id'] ?? '',
                'Mã đơn hàng không hợp lệ.'
            );

            $order = $orderService->getOrderById($orderId);

        } catch (InvalidArgumentException $e) {

            $order = null;
        }

        if ($order === null) {

            http_response_code(404);

            echo 'Không tìm thấy đơn hàng hoặc không có quyền truy cập.';
        }

        return $order;
    }

    // ==================================================
    // 16. GỌI ORDER SERVICE
    // ==================================================

    private function getOrderService(): OrderService
    {
        return $this->service(
            'OrderService',
            Session::getRole()
        );
    }

    // ==================================================
    // 17. HIỂN THỊ VIEW VÀ CHỌN LAYOUT
    // ==================================================

    private function renderOrderView(
        string $view,
        array $data
    ): void {

        $data['isMember'] = Session::hasRole('MEMBER');

        // Lấy thông báo từ Session.
        $data['success'] = $_SESSION['order_success'] ?? '';

        $data['error'] = ($data['error'] ?? '') !== ''
            ? $data['error']
            : ($_SESSION['order_error'] ?? '');

        $data['csrfToken'] = Session::csrfToken();

        // Xóa thông báo sau khi lấy.
        unset($_SESSION['order_success'], $_SESSION['order_error']);

        // Member sử dụng layout main.
        // Admin và Sales sử dụng layout admin.
        $layout = $data['isMember'] ? 'main' : 'admin';

        $this->view(
            'orders/' . $view,
            $data,
            $layout
        );
    }

    // ==================================================
    // 18. KIỂM TRA QUYỀN TRUY CẬP
    // ==================================================

    private function checkRole(string ...$roles): bool
    {
        // Chưa đăng nhập thì chuyển đến trang đăng nhập.
        if (!Session::isLoggedIn()) {

            $this->redirect('auth', 'login');

            return false;
        }

        if (!Session::hasRole(...$roles)) {

            http_response_code(403);

            echo 'Bạn không có quyền thực hiện chức năng này.';

            return false;
        }

        // Kiểm tra nhân viên còn hoạt động và giữ nguyên vai trò.
        if (Session::hasRole('ADMIN', 'SALES')) {

            $authService = $this->service(
                'AuthService',
                'AUTH'
            );

            $employee = $authService->getActiveEmployee(
                Session::getEmployeeId()
            );

            if ($employee === null
                || $employee['role'] !== Session::getRole()) {

                http_response_code(403);

                echo 'Tài khoản đã bị khóa hoặc thay đổi vai trò. '
                    . 'Vui lòng đăng nhập lại.';

                return false;
            }
        }

        return true;
    }

    // ==================================================
    // 19. KIỂM TRA POST VÀ CSRF TOKEN
    // ==================================================

    private function checkPost(string ...$roles): bool
    {
        if (!$this->checkRole(...$roles)) {
            return false;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {

            http_response_code(405);
            header('Allow: POST');

            echo 'Phương thức truy cập không hợp lệ.';

            return false;
        }

        $token = $_POST['csrf_token'] ?? '';

        if (!is_string($token)
            || !Session::checkCsrf($token)) {

            http_response_code(403);

            echo 'Yêu cầu không hợp lệ. Vui lòng tải lại trang.';

            return false;
        }

        return true;
    }

    // ==================================================
    // 20. KIỂM TRA DỮ LIỆU ĐẦU VÀO
    // ==================================================

    private function positiveInt(
        $value,
        string $message
    ): int {

        $number = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => 2147483647
                ]
            ]
        );

        if ($number === false) {

            throw new InvalidArgumentException($message);
        }

        return $number;
    }

    private function textInput(string $name): string
    {
        $value = $_POST[$name] ?? '';

        if (!is_string($value)) {

            throw new InvalidArgumentException(
                'Dữ liệu biểu mẫu không hợp lệ.'
            );
        }

        return trim($value);
    }

    // ==================================================
    // 21. XỬ LÝ THÔNG BÁO LỖI TỪ STORED PROCEDURE
    // ==================================================

    private function procedureError(
        PDOException $e
    ): ?string {

        // Ghi lỗi chi tiết vào log, không hiển thị trực tiếp.
        error_log($e->getMessage());

        // Các mã lỗi tương ứng với file 04_sp_transactions.sql.
        $messages = [
            50001 => 'Số lượng không hợp lệ.',
            50002 => 'Phí vận chuyển không hợp lệ.',
            50003 => 'Phương thức thanh toán không hợp lệ.',
            50004 => 'Biến thể không còn mở bán.',
            50005 => 'Không đủ tồn kho.',
            50006 => 'Địa chỉ giao hàng không được để trống.',
            50007 => 'Khách hàng thành viên không hợp lệ.',
            50008 => 'Nhân viên xử lý đơn không hợp lệ.',
            50009 => 'Giá bán biến thể không hợp lệ.',
            50010 => 'Danh sách sản phẩm không hợp lệ hoặc tổng tiền vượt giới hạn.',

            50011 => 'Không tìm thấy đơn hàng.',
            50012 => 'Đơn hàng đã bị hủy.',
            50013 => 'Đơn hàng không còn được phép hủy.',
            50014 => 'Đơn hàng không có chi tiết hợp lệ.',

            50031 => 'Địa chỉ giao hàng không hợp lệ.',
            50032 => 'Phương thức thanh toán không hợp lệ.',
            50033 => 'Phí vận chuyển không hợp lệ.',
            50034 => 'Không tìm thấy đơn hàng.',
            50035 => 'Chỉ được sửa đơn đang chờ xác nhận.',
            50036 => 'Đơn hàng không có chi tiết hợp lệ.',

            50041 => 'Không tìm thấy đơn hàng.',
            50042 => 'Chuyển trạng thái đơn hàng không hợp lệ.'
        ];

        $errorCode = (int)($e->errorInfo[1] ?? 0);

        return $messages[$errorCode] ?? null;
    }

    // ==================================================
    // 22. XỬ LÝ KHI TẠO ĐƠN HÀNG THẤT BẠI
    // ==================================================

    private function createError(
        string $message,
        bool $isMember,
        ?array $draft
    ): void {
        if (!$isMember) {
            $_SESSION['order_error'] = $message;
            $this->redirect('order', 'pos');
        }
        if ($draft === null) {
            $_SESSION['cart_error'] = $message;
            $this->redirect('cart', 'index');
        }
        $_SESSION['order_error'] = $message;
        $params = $draft['source'] === 'direct'
            ? ['source' => 'direct'] : ['variant_ids' => $draft['ids']];
        $this->redirect('order', 'checkout', $params);
    }

    // ==================================================
    // 23. CHUYỂN HƯỚNG VỀ DANH SÁCH ĐƠN HÀNG
    // ==================================================

    private function redirectOrderList(): void
    {
        $action = Session::hasRole('MEMBER')
            ? 'myOrders'
            : 'manage';

        $this->redirect('order', $action);
    }

    // ==================================================
    // 24. CHUYỂN HƯỚNG TRANG
    // ==================================================

    private function redirect(
        string $controller,
        string $action,
        array $params = []
    ): void {

        $query = http_build_query(array_merge([
            'controller' => $controller,
            'action' => $action
        ], $params));

        // Chuyển POST sang GET để tránh gửi lại biểu mẫu.
        header('Location: index.php?' . $query, true, 303);

        exit;
    }
}