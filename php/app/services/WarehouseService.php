<?php

require_once __DIR__ . '/../libs/DbConnection.php';
require_once __DIR__ . '/../libs/Session.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/ImportReceipt.php';

// Service xử lý quản lý tồn kho, nhập kho và lịch sử nhập kho.
class WarehouseService
{
    private PDO $db;
    private int $employeeId;

    public function __construct(string $role = 'WAREHOUSE')
    {
        $user = Session::getUser();

        // Chỉ Admin và Warehouse được quản lý kho.
        if ($user === null
            || !in_array($role, ['ADMIN', 'WAREHOUSE'], true)
            || $role !== $user['role']) {

            throw new InvalidArgumentException(
                'Bạn không có quyền quản lý kho.'
            );
        }

        // Mã nhân viên nhập kho lấy từ Session,
        // không nhận trực tiếp từ biểu mẫu.
        $this->employeeId = (int)$user['id'];

        // Kết nối CSDL theo vai trò hiện tại.
        $this->db = DbConnection::connect($role);
    }

    // ==================================================
    // 1. LẤY DANH SÁCH TỒN KHO
    // ==================================================

    public function getInventory(string $keyword = ''): array
    {
        // View nội bộ hiển thị cả sản phẩm hoặc biến thể ngừng hoạt động.
        // Không cấp quyền đọc trực tiếp bảng SanPham cho Warehouse.
        $sql = "
            SELECT MaBienThe, MaSP, SKU_BienThe, Size, MauSac,
                   SoLuongTon, TenSP, TenDM, TrangThai,
                   CoTheNhap, LyDoKhongNhap
            FROM dbo.vw_TonKho_QuanLy
            WHERE 1 = 1
        ";

        $params = [];

        $keyword = trim($keyword);

        // Tìm kiếm theo tên sản phẩm hoặc SKU biến thể.
        if ($keyword !== '') {

            $search = $this->likeKeyword($keyword);

            $sql .= "
                AND (
                    SKU_BienThe LIKE ?
                    OR TenSP LIKE ?
                )
            ";

            $params[] = $search;
            $params[] = $search;
        }

        // Ưu tiên hiển thị các biến thể có tồn kho thấp.
        $sql .= "
            ORDER BY SoLuongTon ASC, MaBienThe ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        // Trả về mảng dữ liệu báo cáo tồn kho vì kết quả
        // có thêm cột tổng hợp CoTheNhap.
        return $stmt->fetchAll();
    }

    // ==================================================
    // 2. LẤY DANH SÁCH BIẾN THỂ ĐƯỢC PHÉP NHẬP KHO
    // ==================================================

    public function getImportVariants(): array
    {
        // Chỉ lấy sản phẩm và biến thể đang hoạt động.
        // Biến thể có tồn kho bằng 0 vẫn được phép nhập thêm.
        $sql = "
            SELECT
                MaBienThe,
                MaSP,
                TenSP,
                TenDM,
                SKU_BienThe,
                Size,
                MauSac,
                SoLuongTon

            FROM dbo.vw_SanPham_CongKhai

            ORDER BY TenSP, MaBienThe
        ";

        $stmt = $this->db->query($sql);

        $variants = [];

        // Chuyển dữ liệu thành các đối tượng ProductVariant.
        foreach ($stmt->fetchAll() as $row) {
            $variants[] = new ProductVariant($row);
        }

        return $variants;
    }

    // ==================================================
    // 3. NHẬP KHO - sp_NhapKho_BienThe
    // ==================================================

    public function importStock(
        string $supplier,
        int $variantId,
        int $quantity,
        string $unitCost
    ): int {

        $supplier = trim($supplier);
        $unitCost = trim($unitCost);

        // Kiểm tra tên nhà cung cấp.
        // NhaCungCap có kiểu NVARCHAR(150).
        if (!preg_match('/^.{1,150}$/usD', $supplier)) {

            throw new InvalidArgumentException(
                'Tên nhà cung cấp phải có từ 1 đến 150 ký tự.'
            );
        }

        // Kiểm tra mã biến thể.
        if (!$this->validId($variantId)) {

            throw new InvalidArgumentException(
                'Mã biến thể không hợp lệ.'
            );
        }

        // Kiểm tra số lượng nhập.
        if (!$this->validId($quantity)) {

            throw new InvalidArgumentException(
                'Số lượng nhập phải là số nguyên dương hợp lệ.'
            );
        }

        // Kiểm tra đơn giá nhập theo DECIMAL(18,2).
        // Đơn giá không âm và tối đa 2 chữ số thập phân.
        if (!preg_match(
            '/^[0-9]{1,16}(?:\.[0-9]{1,2})?$/D',
            $unitCost
        )) {

            throw new InvalidArgumentException(
                'Đơn giá nhập không hợp lệ.'
            );
        }

        // Gọi Stored Procedure nhập kho.
        // SP tự tạo phiếu nhập, chi tiết phiếu nhập,
        // tăng số lượng tồn kho và cập nhật giá vốn.
        $sql = "
            SET NOCOUNT ON;

            DECLARE @NewReceiptId INT;

            EXEC dbo.sp_NhapKho_BienThe
                @MaNV = ?,
                @NhaCungCap = ?,
                @MaBienThe = ?,
                @SoLuong = ?,
                @DonGiaNhap = ?,
                @MaPNOut = @NewReceiptId OUTPUT;

            SELECT @NewReceiptId AS MaPN;
        ";

        $stmt = $this->db->prepare($sql);

        $receiptId = 0;

        try {

            $stmt->execute([
                $this->employeeId,
                $supplier,
                $variantId,
                $quantity,
                $unitCost
            ]);

            // Đọc mã phiếu nhập vừa tạo từ tham số OUTPUT.
            do {
                if ($stmt->columnCount() > 0) {

                    $row = $stmt->fetch();

                    if ($row && isset($row['MaPN'])) {
                        $receiptId = (int)$row['MaPN'];
                    }
                }

            } while ($stmt->nextRowset());

        } finally {

            $stmt->closeCursor();
        }

        // Kiểm tra kết quả trả về từ Stored Procedure.
        if ($receiptId <= 0) {

            throw new RuntimeException(
                'Không nhận được mã phiếu nhập. '
                . 'Vui lòng kiểm tra lịch sử nhập kho trước khi nhập lại.'
            );
        }

        // Trả về mã phiếu nhập vừa tạo.
        return $receiptId;
    }

