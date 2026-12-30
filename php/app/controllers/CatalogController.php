<?php

require_once __DIR__ . '/../libs/Controller.php';
require_once __DIR__ . '/../libs/Session.php';

// Controller xử lý trang chủ, tìm kiếm và xem chi tiết sản phẩm.
class CatalogController extends Controller
{
    // 0. HIỂN THỊ TRANG CHỦ

    public function home(): void
    {
        $keyword = $_GET['keyword'] ?? '';
        $categories = [];
        $products = [];
        $error = '';

        if (!is_string($keyword) || !preg_match('/^.{0,180}$/usD', trim($keyword))) {
            $keyword = '';
            $error = 'Từ khóa tìm kiếm không hợp lệ.';
            http_response_code(400);
        } else {
            $keyword = trim($keyword);
            try {
                $productService = $this->service('ProductService', Session::getRole());
                $categories = $productService->getCategories();
                $products = $productService->getProducts($keyword);
                if ($keyword === '') {
                    $products = array_slice($products, 0, 12);
                }
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $error = 'Hiện tại chưa thể tải danh sách sản phẩm.';
            }
        }

        $this->view('home/index', [
            'title' => 'Trang chủ | SportShop Online',
            'categories' => $categories,
            'products' => $products,
            'keyword' => $keyword,
            'error' => $error
        ], 'main');
    }

    // ==================================================
    // 1. HIỂN THỊ DANH SÁCH SẢN PHẨM
    // ==================================================

    public function index(): void
    {
        // Nhận từ khóa tìm kiếm và mã danh mục từ URL.
        $keyword = $_GET['keyword'] ?? '';
        $rawCategoryId = $_GET['category_id'] ?? '';

        $categoryId = null;
        $error = '';

        $categories = [];
        $products = [];

        // Kiểm tra từ khóa tìm kiếm, tối đa 180 ký tự.
        if (!is_string($keyword)
            || !preg_match('/^.{0,180}$/usD', trim($keyword))) {

            $keyword = '';
            $error = 'Từ khóa tìm kiếm không hợp lệ.';
        } else {
            $keyword = trim($keyword);
        }

        // Kiểm tra mã danh mục.
        // Bỏ trống hoặc bằng 0 nghĩa là chọn tất cả danh mục.
        if ($rawCategoryId !== '' && $rawCategoryId !== '0') {
            $categoryId = filter_var(
                $rawCategoryId,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1,
                        'max_range' => 2147483647
                    ]
                ]
            );

            if ($categoryId === false) {
                $categoryId = null;
                $error = 'Mã danh mục không hợp lệ.';
            }
        }

        // Chỉ truy vấn CSDL khi dữ liệu đầu vào hợp lệ.
        if ($error === '') {

            // Gọi ProductService theo vai trò hiện tại trong Session.
            $productService = $this->service(
                'ProductService',
                Session::getRole()
            );

            // Lấy danh sách đối tượng Category.
            $categories = $productService->getCategories();

            // Lấy danh sách đối tượng Product.
            $products = $productService->getProducts(
                $keyword,
                $categoryId
            );

        } else {
            http_response_code(400);
        }

        // Truyền dữ liệu sang View và sử dụng layout main.php.
        $this->view('catalog/index', [
            'title'      => 'Sản phẩm - SportShop Online',
            'categories' => $categories,
            'products'   => $products,
            'keyword'    => $keyword,
            'categoryId' => $categoryId,
            'error'      => $error
        ], 'main');
    }

    // ==================================================
    // 2. HIỂN THỊ CHI TIẾT SẢN PHẨM
    // ==================================================

    public function detail(): void
    {
        // Ví dụ URL:
        // index.php?controller=catalog&action=detail&id=1

        $productId = filter_var(
            $_GET['id'] ?? '',
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => 2147483647
                ]
            ]
        );

        $product = null;
        $variants = [];
        $error = '';
        $csrfToken = '';

        // Lấy thông tin sản phẩm nếu mã sản phẩm hợp lệ.
        if ($productId !== false) {

            $productService = $this->service(
                'ProductService',
                Session::getRole()
            );

            // Lấy đối tượng Product.
            $product = $productService->getProductById($productId);

            // Lấy danh sách đối tượng ProductVariant.
            if ($product !== null) {
                $variants = $productService
                    ->getVariantsByProductId($productId);
            }
        }

        // Xử lý khi không tìm thấy sản phẩm.
        if ($product === null) {
            http_response_code(404);
            $error = 'Không tìm thấy sản phẩm hoặc sản phẩm đã ngừng kinh doanh.';
        }

        // Chỉ Guest và Member được thêm sản phẩm vào giỏ hàng.
        $canAddToCart = $product !== null
            && !empty($variants)
            && Session::hasRole('GUEST', 'MEMBER');

        // Tạo CSRF Token cho biểu mẫu thêm vào giỏ hàng.
        if ($canAddToCart) {
            $csrfToken = Session::csrfToken();
        }

        // Tiêu đề trang.
        $title = $product !== null
            ? $product->TenSP . ' - SportShop Online'
            : 'Không tìm thấy sản phẩm - SportShop Online';

        // Truyền dữ liệu sang View và sử dụng layout main.php.
        // View truy cập thuộc tính Model bằng -> thay vì ['...'].
        $this->view('catalog/detail', [
            'title'        => $title,
            'product'      => $product,
            'variants'     => $variants,
            'error'        => $error,
            'canAddToCart' => $canAddToCart,
            'csrfToken'    => $csrfToken
        ], 'main');
    }
}
