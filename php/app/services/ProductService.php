<?php

require_once __DIR__ . '/../libs/DbConnection.php';
require_once __DIR__ . '/../models/Product.php';

// Service xử lý nghiệp vụ truy vấn danh mục, sản phẩm và biến thể.
class ProductService
{
    private PDO $db;

    public function __construct(string $role = 'GUEST')
    {
        // Vai trò phải được Controller xác định từ Session.
        // AUTH không được sử dụng để truy vấn sản phẩm.
        $allowedRoles = [
            'GUEST',
            'MEMBER',
            'ADMIN',
            'SALES',
            'WAREHOUSE'
        ];

        if (!in_array($role, $allowedRoles, true)) {
            throw new InvalidArgumentException('Vai trò không hợp lệ.');
        }

        $this->db = DbConnection::connect($role);
    }

    // ==================================================
    // 1. LẤY DANH SÁCH DANH MỤC
    // ==================================================

    public function getCategories(): array
    {
        // Chỉ lấy danh mục có sản phẩm và biến thể đang hoạt động.
        $sql = "
            SELECT DISTINCT MaDM, TenDM
            FROM dbo.vw_SanPham_CongKhai
            ORDER BY TenDM
        ";

        $stmt = $this->db->query($sql);

        $categories = [];

        foreach ($stmt->fetchAll() as $row) {
            $categories[] = new Category($row);
        }

        return $categories;
    }

    // ==================================================
    // 2. LẤY DANH SÁCH SẢN PHẨM
    // ==================================================

    public function getProducts(
        string $keyword = '',
        ?int $categoryId = null
    ): array {
        if ($categoryId !== null && $categoryId <= 0) {
            return [];
        }

        // Tổng hợp giá bán và tồn kho từ các biến thể.
        // GROUP BY giúp mỗi sản phẩm chỉ xuất hiện một lần.
        $sql = "
            SELECT
                MaSP,
                MaDM,
                MaSKU,
                TenSP,
                TenDM,
                MIN(GiaBanHienThi) AS GiaThapNhat,
                MAX(GiaBanHienThi) AS GiaCaoNhat,
                SUM(CAST(SoLuongTon AS BIGINT)) AS TongSoLuongTon,
                COUNT(*) AS SoBienThe
            FROM dbo.vw_SanPham_CongKhai
            WHERE 1 = 1
        ";

        $params = [];

        // Tìm kiếm công khai chỉ theo tên sản phẩm.
        $keyword = trim($keyword);

        if ($keyword !== '') {
            // Xử lý các ký tự đặc biệt trong LIKE của SQL Server.
            $keyword = strtr($keyword, [
                '[' => '[[]',
                '%' => '[%]',
                '_' => '[_]'
            ]);

            $sql .= " AND TenSP LIKE ?";

            $params[] = '%' . $keyword . '%';
        }

        // Lọc theo danh mục nếu người dùng có lựa chọn.
        if ($categoryId !== null) {
            $sql .= " AND MaDM = ?";
            $params[] = $categoryId;
        }

        $sql .= "
            GROUP BY MaSP, MaDM, MaSKU, TenSP, TenDM
            ORDER BY MaSP DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $products = [];

        foreach ($stmt->fetchAll() as $row) {
            $products[] = new Product($row);
        }

        return $products;
    }

    // ==================================================
    // 3. LẤY CHI TIẾT SẢN PHẨM THEO MÃ SẢN PHẨM
    // ==================================================

    public function getProductById(int $productId): ?Product
    {
        if ($productId <= 0) {
            return null;
        }

        $sql = "
            SELECT
                MaSP,
                MaDM,
                MaSKU,
                TenSP,
                TenDM,
                MIN(GiaBanHienThi) AS GiaThapNhat,
                MAX(GiaBanHienThi) AS GiaCaoNhat,
                SUM(CAST(SoLuongTon AS BIGINT)) AS TongSoLuongTon,
                COUNT(*) AS SoBienThe
            FROM dbo.vw_SanPham_CongKhai
            WHERE MaSP = ?
            GROUP BY MaSP, MaDM, MaSKU, TenSP, TenDM
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$productId]);

        $row = $stmt->fetch();

        // Không tìm thấy hoặc sản phẩm đã ngừng kinh doanh.
        if (!$row) {
            return null;
        }

        return new Product($row);
    }

    // ==================================================
    // 4. LẤY DANH SÁCH BIẾN THỂ CỦA MỘT SẢN PHẨM
    // ==================================================

    public function getVariantsByProductId(int $productId): array
    {
        if ($productId <= 0) {
            return [];
        }

        // Vẫn lấy biến thể hết hàng để hiển thị trạng thái tồn kho.
        $sql = "
            SELECT
                MaBienThe,
                MaSP,
                SKU_BienThe,
                Size,
                MauSac,
                SoLuongTon,
                GiaBanHienThi
            FROM dbo.vw_SanPham_CongKhai
            WHERE MaSP = ?
            ORDER BY MaBienThe
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$productId]);

        $variants = [];

        foreach ($stmt->fetchAll() as $row) {
            $variants[] = new ProductVariant($row);
        }

        return $variants;
    }

    // ==================================================
    // 5. LẤY CHI TIẾT BIẾN THỂ THEO MÃ BIẾN THỂ
    // ==================================================

    public function getVariantById(int $variantId): ?ProductVariant
    {
        if ($variantId <= 0) {
            return null;
        }

        // Phục vụ chức năng giỏ hàng, đặt hàng và bán hàng.
        $sql = "
            SELECT
                MaBienThe,
                MaSP,
                MaDM,
                MaSKU,
                TenSP,
                TenDM,
                SKU_BienThe,
                Size,
                MauSac,
                SoLuongTon,
                GiaBanHienThi
            FROM dbo.vw_SanPham_CongKhai
            WHERE MaBienThe = ?
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$variantId]);

        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return new ProductVariant($row);
    }
}
