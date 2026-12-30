<?php

require_once __DIR__ . '/../libs/DbConnection.php';
require_once __DIR__ . '/../libs/Session.php';
require_once __DIR__ . '/../models/Order.php';

// Service xử lý các nghiệp vụ liên quan đến đơn hàng.
// Truy vấn dữ liệu bằng SELECT.
// Tạo, sửa, hủy và cập nhật trạng thái bằng Stored Procedure.
class OrderService
{
    private PDO $db;
    private string $role;
    private int $userId;

    public function __construct(string $role = 'MEMBER')
    {
        $user = Session::getUser();

        // Chỉ Member, Sales và Admin được sử dụng OrderService.
        if ($user === null
            || !in_array($role, ['MEMBER', 'SALES', 'ADMIN'], true)
            || $role !== $user['role']) {

            throw new InvalidArgumentException(
                'Bạn không có quyền truy cập đơn hàng.'
            );
        }

        $this->role = $role;
        $this->userId = (int)$user['id'];

        // Kết nối CSDL theo vai trò hiện tại.
        $this->db = DbConnection::connect($role);
    }

    // Danh sách thành viên cho màn hình bán tại quầy.
    public function getMemberCustomers(): array
    {
        if (!in_array($this->role, ['ADMIN', 'SALES'], true)) {
            throw new InvalidArgumentException('Bạn không có quyền tra cứu thành viên.');
        }

        $sql = "
            SELECT MaKH, HoTen, SoDienThoai, DiaChiMacDinh
            FROM dbo.vw_KhachHang_ThanhVien
            ORDER BY HoTen, MaKH
        ";

        return $this->db->query($sql)->fetchAll();
    }

    // ==================================================
    // 1. LẤY DANH SÁCH ĐƠN HÀNG
    // ==================================================

    public function getOrders(?string $status = null): array
    {
        $sql = $this->orderSelect() . " WHERE 1 = 1";

        $params = [];

        // Member chỉ được xem đơn hàng của chính mình.
        // Admin và Sales được xem tất cả đơn hàng.
        if ($this->role === 'MEMBER') {
            $sql .= " AND dh.MaKH = ?";
            $params[] = $this->userId;
        }

        // Lọc theo trạng thái đơn hàng.
        if ($status !== null && $status !== '') {

            $allowedStatuses = [
                'CHO_XAC_NHAN',
                'DANG_GIAO',
                'DA_GIAO',
                'DA_HUY'
            ];

            if (!in_array($status, $allowedStatuses, true)) {
                throw new InvalidArgumentException(
                    'Trạng thái đơn hàng không hợp lệ.'
                );
            }

            $sql .= " AND dh.TrangThai = ?";
            $params[] = $status;
        }

        $sql .= " ORDER BY dh.NgayDat DESC, dh.MaDH DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $orders = [];

        // Chuyển từng dòng dữ liệu thành đối tượng Order.
        foreach ($stmt->fetchAll() as $row) {
            $orders[] = new Order($row);
        }

        return $orders;
    }

    // ==================================================
    // 2. LẤY THÔNG TIN ĐƠN HÀNG THEO MÃ ĐƠN
    // ==================================================

