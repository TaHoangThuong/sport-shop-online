<?php

require_once __DIR__ . '/../libs/Controller.php';
require_once __DIR__ . '/../libs/Session.php';

// Controller xử lý tồn kho, nhập kho và tra cứu phiếu nhập.
// Chỉ dành cho Admin và Warehouse.
class WarehouseController extends Controller
{
    // ==================================================
    // 1. HIỂN THỊ DANH SÁCH TỒN KHO
    // ==================================================

    public function inventory(): void
    {
        if (!$this->checkRole()) {
            return;
        }

        // Lấy từ khóa tìm kiếm từ URL.
        $keyword = $this->getKeyword();

        if ($keyword === null) {
            return;
        }

        // Gọi WarehouseService.
        $warehouseService = $this->getWarehouseService();

        // Lấy danh sách tồn kho theo từ khóa tìm kiếm.
        $inventory = $warehouseService->getInventory($keyword);

        // Truyền dữ liệu sang View.
        $this->renderWarehouseView('inventory', [
            'title' => 'Quản lý tồn kho - SportShop Online',
            'inventory' => $inventory,
            'keyword' => $keyword
        ]);
    }

    // ==================================================
    // 2. HIỂN THỊ VÀ XỬ LÝ NHẬP KHO
    // ==================================================

    public function import(): void
    {
        if (!$this->checkRole()) {
            return;
        }

        // POST: xử lý biểu mẫu nhập kho.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {

            if ($this->checkCsrf()) {
                $this->saveImport();
            }

            return;
        }

        // GET: hiển thị biểu mẫu nhập kho.
        $warehouseService = $this->getWarehouseService();

        $variants = $warehouseService->getImportVariants();

        $selectedVariantId = null;
        $error = '';

        // Cho phép chọn sẵn biến thể từ trang tồn kho.
        // Ví dụ:
        // index.php?controller=warehouse&action=import&variant_id=1
        $rawId = $_GET['variant_id'] ?? '';

        if ($rawId !== '') {

            try {
                $variantId = $this->positiveInt(
                    $rawId,
                    'Mã biến thể không hợp lệ.'
                );

                // Kiểm tra biến thể có được phép nhập kho không.
                foreach ($variants as $variant) {

                    if ($variant->MaBienThe === $variantId) {

                        $selectedVariantId = $variantId;
                        break;
                    }
                }

                if ($selectedVariantId === null) {

                    $error =
                        'Biến thể không tồn tại hoặc không được phép nhập kho.';
                }

            } catch (InvalidArgumentException $e) {

                $error = $e->getMessage();
            }
        }

