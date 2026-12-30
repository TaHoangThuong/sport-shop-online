<?php

require_once __DIR__ . '/../libs/Controller.php';
require_once __DIR__ . '/../libs/Session.php';

// Controller xử lý các chức năng quản trị hệ thống.
// Controller nhận dữ liệu, kiểm tra quyền và gọi AdminService.
class AdminController extends Controller
{
    // ==================================================
    // I. QUẢN LÝ NHÂN VIÊN
    // ==================================================

    // 1. Hiển thị danh sách và tìm kiếm nhân viên.
    public function employees(): void
    {
        if (!$this->checkAdmin()) {
            return;
        }

        try {
            $keyword = $this->readKeyword();
            $editId = $this->optionalGetId('edit_id');

        } catch (InvalidArgumentException $e) {

            $this->badRequest($e->getMessage());
            return;
        }

        $adminService = $this->getAdminService();

        // Lấy nhân viên cần sửa nếu URL có edit_id.
        $editEmployee = $editId !== null
            ? $adminService->getEmployeeById($editId)
            : null;

        $this->renderAdminView('employees', [
            'title' => 'Quản lý nhân viên - SportShop Online',
            'employees' => $adminService->getEmployees($keyword),
            'roles' => $adminService->getRoles(),
            'keyword' => $keyword,
            'editEmployee' => $editEmployee,
            'currentAdminId' => Session::getEmployeeId(),
            'error' => $this->recordError($editId, $editEmployee)
        ]);
    }

    // 2. Thêm nhân viên.
    public function createEmployee(): void
    {
        $this->saveEmployee(false);
    }

    // 3. Cập nhật nhân viên.
    public function updateEmployee(): void
    {
        $this->saveEmployee(true);
    }

    // Xử lý chung cho thêm và sửa nhân viên.
    private function saveEmployee(bool $isUpdate): void
    {
        if (!$this->checkAdmin() || !$this->checkPost()) {
            return;
        }

        $editId = null;

        try {
            if ($isUpdate) {

                $editId = $this->positiveInt(
                    $_POST['employee_id'] ?? ''
                );
            }

            // Nhận dữ liệu từ biểu mẫu.
            $username = $this->postText('username');
            $password = $this->postText('password');
            $fullName = $this->postText('full_name');
            $salary = $this->postText('salary');

            $roleId = $this->positiveInt(
                $_POST['role_id'] ?? ''
            );

            $status = $this->postStatus();

            $adminService = $this->getAdminService();

            if ($isUpdate) {

                // Cập nhật nhân viên.
                // AdminService tự lấy mã Admin hiện tại từ Session.
                $saved = $adminService->updateEmployee(
                    $editId,
                    $username,
                    $fullName,
                    $salary,
                    $roleId,
                    $status,
                    $password
                );

                // Làm mới Session nếu Admin cập nhật chính tài khoản
                // đang đăng nhập, đồng thời cập nhật tên hiển thị.
                if ($saved && $editId === Session::getEmployeeId()) {

                    Session::login(
                        'ADMIN',
                        $editId,
                        trim($username)
                    );
                }

            } else {

                // Thêm nhân viên mới.
                $saved = $adminService->createEmployee(
                    $username,
                    $password,
                    $fullName,
                    $salary,
                    $roleId,
                    $status
                );
            }

            $message = $isUpdate
                ? 'Cập nhật nhân viên thành công.'
                : 'Thêm nhân viên thành công.';

            $this->finishWrite(
                'employees',
                $saved,
                $message,
                $editId
            );

        } catch (InvalidArgumentException | RuntimeException $e) {

            $this->writeError('employees', $e, $editId);
        }
    }

    // ==================================================
    // II. TRA CỨU KHÁCH HÀNG
    // ==================================================

    // 4. Hiển thị danh sách, tìm kiếm và xem chi tiết khách hàng.
    public function customers(): void
    {
        if (!$this->checkAdmin()) {
            return;
        }

        try {
            $keyword = $this->readKeyword();
            $customerId = $this->optionalGetId('id');

        } catch (InvalidArgumentException $e) {

            $this->badRequest($e->getMessage());
            return;
        }

        $adminService = $this->getAdminService();

        // Lấy thông tin chi tiết nếu URL có id.
        $customer = $customerId !== null
            ? $adminService->getCustomerById($customerId)
            : null;

        // Admin chỉ được tra cứu thông tin khách hàng.
        $this->renderAdminView('customers', [
            'title' => 'Tra cứu khách hàng - SportShop Online',
            'customers' => $adminService->getCustomers($keyword),
            'customer' => $customer,
            'keyword' => $keyword,
            'error' => $this->recordError($customerId, $customer)
        ]);
    }

    // ==================================================
    // III. QUẢN LÝ DANH MỤC
    // ==================================================

