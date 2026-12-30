<?php

require_once __DIR__ . '/../libs/Controller.php';
require_once __DIR__ . '/../libs/Session.php';

// Controller xử lý Dashboard, báo cáo doanh thu và AuditLog.
// Chỉ dành cho Admin.
class DashboardController extends Controller
{
    // ==================================================
    // 1. HIỂN THỊ DASHBOARD VÀ BÁO CÁO DOANH THU
    // ==================================================

    public function index(): void
    {
        // Kiểm tra quyền Admin.
        if (!$this->checkAdmin()) {
            return;
        }

        // Mặc định không giới hạn khoảng thời gian.
        $fromDate = '';
        $toDate = '';

        $kpis = [];
        $revenueByDay = [];
        $orders = [];

        $error = '';

        try {
            // Lấy bộ lọc thời gian từ URL.
            $fromDate = $this->readFilter('from_date', 10);
            $toDate = $this->readFilter('to_date', 10);

            // Gọi DashboardService bằng vai trò ADMIN.
            $dashboardService = $this->service(
                'DashboardService',
                'ADMIN'
            );

            // Lấy các chỉ số KPI.
            $kpis = $dashboardService->getKpis(
                $fromDate,
                $toDate
            );

            // Lấy doanh thu theo ngày để vẽ biểu đồ.
            $revenueByDay = $dashboardService->getRevenueByDay(
                $fromDate,
                $toDate
            );

            // Lấy danh sách đơn hàng đã giao.
            $orders = $dashboardService->getRevenueOrders(
                $fromDate,
                $toDate
            );

        } catch (InvalidArgumentException $e) {

            // Xử lý khi bộ lọc thời gian không hợp lệ.
            http_response_code(400);

            $error = $e->getMessage();

            $kpis = [];
            $revenueByDay = [];
            $orders = [];
        }

        // Truyền dữ liệu sang View dashboard/index.php.
        $this->view('dashboard/index', [
            'title' => 'Dashboard và báo cáo - SportShop Online',
            'kpis' => $kpis,
            'revenueByDay' => $revenueByDay,
            'orders' => $orders,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'error' => $error
        ], 'admin');
    }

    // ==================================================
    // 2. HIỂN THỊ VÀ TRA CỨU NHẬT KÝ AUDIT LOG
    // ==================================================

    public function auditLog(): void
    {
        // Chỉ Admin được xem nhật ký hệ thống.
        if (!$this->checkAdmin()) {
            return;
        }

        // Khởi tạo các điều kiện tìm kiếm và lọc.
        $fromDate = '';
        $toDate = '';
        $keyword = '';
        $logAction = '';

        $logs = [];
        $error = '';

        try {
            // Lấy khoảng thời gian.
            $fromDate = $this->readFilter('from_date', 10);
            $toDate = $this->readFilter('to_date', 10);

            // Từ khóa tìm theo SQL Login hoặc đối tượng thay đổi.
            $keyword = $this->readFilter('keyword', 200);

            // Lọc theo hành động INSERT hoặc UPDATE.
            // Sử dụng log_action để không trùng với
            // tham số action của Router.
            $logAction = strtoupper(
                $this->readFilter('log_action', 16)
            );

            // Gọi DashboardService.
            $dashboardService = $this->service(
                'DashboardService',
                'ADMIN'
            );

            // Lấy danh sách đối tượng AuditLog.
            // Service giới hạn tối đa 200 bản ghi mới nhất.
            $logs = $dashboardService->getAuditLogs(
                $fromDate,
                $toDate,
                $keyword,
                $logAction
            );

        } catch (InvalidArgumentException $e) {

            http_response_code(400);

            $error = $e->getMessage();

            $logs = [];
        }

        // Truyền dữ liệu sang View dashboard/audit_log.php.
        $this->view('dashboard/audit_log', [
            'title' => 'Nhật ký hệ thống - SportShop Online',
            'logs' => $logs,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'keyword' => $keyword,
            'logAction' => $logAction,
            'error' => $error
        ], 'admin');
    }

    // ==================================================
    // 3. KIỂM TRA QUYỀN ADMIN
    // ==================================================

    private function checkAdmin(): bool
    {
        // Nếu chưa đăng nhập, chuyển đến trang đăng nhập.
        if (!Session::isLoggedIn()) {

            header(
                'Location: index.php?controller=auth&action=login',
                true,
                303
            );

            exit;
        }

        // Không cho các vai trò khác truy cập báo cáo.
        if (!Session::hasRole('ADMIN')) {

            http_response_code(403);

            echo 'Bạn không có quyền xem báo cáo và nhật ký hệ thống.';

            return false;
        }

        // Kiểm tra tài khoản Admin còn hoạt động
        // và không bị thay đổi vai trò.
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

            echo 'Tài khoản quản trị đã bị khóa hoặc thay đổi vai trò. '
                . 'Vui lòng đăng nhập lại.';

            return false;
        }

        return true;
    }

    // ==================================================
    // 4. ĐỌC VÀ KIỂM TRA DỮ LIỆU BỘ LỌC
    // ==================================================

    private function readFilter(
        string $name,
        int $maxLength = 200
    ): string {

        // Lấy dữ liệu từ biểu mẫu GET.
        $value = $_GET[$name] ?? '';

        // Không chấp nhận dữ liệu dạng mảng hoặc quá dài.
        if (!is_string($value)
            || !preg_match(
                '/^.{0,' . $maxLength . '}$/usD',
                $value
            )) {

            throw new InvalidArgumentException(
                'Dữ liệu bộ lọc không hợp lệ.'
            );
        }

        return trim($value);
    }
}
