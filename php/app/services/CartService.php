<?php

require_once __DIR__ . '/../libs/Session.php';
require_once __DIR__ . '/ProductService.php';

// Service quản lý giỏ hàng bằng PHP Session.
// Session chỉ lưu mã biến thể và số lượng, không lưu giá bán.
class CartService
{
    private string $role;
    private ?ProductService $productService = null;

    public function __construct(string $role = 'GUEST')
    {
        Session::start();

        // Chỉ Guest và Member được sử dụng giỏ hàng.
        if (!in_array($role, ['GUEST', 'MEMBER'], true)
            || $role !== Session::getRole()) {

            throw new InvalidArgumentException(
                'Bạn không có quyền sử dụng giỏ hàng.'
            );
        }

        $this->role = $role;

        // Khởi tạo giỏ hàng nếu chưa tồn tại.
        // Cấu trúc: $_SESSION['cart'][MaBienThe] = SoLuong.
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        // Loại bỏ dữ liệu Session không hợp lệ.
        foreach ($_SESSION['cart'] as $variantId => $quantity) {
            if (!is_int($variantId) || $variantId <= 0
                || $variantId > 2147483647
                || !is_int($quantity) || $quantity <= 0
                || $quantity > 2147483647) {

                unset($_SESSION['cart'][$variantId]);
            }
        }
    }

    // ==================================================
    // 1. LẤY SỐ LƯỢNG CỦA MỘT BIẾN THỂ TRONG GIỎ
    // ==================================================

    public function getQuantity(int $variantId): int
    {
        return $_SESSION['cart'][$variantId] ?? 0;
    }

    // ==================================================
    // 2. THÊM SẢN PHẨM VÀO GIỎ HÀNG
    // ==================================================

    public function add(int $variantId, int $quantity): void
    {
        $currentQuantity = $this->getQuantity($variantId);

        if ($quantity <= 0
            || $quantity > 2147483647 - $currentQuantity) {

            throw new InvalidArgumentException(
                'Số lượng thêm vào không hợp lệ.'
            );
        }

        // Nếu biến thể đã có trong giỏ thì cộng dồn số lượng.
        $newQuantity = $currentQuantity + $quantity;

        // Kiểm tra biến thể, giá bán và tổng số lượng sau khi cộng.
        $this->validateItem($variantId, $newQuantity);

        $_SESSION['cart'][$variantId] = $newQuantity;
    }

    // ==================================================
    // 3. CẬP NHẬT SỐ LƯỢNG SẢN PHẨM
    // ==================================================

    public function update(int $variantId, int $quantity): void
    {
        if (!isset($_SESSION['cart'][$variantId])) {
            throw new InvalidArgumentException(
                'Sản phẩm không có trong giỏ hàng.'
            );
        }

        // Kiểm tra số lượng mới trước khi cập nhật.
        $this->validateItem($variantId, $quantity);

        $_SESSION['cart'][$variantId] = $quantity;
    }

    // ==================================================
    // 4. XÓA MỘT BIẾN THỂ KHỎI GIỎ HÀNG
    // ==================================================

    public function remove(int $variantId): void
    {
        unset($_SESSION['cart'][$variantId]);
    }

    // ==================================================
    // 5. XÓA TOÀN BỘ GIỎ HÀNG
    // ==================================================

    public function clear(): void
    {
        $_SESSION['cart'] = [];
    }

    // ==================================================
    // 6. LẤY DANH SÁCH SẢN PHẨM TRONG GIỎ HÀNG
    // ==================================================