        $this->renderWarehouseView('import', [
            'title' => 'Nhập kho - SportShop Online',
            'variants' => $variants,
            'selectedVariantId' => $selectedVariantId,
            'error' => $error
        ]);
    }

    // ==================================================
    // 3. XỬ LÝ BIỂU MẪU NHẬP KHO
    // ==================================================

    private function saveImport(): void
    {
        unset(
            $_SESSION['warehouse_success'],
            $_SESSION['warehouse_error']
        );

        $variantId = null;

        try {
            // Lấy mã biến thể.
            $variantId = $this->positiveInt(
                $_POST['variant_id'] ?? '',
                'Mã biến thể không hợp lệ.'
            );

            // Lấy số lượng nhập.
            $quantity = $this->positiveInt(
                $_POST['quantity'] ?? '',
                'Số lượng nhập phải là số nguyên dương.'
            );

            // Lấy nhà cung cấp và đơn giá nhập.
            $supplier = $this->textInput('supplier');
            $unitCost = $this->textInput('unit_cost');

            // Không lấy mã nhân viên từ form.
            // WarehouseService lấy mã nhân viên từ Session.
            $warehouseService = $this->getWarehouseService();

            // Gọi sp_NhapKho_BienThe thông qua WarehouseService.
            $receiptId = $warehouseService->importStock(
                $supplier,
                $variantId,
                $quantity,
                $unitCost
            );

            // Lưu thông báo thành công vào Session.
            $_SESSION['warehouse_success'] =
                'Nhập kho thành công. Mã phiếu nhập: #' . $receiptId;

            // Chuyển đến trang chi tiết phiếu nhập vừa tạo.
            $this->redirect('warehouse', 'history', [
                'id' => $receiptId
            ]);

        } catch (InvalidArgumentException $e) {

            $this->importError(
                $e->getMessage(),
                $variantId
            );

        } catch (PDOException $e) {

            // Ghi thông tin lỗi chi tiết vào log.
            error_log($e->getMessage());

            // Các mã lỗi từ sp_NhapKho_BienThe.
            $messages = [
                50021 => 'Số lượng hoặc đơn giá nhập không hợp lệ.',
                50022 => 'Biến thể không tồn tại hoặc đã ngừng hoạt động.',
                50023 => 'Nhà cung cấp không được để trống.',
                50024 => 'Nhân viên nhập kho không hợp lệ.'
            ];

            $errorCode = (int)($e->errorInfo[1] ?? 0);

            if (isset($messages[$errorCode])) {

                $this->importError(
                    $messages[$errorCode],
                    $variantId
                );

                return;
            }

            // Nếu chưa xác định được kết quả giao tác,
            // yêu cầu kiểm tra lịch sử trước khi nhập lại.
            $this->unknownImportResult();

        } catch (RuntimeException $e) {

            error_log($e->getMessage());

            $this->unknownImportResult();
        }
    }

    // ==================================================
    // 4. HIỂN THỊ LỊCH SỬ NHẬP KHO
    // ==================================================

    public function history(): void
    {
        if (!$this->checkRole()) {
            return;
        }

        // Khi URL có id, hiển thị chi tiết phiếu nhập.
        // Router không cần bổ sung action mới.
        if (isset($_GET['id'])) {

            $this->showDetail($_GET['id']);

            return;
        }

        // Lấy từ khóa tìm kiếm.
        $keyword = $this->getKeyword();

        if ($keyword === null) {
            return;
        }

        $warehouseService = $this->getWarehouseService();

        // Lấy danh sách đối tượng ImportReceipt.
        $receipts = $warehouseService->getImportHistory($keyword);

        $this->renderWarehouseView('history', [
            'title' => 'Lịch sử nhập kho - SportShop Online',
            'receipts' => $receipts,
            'keyword' => $keyword
        ]);
    }

    // ==================================================
    // 5. HIỂN THỊ CHI TIẾT PHIẾU NHẬP
    // ==================================================

    private function showDetail($rawId): void
    {
        // Được gọi từ history() sau khi kiểm tra quyền.
        // URL: index.php?controller=warehouse&action=history&id=1

        try {

            $receiptId = $this->positiveInt(
                $rawId,
                'Mã phiếu nhập không hợp lệ.'
            );

        } catch (InvalidArgumentException $e) {

            http_response_code(400);

            echo $e->getMessage();

            return;
        }

        $warehouseService = $this->getWarehouseService();

        // Lấy đối tượng ImportReceipt.
        $receipt = $warehouseService->getImportById($receiptId);

        if ($receipt === null) {

            http_response_code(404);

            echo 'Không tìm thấy phiếu nhập.';

            return;
        }

        // Lấy danh sách đối tượng ImportItem.
        $items = $warehouseService->getImportItems($receiptId);

        $this->renderWarehouseView('detail', [
            'title' => 'Chi tiết phiếu nhập - SportShop Online',
            'receipt' => $receipt,
            'items' => $items
        ]);
    }

    // ==================================================
    // 6. GỌI WAREHOUSE SERVICE
    // ==================================================

    private function getWarehouseService(): WarehouseService
    {
        return $this->service(
            'WarehouseService',
            Session::getRole()
        );
    }

    // ==================================================
    // 7. KIỂM TRA QUYỀN QUẢN LÝ KHO
    // ==================================================

    private function checkRole(): bool
    {
        // Chưa đăng nhập thì chuyển đến trang đăng nhập.
        if (!Session::isLoggedIn()) {

            $this->redirect('auth', 'login');

            return false;
        }

        // Chỉ Admin và Warehouse được quản lý kho.
        if (!Session::hasRole('ADMIN', 'WAREHOUSE')) {

            http_response_code(403);

            echo 'Bạn không có quyền quản lý kho.';

            return false;
        }

        // Kiểm tra tài khoản nhân viên còn hoạt động
        // và vai trò hiện tại có khớp với Session không.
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

            echo 'Tài khoản nhân viên đã bị khóa hoặc thay đổi vai trò. '
                . 'Vui lòng đăng nhập lại.';

            return false;
        }

        return true;
    }

    // ==================================================
    // 8. KIỂM TRA CSRF TOKEN
    // ==================================================

    private function checkCsrf(): bool
    {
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
    // 9. HIỂN THỊ VIEW VỚI LAYOUT ADMIN
    // ==================================================

    private function renderWarehouseView(
        string $view,
        array $data
    ): void {

        // Chuẩn bị CSRF Token cho biểu mẫu.
        $data['csrfToken'] = Session::csrfToken();

        // Lấy thông báo từ Session.
        $data['success'] = $_SESSION['warehouse_success'] ?? '';

        $data['error'] = ($data['error'] ?? '') !== ''
            ? $data['error']
            : ($_SESSION['warehouse_error'] ?? '');

        // Thông báo chỉ hiển thị một lần.
        unset(
            $_SESSION['warehouse_success'],
            $_SESSION['warehouse_error']
        );

        // Tất cả View quản lý kho sử dụng layout admin.php.
        $this->view(
            'warehouse/' . $view,
            $data,
            'admin'
        );
    }

    // ==================================================
    // 10. KIỂM TRA TỪ KHÓA TÌM KIẾM
    // ==================================================

    private function getKeyword(): ?string
    {
        $keyword = $_GET['keyword'] ?? '';

        // Giới hạn từ khóa tối đa 200 ký tự.
        if (!is_string($keyword)
            || !preg_match('/^.{0,200}$/usD', $keyword)) {

            http_response_code(400);

            echo 'Từ khóa tìm kiếm không hợp lệ.';

            return null;
        }

        return trim($keyword);
    }

    // ==================================================
    // 11. KIỂM TRA SỐ NGUYÊN DƯƠNG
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

    // ==================================================
    // 12. ĐỌC DỮ LIỆU TỪ BIỂU MẪU
    // ==================================================

    private function textInput(string $name): string
    {
        $value = $_POST[$name] ?? '';

        if (!is_string($value)) {

            throw new InvalidArgumentException(
                'Dữ liệu biểu mẫu không hợp lệ.'
            );
        }

        // Đơn giá nhập được giữ dưới dạng chuỗi.
        return trim($value);
    }

    // ==================================================
    // 13. XỬ LÝ LỖI NHẬP KHO
    // ==================================================

    private function importError(
        string $message,
        ?int $variantId
    ): void {

        $_SESSION['warehouse_error'] = $message;

        // Giữ lại biến thể đã chọn khi quay về form nhập kho.
        $params = $variantId !== null
            ? ['variant_id' => $variantId]
            : [];

        $this->redirect(
            'warehouse',
            'import',
            $params
        );
    }

    // ==================================================
    // 14. XỬ LÝ KHI CHƯA XÁC ĐỊNH KẾT QUẢ NHẬP KHO
    // ==================================================

    private function unknownImportResult(): void
    {
        // Tránh nhập kho trùng nếu giao tác đã thành công
        // nhưng kết nối bị lỗi khi nhận mã phiếu nhập.
        $_SESSION['warehouse_error'] =
            'Không thể xác nhận kết quả nhập kho. '
            . 'Vui lòng kiểm tra lịch sử nhập kho trước khi thực hiện lại.';

        $this->redirect('warehouse', 'history');
    }

    // ==================================================
    // 15. CHUYỂN HƯỚNG TRANG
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

        // Chuyển POST sang GET, tránh gửi lại biểu mẫu
        // khi người dùng tải lại trang.
        header('Location: index.php?' . $query, true, 303);

        exit;
    }
}