    // ==================================================
    // 4. LẤY LỊCH SỬ NHẬP KHO
    // ==================================================

    public function getImportHistory(string $keyword = ''): array
    {
        // Không JOIN bảng NguoiDung vì Warehouse
        // không có quyền SELECT trực tiếp bảng này.
        $sql = "
            SELECT
                MaPN,
                MaNV,
                NhaCungCap,
                NgayNhap,
                TongTien

            FROM dbo.PhieuNhap

            WHERE 1 = 1
        ";

        $params = [];

        $keyword = trim($keyword);

        // Tìm kiếm theo mã phiếu nhập hoặc nhà cung cấp.
        if ($keyword !== '') {

            $search = $this->likeKeyword($keyword);

            $sql .= "
                AND (
                    CONVERT(VARCHAR(20), MaPN) LIKE ?
                    OR NhaCungCap LIKE ?
                )
            ";

            $params[] = $search;
            $params[] = $search;
        }

        // Phiếu nhập gần nhất được hiển thị trước.
        $sql .= "
            ORDER BY NgayNhap DESC, MaPN DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $receipts = [];

        // Chuyển từng dòng dữ liệu thành đối tượng ImportReceipt.
        foreach ($stmt->fetchAll() as $row) {
            $receipts[] = new ImportReceipt($row);
        }

        return $receipts;
    }

    // ==================================================
    // 5. LẤY THÔNG TIN PHIẾU NHẬP THEO MÃ PHIẾU
    // ==================================================

    public function getImportById(int $receiptId): ?ImportReceipt
    {
        if (!$this->validId($receiptId)) {
            return null;
        }

        $sql = "
            SELECT
                MaPN,
                MaNV,
                NhaCungCap,
                NgayNhap,
                TongTien

            FROM dbo.PhieuNhap

            WHERE MaPN = ?
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([$receiptId]);

        $row = $stmt->fetch();

        $stmt->closeCursor();

        // Không tìm thấy phiếu nhập.
        if (!$row) {
            return null;
        }

        return new ImportReceipt($row);
    }

    // ==================================================
    // 6. LẤY DANH SÁCH CHI TIẾT PHIẾU NHẬP
    // ==================================================

    public function getImportItems(int $receiptId): array
    {
        if (!$this->validId($receiptId)) {
            return [];
        }

        // Lấy đơn giá nhập đã lưu trong ChiTietPhieuNhap.
        // Không sử dụng giá vốn hiện tại của sản phẩm.
        $sql = "
            SELECT
                ct.MaPN,
                ct.MaBienThe,
                ct.SoLuong,
                ct.DonGiaNhap,
                ct.SoLuong * ct.DonGiaNhap AS ThanhTien,
                bt.MaSP,
                bt.SKU_BienThe,
                bt.Size,
                bt.MauSac,
                COALESCE(
                    v.TenSP,
                    N'Sản phẩm #' + CONVERT(NVARCHAR(20), bt.MaSP)
                ) AS TenSP

            FROM dbo.ChiTietPhieuNhap AS ct

            INNER JOIN dbo.BienTheSanPham AS bt
                ON bt.MaBienThe = ct.MaBienThe

            LEFT JOIN dbo.vw_SanPham_CongKhai AS v
                ON v.MaBienThe = bt.MaBienThe

            WHERE ct.MaPN = ?

            ORDER BY ct.MaBienThe
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([$receiptId]);

        $items = [];

        // Chuyển dữ liệu thành các đối tượng ImportItem.
        foreach ($stmt->fetchAll() as $row) {
            $items[] = new ImportItem($row);
        }

        return $items;
    }

    // ==================================================
    // 7. KIỂM TRA SỐ NGUYÊN DƯƠNG
    // ==================================================

    private function validId(int $value): bool
    {
        // Giới hạn kiểu INT của SQL Server.
        return $value > 0 && $value <= 2147483647;
    }

    // ==================================================
    // 8. XỬ LÝ TỪ KHÓA TÌM KIẾM
    // ==================================================

    private function likeKeyword(string $keyword): string
    {
        // Tránh coi %, _ và [ là ký tự đặc biệt
        // trong toán tử LIKE của SQL Server.
        $keyword = strtr($keyword, [
            '[' => '[[]',
            '%' => '[%]',
            '_' => '[_]'
        ]);

        return '%' . $keyword . '%';
    }
}