    public function getItems(): array
    {
        $items = [];

        foreach ($_SESSION['cart'] as $variantId => $quantity) {

            // Lấy thông tin mới nhất từ CSDL thông qua ProductService.
            $variant = $this->getProductService()
                ->getVariantById($variantId);

            $message = '';

            // Kiểm tra biến thể còn được mở bán hay không.
            if ($variant === null) {

                // Giữ lại biến thể để người dùng có thể chủ động xóa.
                $variant = new ProductVariant([
                    'MaBienThe' => $variantId,
                    'TenSP'     => 'Biến thể #' . $variantId,
                    'SoLuongTon' => 0
                ]);

                $message = 'Sản phẩm không còn được mở bán.';

            } elseif ($variant->GiaBanHienThi === null
                || (float)$variant->GiaBanHienThi < 0) {

                $message = 'Giá bán sản phẩm không hợp lệ.';

            } elseif (!$variant->hasEnoughStock($quantity)) {

                $message = 'Không đủ tồn kho. Vui lòng giảm số lượng.';
            }

            // Chuyển các thuộc tính public của ProductVariant thành mảng
            // để bổ sung số lượng mua và thành tiền.
            $item = get_object_vars($variant);

            $item['SoLuong'] = $quantity;
            $item['HopLe'] = ($message === '');
            $item['ThongBao'] = $message;

            // Thành tiền chỉ dùng để hiển thị trên giỏ hàng.
            // Giá trị chính thức của đơn hàng được tính trong SQL Server.
            $item['ThanhTien'] = $item['HopLe']
                ? round((float)$variant->GiaBanHienThi * $quantity, 2)
                : null;

            $items[] = $item;
        }

        return $items;
    }

    // ==================================================
    // 7. TỔNG HỢP GIỎ HÀNG
    // ==================================================

    public function getSummary(): array
    {
        $items = $this->getItems();

        $totalQuantity = 0;
        $subtotal = 0.0;
        $hasInvalidItems = false;

        foreach ($items as $item) {

            // Tính tổng số lượng sản phẩm trong giỏ.
            $totalQuantity += $item['SoLuong'];

            // Chỉ tính tiền đối với các biến thể hợp lệ.
            if ($item['HopLe']) {
                $subtotal += $item['ThanhTien'];
            } else {
                $hasInvalidItems = true;
            }
        }

        return [
            'items'           => $items,
            'totalQuantity'   => $totalQuantity,
            'subtotal'        => round($subtotal, 2),
            'hasInvalidItems' => $hasInvalidItems
        ];
    }

    // ==================================================
    // 8. KIỂM TRA BIẾN THỂ, GIÁ BÁN VÀ TỒN KHO
    // ==================================================

    private function validateItem(
        int $variantId,
        int $quantity
    ): void {
        // Kiểm tra dữ liệu đầu vào theo giới hạn kiểu INT của SQL Server.
        if ($variantId <= 0 || $variantId > 2147483647
            || $quantity <= 0 || $quantity > 2147483647) {

            throw new InvalidArgumentException(
                'Mã biến thể hoặc số lượng không hợp lệ.'
            );
        }

        // Lấy đối tượng ProductVariant từ ProductService.
        $variant = $this->getProductService()
            ->getVariantById($variantId);

        // Kiểm tra biến thể có tồn tại và còn được mở bán.
        if ($variant === null) {
            throw new InvalidArgumentException(
                'Sản phẩm không còn được mở bán.'
            );
        }

        // Kiểm tra giá bán.
        if ($variant->GiaBanHienThi === null
            || (float)$variant->GiaBanHienThi < 0) {

            throw new InvalidArgumentException(
                'Giá bán sản phẩm không hợp lệ.'
            );
        }

        // Kiểm tra tồn kho thông qua ProductVariant.
        if (!$variant->hasEnoughStock($quantity)) {
            throw new InvalidArgumentException(
                'Số lượng vượt quá tồn kho hiện tại.'
            );
        }

        // Không trừ tồn kho khi thêm sản phẩm vào giỏ hàng.
        // Stored Procedure sp_TaoDonHangOnline sẽ kiểm tra
        // và trừ tồn kho khi tạo đơn hàng chính thức.
    }

    // ==================================================
    // 9. KHỞI TẠO PRODUCT SERVICE KHI CẦN TRUY VẤN
    // ==================================================

    private function getProductService(): ProductService
    {
        // Chỉ kết nối CSDL khi thực sự cần truy vấn sản phẩm.
        // Giỏ hàng rỗng hoặc thao tác xóa không cần kết nối SQL Server.
        if ($this->productService === null) {
            $this->productService = new ProductService($this->role);
        }

        return $this->productService;
    }
}