    // 5. Hiển thị danh sách danh mục.
    public function categories(): void
    {
        if (!$this->checkAdmin()) {
            return;
        }

        try {
            $keyword = $this->readKeyword();
            $editId = $this->optionalGetId('edit_id');

        } catch (InvalidArgumentException $e) {

            $this->badRequest($e->getMessage());
            return;
        }

        $adminService = $this->getAdminService();

        $editCategory = $editId !== null
            ? $adminService->getCategoryById($editId)
            : null;

        $this->renderAdminView('categories', [
            'title' => 'Quản lý danh mục - SportShop Online',
            'categories' => $adminService->getCategories($keyword),
            'keyword' => $keyword,
            'editCategory' => $editCategory,
            'error' => $this->recordError($editId, $editCategory)
        ]);
    }

    // 6. Thêm danh mục.
    public function createCategory(): void
    {
        $this->saveCategory(false);
    }

    // 7. Cập nhật danh mục.
    public function updateCategory(): void
    {
        $this->saveCategory(true);
    }

    // Xử lý chung cho thêm và sửa danh mục.
    private function saveCategory(bool $isUpdate): void
    {
        if (!$this->checkAdmin() || !$this->checkPost()) {
            return;
        }

        $editId = null;

        try {
            if ($isUpdate) {

                $editId = $this->positiveInt(
                    $_POST['category_id'] ?? ''
                );
            }

            $name = $this->postText('name');

            $status = $this->postStatus();

            $adminService = $this->getAdminService();

            if ($isUpdate) {

                $saved = $adminService->updateCategory(
                    $editId,
                    $name,
                    $status
                );

            } else {

                $saved = $adminService->createCategory(
                    $name,
                    $status
                );
            }

            $message = $isUpdate
                ? 'Cập nhật danh mục thành công.'
                : 'Thêm danh mục thành công.';

            $this->finishWrite(
                'categories',
                $saved,
                $message,
                $editId
            );

        } catch (InvalidArgumentException | RuntimeException $e) {

            $this->writeError('categories', $e, $editId);
        }
    }

    // ==================================================
    // IV. QUẢN LÝ SẢN PHẨM
    // ==================================================

    // 8. Hiển thị danh sách sản phẩm.
    public function products(): void
    {
        if (!$this->checkAdmin()) {
            return;
        }

        try {
            $keyword = $this->readKeyword();

            $categoryId = $this->optionalGetId('category_id');

            $editId = $this->optionalGetId('edit_id');

        } catch (InvalidArgumentException $e) {

            $this->badRequest($e->getMessage());
            return;
        }

        $adminService = $this->getAdminService();

        $editProduct = $editId !== null
            ? $adminService->getProductById($editId)
            : null;

        $this->renderAdminView('products', [
            'title' => 'Quản lý sản phẩm - SportShop Online',
            'products' => $adminService->getProducts(
                $keyword,
                $categoryId
            ),
            'categories' => $adminService->getCategories(),
            'keyword' => $keyword,
            'categoryId' => $categoryId,
            'editProduct' => $editProduct,
            'error' => $this->recordError($editId, $editProduct)
        ]);
    }

    // 9. Thêm sản phẩm.
    public function createProduct(): void
    {
        $this->saveProduct(false);
    }

    // 10. Cập nhật sản phẩm.
    public function updateProduct(): void
    {
        $this->saveProduct(true);
    }

    // Xử lý chung cho thêm và sửa sản phẩm.
    private function saveProduct(bool $isUpdate): void
    {
        if (!$this->checkAdmin() || !$this->checkPost()) {
            return;
        }

        $editId = null;

        try {
            if ($isUpdate) {

                $editId = $this->positiveInt(
                    $_POST['product_id'] ?? ''
                );
            }

            // Lấy mã danh mục.
            $categoryId = $this->positiveInt(
                $_POST['category_id'] ?? ''
            );

            // Lấy thông tin sản phẩm từ biểu mẫu.
            $sku = $this->postText('sku');
            $name = $this->postText('name');
            $costPrice = $this->postText('cost_price');
            $salePrice = $this->postText('sale_price');

            $status = $this->postStatus();

            $adminService = $this->getAdminService();

            if ($isUpdate) {

                $saved = $adminService->updateProduct(
                    $editId,
                    $categoryId,
                    $sku,
                    $name,
                    $costPrice,
                    $salePrice,
                    $status
                );

            } else {

                $saved = $adminService->createProduct(
                    $categoryId,
                    $sku,
                    $name,
                    $costPrice,
                    $salePrice,
                    $status
                );
            }

            $message = $isUpdate
                ? 'Cập nhật sản phẩm thành công.'
                : 'Thêm sản phẩm thành công.';

            $this->finishWrite(
                'products',
                $saved,
                $message,
                $editId
            );

        } catch (InvalidArgumentException | RuntimeException $e) {

            $this->writeError('products', $e, $editId);
        }
    }