    public function getOrderById(int $orderId): ?Order
    {
        if ($orderId <= 0 || $orderId > 2147483647) {
            return null;
        }

        $sql = $this->orderSelect() . " WHERE dh.MaDH = ?";

        $params = [$orderId];

        // Không cho Member xem đơn hàng của khách hàng khác.
        if ($this->role === 'MEMBER') {
            $sql .= " AND dh.MaKH = ?";
            $params[] = $this->userId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $row = $stmt->fetch();
        $stmt->closeCursor();

        if (!$row) {
            return null;
        }

        return new Order($row);
    }

    // ==================================================
    // 3. LẤY DANH SÁCH CHI TIẾT ĐƠN HÀNG
    // ==================================================

    public function getOrderItems(int $orderId): array
    {
        if ($orderId <= 0 || $orderId > 2147483647) {
            return [];
        }

        // Lấy đơn giá đã chốt trong ChiTietDonHang,
        // không lấy giá bán hiện tại của sản phẩm.
        $sql = "
            SELECT
                ct.MaDH,
                ct.MaBienThe,
                ct.SoLuong,
                ct.DonGia,
                ct.SoLuong * ct.DonGia AS ThanhTien,
                v.MaSP,
                v.TenSP,
                v.SKU_BienThe,
                v.Size,
                v.MauSac
            FROM dbo.ChiTietDonHang AS ct

            INNER JOIN dbo.DonHangOnline AS dh
                ON dh.MaDH = ct.MaDH

            LEFT JOIN dbo.vw_SanPham_CongKhai AS v
                ON v.MaBienThe = ct.MaBienThe

            WHERE ct.MaDH = ?
        ";

        $params = [$orderId];

        // Kiểm tra quyền sở hữu đơn hàng của Member.
        if ($this->role === 'MEMBER') {
            $sql .= " AND dh.MaKH = ?";
            $params[] = $this->userId;
        }

        $sql .= " ORDER BY ct.MaBienThe";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $items = [];

        // LEFT JOIN giúp giữ lại lịch sử đơn hàng
        // ngay cả khi biến thể đã ngừng kinh doanh.
        foreach ($stmt->fetchAll() as $row) {
            $items[] = new OrderItem($row);
        }

        return $items;
    }

    // ==================================================
    // 4. TẠO ĐƠN HÀNG - sp_TaoDonHangOnline
    // ==================================================

    public function createOrder(
        int $customerId,
        int $employeeId,
        string $address,
        string $paymentMethod,
        string $shippingFee,
        int $variantId,
        int $quantity
    ): int {

        // Member chỉ được đặt đơn cho chính mình.
        if ($this->role === 'MEMBER'
            && $customerId !== $this->userId) {

            throw new InvalidArgumentException(
                'Không được đặt đơn thay khách hàng khác.'
            );
        }

        // Admin/Sales phải sử dụng mã nhân viên trong Session.
        // Với Member, mã nhân viên xử lý do backend cấu hình.
        if ($this->role !== 'MEMBER'
            && $employeeId !== $this->userId) {

            throw new InvalidArgumentException(
                'Mã nhân viên xử lý không hợp lệ.'
            );
        }

        // Kiểm tra dữ liệu đầu vào.
        $this->checkId($customerId, 'Mã khách hàng không hợp lệ.');
        $this->checkId($employeeId, 'Mã nhân viên không hợp lệ.');
        $this->checkId($variantId, 'Mã biến thể không hợp lệ.');
        $this->checkId($quantity, 'Số lượng không hợp lệ.');

        $address = trim($address);

        $this->checkDelivery(
            $address,
            $paymentMethod,
            $shippingFee
        );

        // Mỗi lần gọi SP tạo một đơn hàng cho một biến thể.
        // SP kiểm tra khách hàng thành viên, nhân viên, giá và tồn kho.
        // Không nhận đơn giá hoặc tổng tiền từ biểu mẫu.
        $sql = "
            SET NOCOUNT ON;

            DECLARE @NewOrderId INT;

            EXEC dbo.sp_TaoDonHangOnline
                @MaKH = ?,
                @MaNV_XuLy = ?,
                @DiaChiGiao = ?,
                @PhuongThucTT = ?,
                @PhiShip = ?,
                @MaBienThe = ?,
                @SoLuong = ?,
                @MaDHOut = @NewOrderId OUTPUT;

            SELECT @NewOrderId AS MaDH;
        ";

        $stmt = $this->db->prepare($sql);

        $orderId = 0;

        try {
            $stmt->execute([
                $customerId,
                $employeeId,
                $address,
                $paymentMethod,
                $shippingFee,
                $variantId,
                $quantity
            ]);

            // Đọc mã đơn hàng vừa tạo từ tham số OUTPUT của SP.
            do {
                if ($stmt->columnCount() > 0) {

                    $row = $stmt->fetch();

                    if ($row && isset($row['MaDH'])) {
                        $orderId = (int)$row['MaDH'];
                    }
                }

            } while ($stmt->nextRowset());

        } finally {
            $stmt->closeCursor();
        }

        // Kiểm tra kết quả trả về.
        if ($orderId <= 0) {
            throw new RuntimeException(
                'Không nhận được mã đơn hàng. Vui lòng kiểm tra danh sách đơn.'
            );
        }

        return $orderId;
    }

    // Tạo một đơn online gồm nhiều biến thể; SP kiểm tra và trừ kho trong một giao tác.
    public function createOnlineOrder(
        int $customerId,
        int $employeeId,
        string $address,
        string $paymentMethod,
        array $quantities
    ): int {
        if ($this->role !== 'MEMBER' || $customerId !== $this->userId) {
            throw new InvalidArgumentException('Bạn không có quyền đặt đơn online này.');
        }
        $this->checkId($customerId, 'Mã khách hàng không hợp lệ.');
        $this->checkId($employeeId, 'Mã nhân viên không hợp lệ.');
        $address = trim($address);
        $this->checkDelivery($address, $paymentMethod, '0.00');
        if (!$quantities || count($quantities) > 100) {
            throw new InvalidArgumentException('Danh sách sản phẩm không hợp lệ.');
        }
        $items = [];
        foreach ($quantities as $variantId => $quantity) {
            if (!is_int($variantId) || !is_int($quantity)) {
                throw new InvalidArgumentException('Mã biến thể hoặc số lượng không hợp lệ.');
            }
            $this->checkId($variantId, 'Mã biến thể không hợp lệ.');
            $this->checkId($quantity, 'Số lượng không hợp lệ.');
            $items[] = ['MaBienThe' => $variantId, 'SoLuong' => $quantity];
        }
        $sql = "
            SET NOCOUNT ON;
            DECLARE @NewOrderId INT;
            EXEC dbo.sp_TaoDonHangOnline_NhieuBienThe
                @MaKH = ?, @MaNV_XuLy = ?, @DiaChiGiao = ?,
                @PhuongThucTT = ?, @ItemsJson = ?, @MaDHOut = @NewOrderId OUTPUT;
            SELECT @NewOrderId AS MaDH;
        ";
        $stmt = $this->db->prepare($sql);
        $orderId = 0;
        try {
            $stmt->execute([
                $customerId, $employeeId, $address, $paymentMethod,
                json_encode($items, JSON_THROW_ON_ERROR)
            ]);
            do {
                if ($stmt->columnCount() > 0) {
                    $row = $stmt->fetch();
                    if ($row && isset($row['MaDH'])) {
                        $orderId = (int)$row['MaDH'];
                    }
                }
            } while ($stmt->nextRowset());
        } finally {
            $stmt->closeCursor();
        }
        if ($orderId <= 0) {
            throw new RuntimeException('Không nhận được mã đơn hàng mới.');
        }
        return $orderId;
    }

    // ==================================================
    // 5. SỬA ĐƠN HÀNG - sp_SuaDonHang
    // ==================================================

    public function updateOrder(
        int $orderId,
        string $address,
        string $paymentMethod,
        string $shippingFee
    ): void {

        // Chỉ được sửa đơn hàng đang chờ xác nhận.
        $this->checkPendingOrder($orderId);

        $address = trim($address);

        $this->checkDelivery(
            $address,
            $paymentMethod,
            $shippingFee
        );

        // Chỉ sửa thông tin giao hàng và thanh toán.
        // Không thay đổi biến thể hoặc số lượng đã đặt.
        $sql = "
            EXEC dbo.sp_SuaDonHang
                @MaDH = ?,
                @DiaChiGiao = ?,
                @PhuongThucTT = ?,
                @PhiShip = ?
        ";

        $this->executeProcedure($sql, [
            $orderId,
            $address,
            $paymentMethod,
            $shippingFee
        ]);
    }

    // ==================================================
    // 6. HỦY ĐƠN HÀNG - sp_HuyDonHang_HoanKho
    // ==================================================

    public function cancelOrder(int $orderId): void
    {
        // Kiểm tra quyền truy cập và trạng thái đơn hàng.
        $this->checkPendingOrder($orderId);

        // SP tự cập nhật trạng thái DA_HUY và hoàn lại tồn kho.
        $sql = "
            EXEC dbo.sp_HuyDonHang_HoanKho
                @MaDH = ?
        ";

        $this->executeProcedure($sql, [$orderId]);
    }

    // ==================================================
    // 7. CẬP NHẬT TRẠNG THÁI ĐƠN HÀNG
    // sp_CapNhatTrangThaiDonHang
    // ==================================================

    public function updateStatus(
        int $orderId,
        string $newStatus,
        ?string $trackingNumber = null
    ): void {

        // Chỉ Admin và Sales được cập nhật trạng thái giao hàng.
        if (!in_array($this->role, ['ADMIN', 'SALES'], true)) {

            throw new InvalidArgumentException(
                'Bạn không có quyền cập nhật trạng thái đơn hàng.'
            );
        }

        $this->checkId($orderId, 'Mã đơn hàng không hợp lệ.');

        // Các trạng thái được phép cập nhật bằng SP này.
        if (!in_array($newStatus, ['DANG_GIAO', 'DA_GIAO'], true)) {

            throw new InvalidArgumentException(
                'Trạng thái đơn hàng không hợp lệ.'
            );
        }

        // Chuẩn hóa mã vận đơn.
        if ($trackingNumber !== null) {
            $trackingNumber = trim($trackingNumber);

            if ($trackingNumber === '') {
                $trackingNumber = null;
            }
        }

        if ($trackingNumber !== null
            && strlen($trackingNumber) > 50) {

            throw new InvalidArgumentException(
                'Mã vận đơn không được vượt quá 50 byte.'
            );
        }

        // SP kiểm tra thứ tự chuyển trạng thái:
        // CHO_XAC_NHAN -> DANG_GIAO -> DA_GIAO.
        $sql = "
            EXEC dbo.sp_CapNhatTrangThaiDonHang
                @MaDH = ?,
                @TrangThaiMoi = ?,
                @MaVanDon = ?
        ";

        $this->executeProcedure($sql, [
            $orderId,
            $newStatus,
            $trackingNumber
        ]);
    }

    // ==================================================
    // 8. CÂU TRUY VẤN THÔNG TIN CHUNG CỦA ĐƠN HÀNG
    // ==================================================

    private function orderSelect(): string
    {
        $sql = "
            SELECT
                dh.MaDH,
                dh.MaKH,
                dh.NgayDat,
                dh.DiaChiGiao,
                dh.PhuongThucTT,
                dh.PhiShip,
                dh.MaVanDon,
                dh.TongTien,
                dh.TrangThai,
                kh.HoTen AS TenKH,
                kh.SoDienThoai
        ";

        // Theo file 06_security_roles.sql,
        // Member không có quyền SELECT cột MaNV_XuLy.
        if ($this->role !== 'MEMBER') {
            $sql .= ", dh.MaNV_XuLy";
        }

        $sql .= "
            FROM dbo.DonHangOnline AS dh
            INNER JOIN dbo.KhachHang AS kh
                ON kh.MaKH = dh.MaKH
        ";

        return $sql;
    }

    // ==================================================
    // 9. KIỂM TRA ĐƠN HÀNG ĐANG CHỜ XÁC NHẬN
    // ==================================================

    private function checkPendingOrder(int $orderId): void
    {
        // getOrderById() đã kiểm tra quyền sở hữu của Member.
        $order = $this->getOrderById($orderId);

        if ($order === null) {

            throw new InvalidArgumentException(
                'Không tìm thấy đơn hàng hoặc không có quyền truy cập.'
            );
        }

        // Sử dụng phương thức isPending() của Model Order.
        if (!$order->isPending()) {

            throw new InvalidArgumentException(
                'Chỉ được sửa hoặc hủy đơn hàng đang chờ xác nhận.'
            );
        }

        // Stored Procedure sẽ kiểm tra lại trạng thái
        // bên trong Transaction trước khi thay đổi dữ liệu.
    }

    // ==================================================
    // 10. KIỂM TRA MÃ VÀ SỐ LƯỢNG
    // ==================================================

    private function checkId(
        int $value,
        string $message
    ): void {

        // Giới hạn kiểu INT của SQL Server.
        if ($value <= 0 || $value > 2147483647) {
            throw new InvalidArgumentException($message);
        }
    }

    // ==================================================
    // 11. KIỂM TRA THÔNG TIN GIAO HÀNG VÀ THANH TOÁN
    // ==================================================

    private function checkDelivery(
        string $address,
        string $paymentMethod,
        string $shippingFee
    ): void {

        // DiaChiGiao có kiểu NVARCHAR(250).
        if (!preg_match('/^.{1,250}$/usD', $address)) {

            throw new InvalidArgumentException(
                'Địa chỉ giao hàng phải có từ 1 đến 250 ký tự.'
            );
        }

        // Phương thức thanh toán theo CHECK CONSTRAINT trong CSDL.
        if (!in_array(
            $paymentMethod,
            ['COD', 'CHUYEN_KHOAN'],
            true
        )) {

            throw new InvalidArgumentException(
                'Phương thức thanh toán không hợp lệ.'
            );
        }

        // PhiShip có kiểu DECIMAL(18,2) và không được âm.
        // Truyền tiền dưới dạng chuỗi để giữ độ chính xác.
        // Phí vận chuyển phải do backend xác định.
        if (!preg_match(
            '/^[0-9]{1,16}(?:\.[0-9]{1,2})?$/D',
            $shippingFee
        )) {

            throw new InvalidArgumentException(
                'Phí vận chuyển không hợp lệ.'
            );
        }
    }

    // ==================================================
    // 12. THỰC THI STORED PROCEDURE
    // ==================================================

    private function executeProcedure(
        string $sql,
        array $params
    ): void {

        $stmt = $this->db->prepare($sql);

        try {
            $stmt->execute($params);

            // Đọc hết các tập kết quả để nhận đầy đủ lỗi từ SQL Server.
            while ($stmt->nextRowset()) {
                // Không cần sử dụng dữ liệu trả về.
            }

        } finally {
            $stmt->closeCursor();
        }

        // Không gọi beginTransaction() tại PHP
        // vì các Stored Procedure trong file 04_sp_transactions.sql
        // đã tự thực hiện BEGIN TRAN, COMMIT và ROLLBACK.
    }
}