    // ==================================================
    // V. QUẢN LÝ BIẾN THỂ SẢN PHẨM
    // ==================================================

    // 11. Hiển thị danh sách biến thể.
    public function variants(): void
    {
        if (!$this->checkAdmin()) {
            return;
        }

        try {
            $keyword = $this->readKeyword();

            $productId = $this->optionalGetId('product_id');

            $editId = $this->optionalGetId('edit_id');

        } catch (InvalidArgumentException $e) {

            $this->badRequest($e->getMessage());
            return;
        }

        $adminService = $this->getAdminService();

        $editVariant = $editId !== null
            ? $adminService->getVariantById($editId)
            : null;

        $this->renderAdminView('variants', [
            'title' => 'Quản lý biến thể - SportShop Online',
            'variants' => $adminService->getVariants(
                $keyword,
                $productId
            ),
            'products' => $adminService->getProducts(),
            'keyword' => $keyword,
            'productId' => $productId,
            'editVariant' => $editVariant,
            'error' => $this->recordError($editId, $editVariant)
        ]);
    }

    // 12. Thêm biến thể sản phẩm.
    public function createVariant(): void
    {
        $this->saveVariant(false);
    }

    // 13. Cập nhật biến thể sản phẩm.
    public function updateVariant(): void
    {
        $this->saveVariant(true);
    }

    // Xử lý chung cho thêm và sửa biến thể.
    private function saveVariant(bool $isUpdate): void
    {
        if (!$this->checkAdmin() || !$this->checkPost()) {
            return;
        }

        $editId = null;

        try {
            if ($isUpdate) {

                $editId = $this->positiveInt(
                    $_POST['variant_id'] ?? ''
                );
            }

            // Nhận dữ liệu từ biểu mẫu.
            $sku = $this->postText('sku');
            $size = $this->postText('size');
            $color = $this->postText('color');

            $priceDifference = $this->postText(
                'price_difference'
            );

            $status = $this->postStatus();

            $adminService = $this->getAdminService();

            if ($isUpdate) {

                // Không thay đổi mã sản phẩm gốc và số lượng tồn kho.
                $saved = $adminService->updateVariant(
                    $editId,
                    $sku,
                    $size,
                    $color,
                    $priceDifference,
                    $status
                );

            } else {

                // Chỉ nhận mã sản phẩm gốc khi thêm biến thể mới.
                $productId = $this->positiveInt(
                    $_POST['product_id'] ?? ''
                );

                $saved = $adminService->createVariant(
                    $productId,
                    $sku,
                    $size,
                    $color,
                    $priceDifference,
                    $status
                );
            }

            $message = $isUpdate
                ? 'Cập nhật biến thể thành công.'
                : 'Thêm biến thể thành công.';

            $this->finishWrite(
                'variants',
                $saved,
                $message,
                $editId
            );

        } catch (InvalidArgumentException | RuntimeException $e) {

            $this->writeError('variants', $e, $editId);
        }
    }

    // ==================================================
    // VI. CÁC PHƯƠNG THỨC HỖ TRỢ DÙNG CHUNG
    // ==================================================

    // 14. Gọi AdminService.
    private function getAdminService(): AdminService
    {
        return $this->service(
            'AdminService',
            'ADMIN'
        );
    }

    // 15. Kiểm tra quyền Admin.
    private function checkAdmin(): bool
    {
        if (!Session::isLoggedIn()) {

            header(
                'Location: index.php?controller=auth&action=login',
                true,
                303
            );

            exit;
        }

        // Chỉ Admin được thực hiện các chức năng quản trị.
        if (!Session::hasRole('ADMIN')) {

            http_response_code(403);

            echo 'Bạn không có quyền quản trị hệ thống.';

            return false;
        }

        // Kiểm tra tài khoản Admin còn hoạt động
        // và chưa bị thay đổi vai trò.
        $authService = $this->service(
            'AuthService',
            'AUTH'
        );

        $employee = $authService->getActiveEmployee(
            Session::getEmployeeId()
        );

        if ($employee === null
            || $employee['role'] !== 'ADMIN') {

            http_response_code(403);

            echo 'Tài khoản đã bị khóa hoặc thay đổi vai trò. '
                . 'Vui lòng đăng nhập lại.';

            return false;
        }

        return true;
    }

    // 16. Kiểm tra phương thức POST và CSRF Token.
    private function checkPost(): bool
    {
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

    // 17. Hiển thị View với layout admin.php.
    private function renderAdminView(
        string $view,
        array $data
    ): void {

        // Mỗi nhóm chức năng có thông báo riêng.
        $flash = $_SESSION['admin_flash'][$view] ?? [];

        unset($_SESSION['admin_flash'][$view]);

        // Chuẩn bị dữ liệu dùng chung cho View.
        $data['csrfToken'] = Session::csrfToken();

        $data['success'] = $flash['success'] ?? '';

        $data['error'] = ($flash['error'] ?? '') !== ''
            ? $flash['error']
            : ($data['error'] ?? '');

        $this->view(
            'admin/' . $view,
            $data,
            'admin'
        );
    }

    // 18. Đọc từ khóa tìm kiếm.
    private function readKeyword(): string
    {
        $keyword = $_GET['keyword'] ?? '';

        if (!is_string($keyword)
            || !preg_match('/^.{0,200}$/usD', $keyword)) {

            throw new InvalidArgumentException(
                'Từ khóa tìm kiếm không hợp lệ.'
            );
        }

        return trim($keyword);
    }

    // 19. Đọc mã tùy chọn từ URL.
    private function optionalGetId(string $name): ?int
    {
        $value = $_GET[$name] ?? '';

        // Nếu không chọn mã thì trả về null.
        if ($value === '') {
            return null;
        }

        return $this->positiveInt($value);
    }

    // 20. Kiểm tra số nguyên dương.
    private function positiveInt($value): int
    {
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

            throw new InvalidArgumentException(
                'Mã bản ghi hoặc mã vai trò không hợp lệ.'
            );
        }

        return $number;
    }

    // 21. Đọc dữ liệu dạng chuỗi từ biểu mẫu POST.
    private function postText(string $name): string
    {
        $value = $_POST[$name] ?? '';

        if (!is_string($value) || strlen($value) > 4096) {

            throw new InvalidArgumentException(
                'Dữ liệu biểu mẫu không hợp lệ.'
            );
        }

        // Không trim tại đây để không làm thay đổi mật khẩu.
        // AdminService sẽ xử lý từng trường dữ liệu phù hợp.
        return $value;
    }

    // 22. Kiểm tra trạng thái gửi từ biểu mẫu.
    private function postStatus(): int
    {
        $status = $_POST['status'] ?? '';

        if (!in_array($status, ['0', '1'], true)) {

            throw new InvalidArgumentException(
                'Trạng thái không hợp lệ.'
            );
        }

        return (int)$status;
    }

    // 23. Xử lý yêu cầu GET không hợp lệ.
    private function badRequest(string $message): void
    {
        http_response_code(400);

        echo htmlspecialchars($message);
    }

    // 24. Kiểm tra bản ghi có tồn tại không.
    private function recordError(
        ?int $id,
        ?object $record
    ): string {

        if ($id !== null && $record === null) {

            http_response_code(404);

            return 'Không tìm thấy bản ghi yêu cầu.';
        }

        return '';
    }

    // 25. Xử lý kết quả thêm hoặc cập nhật dữ liệu.
    private function finishWrite(
        string $view,
        bool $saved,
        string $message,
        ?int $editId
    ): void {

        if ($saved) {

            $_SESSION['admin_flash'][$view] = [
                'success' => $message
            ];

            $this->redirect($view);

        } else {

            $_SESSION['admin_flash'][$view] = [
                'error' => 'Không có bản ghi nào được lưu hoặc cập nhật.'
            ];

            // Giữ lại bản ghi đang sửa nếu cập nhật thất bại.
            $this->redirect($view, $editId);
        }
    }

    // 26. Xử lý lỗi khi thay đổi dữ liệu.
    private function writeError(
        string $view,
        Throwable $e,
        ?int $editId
    ): void {

        if ($e instanceof InvalidArgumentException) {

            // Hiển thị thông báo lỗi nghiệp vụ từ Service.
            $message = $e->getMessage();

        } else {

            // Không hiển thị chi tiết lỗi SQL Server ra giao diện.
            error_log($e->getMessage());

            $message = 'Không thể xác nhận kết quả lưu dữ liệu. '
                . 'Vui lòng kiểm tra danh sách trước khi thực hiện lại.';
        }

        $_SESSION['admin_flash'][$view] = [
            'error' => $message
        ];

        $this->redirect($view, $editId);
    }

    // 27. Chuyển hướng về trang quản trị.
    private function redirect(
        string $action,
        ?int $editId = null
    ): void {

        $params = [
            'controller' => 'admin',
            'action' => $action
        ];

        if ($editId !== null) {

            $params['edit_id'] = $editId;
        }

        // Chuyển POST sang GET để tránh gửi lại biểu mẫu.
        header(
            'Location: index.php?' . http_build_query($params),
            true,
            303
        );

        exit;
    }
}

// - employees()       -> views/admin/employees.php
// - customers()       -> views/admin/customers.php
// - categories()      -> views/admin/categories.php
// - products()        -> views/admin/products.php
// - variants()        -> views/admin/variants.php
