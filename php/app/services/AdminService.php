<?php

require_once __DIR__ . '/../libs/DbConnection.php';
require_once __DIR__ . '/../libs/Session.php';

require_once __DIR__ . '/../models/Employee.php';
require_once __DIR__ . '/../models/Customer.php';
require_once __DIR__ . '/../models/Product.php';

// Service quản lý dữ liệu dành riêng cho Admin.
class AdminService
{
    private PDO $db;
    private int $adminId;

    public function __construct(string $role = 'ADMIN')
    {
        // Chỉ Admin được sử dụng Service này.
        if ($role !== 'ADMIN' || !Session::hasRole('ADMIN')) {

            throw new InvalidArgumentException(
                'Bạn không có quyền quản trị hệ thống.'
            );
        }

        // Lấy mã Admin đang đăng nhập từ Session.
        $this->adminId = (int)Session::getEmployeeId();

        // Kết nối CSDL bằng SQL Login của Admin.
        $this->db = DbConnection::connect('ADMIN');
    }

    // ==================================================
    // I. QUẢN LÝ NHÂN VIÊN VÀ VAI TRÒ
    // ==================================================

    // 1. Lấy danh sách vai trò nhân viên.
    public function getRoles(): array
    {
        $sql = "
            SELECT MaVaiTro, MaCode, TenVaiTro
            FROM dbo.VaiTro
            WHERE MaCode IN ('ADMIN', 'SALES', 'WAREHOUSE')
            ORDER BY MaVaiTro
        ";

        return $this->fetchModels($sql, [], Role::class);
    }

    // 2. Lấy danh sách nhân viên và tìm kiếm.
    public function getEmployees(string $keyword = ''): array
    {
        $search = $this->likeKeyword($keyword);

        // Admin không có quyền SELECT cột MatKhauHash.
        $sql = "
            SELECT
                nd.MaND,
                nd.TenDangNhap,
                nd.HoTen,
                nd.LuongCoBan,
                nd.MaVaiTro,
                nd.SqlLoginName,
                nd.TrangThai,
                vt.MaCode,
                vt.TenVaiTro

            FROM dbo.NguoiDung AS nd

            INNER JOIN dbo.VaiTro AS vt
                ON nd.MaVaiTro = vt.MaVaiTro

            WHERE nd.TenDangNhap LIKE ?
               OR nd.HoTen LIKE ?

            ORDER BY nd.MaND DESC
        ";

        return $this->fetchModels(
            $sql,
            [$search, $search],
            Employee::class
        );
    }

    // 3. Lấy thông tin nhân viên theo mã.
    public function getEmployeeById(int $employeeId): ?Employee
    {
        $this->checkId($employeeId);

        $sql = "
            SELECT
                nd.MaND,
                nd.TenDangNhap,
                nd.HoTen,
                nd.LuongCoBan,
                nd.MaVaiTro,
                nd.SqlLoginName,
                nd.TrangThai,
                vt.MaCode,
                vt.TenVaiTro

            FROM dbo.NguoiDung AS nd

            INNER JOIN dbo.VaiTro AS vt
                ON nd.MaVaiTro = vt.MaVaiTro

            WHERE nd.MaND = ?
        ";

        $row = $this->fetchOne($sql, [$employeeId]);

        return $row !== null ? new Employee($row) : null;
    }

    // 4. Thêm nhân viên.
    public function createEmployee(
        string $username,
        string $password,
        string $fullName,
        string $salary,
        int $roleId,
        int $status = 1
    ): bool {

        // Kiểm tra dữ liệu nhân viên.
        $username = $this->validateUsername($username);

        $fullName = $this->requiredText(
            $fullName, 120, 'Họ tên'
        );

        $salary = $this->decimal($salary, 'Lương cơ bản');

        $this->checkStatus($status);

        // Xác định SQL Login tương ứng với vai trò.
        $loginName = $this->getSqlLoginName($roleId);

        // Băm mật khẩu bằng BCrypt giống AuthService.
        $hash = $this->hashPassword($password);

        // Chỉ tạo tài khoản website, không tạo thêm SQL Login.
        $sql = "
            INSERT INTO dbo.NguoiDung (
                TenDangNhap,
                MatKhauHash,
                HoTen,
                LuongCoBan,
                MaVaiTro,
                SqlLoginName,
                TrangThai
            )
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ";

        return $this->write($sql, [
            $username,
            $hash,
            $fullName,
            $salary,
            $roleId,
            $loginName,
            $status
        ]);
    }

    // 5. Cập nhật thông tin nhân viên.
    public function updateEmployee(
        int $employeeId,
        string $username,
        string $fullName,
        string $salary,
        int $roleId,
        int $status,
        string $password = ''
    ): bool {

        $this->checkId($employeeId);

        $username = $this->validateUsername($username);

        $fullName = $this->requiredText(
            $fullName, 120, 'Họ tên'
        );

        $salary = $this->decimal($salary, 'Lương cơ bản');

        $loginName = $this->getSqlLoginName($roleId);

        $this->checkStatus($status);

        // Không cho Admin tự khóa hoặc tự hạ quyền tài khoản.
        // Mã Admin hiện tại đã được lấy từ Session.
        if ($employeeId === $this->adminId
            && ($status !== 1 || $loginName !== 'login_admin')) {

            throw new InvalidArgumentException(
                'Không thể tự khóa tài khoản hoặc tự bỏ quyền Admin.'
            );
        }

        $sql = "
            UPDATE dbo.NguoiDung
            SET
                TenDangNhap = ?,
                HoTen = ?,
                LuongCoBan = ?,
                MaVaiTro = ?,
                SqlLoginName = ?,
                TrangThai = ?
        ";

        $params = [
            $username,
            $fullName,
            $salary,
            $roleId,
            $loginName,
            $status
        ];

        // Để trống mật khẩu nếu không muốn thay đổi.
        if ($password !== '') {

            $sql .= ", MatKhauHash = ?";

            $params[] = $this->hashPassword($password);
        }

        $sql .= " WHERE MaND = ?";

        $params[] = $employeeId;

        return $this->write($sql, $params);
    }

    // ==================================================
    // II. TRA CỨU KHÁCH HÀNG
    // ==================================================

    // 6. Lấy danh sách khách hàng và tìm kiếm.
    public function getCustomers(string $keyword = ''): array
    {
        $search = $this->likeKeyword($keyword);

        // Theo 06_security_roles.sql, Admin chỉ được đọc
        // MaKH, HoTen, SoDienThoai và DiaChiMacDinh.
        $sql = "
            SELECT
                MaKH,
                HoTen,
                SoDienThoai,
                DiaChiMacDinh

            FROM dbo.KhachHang

            WHERE HoTen LIKE ?
               OR SoDienThoai LIKE ?

            ORDER BY MaKH DESC
        ";

        return $this->fetchModels(
            $sql,
            [$search, $search],
            Customer::class
        );
    }

    // 7. Lấy chi tiết khách hàng.
    public function getCustomerById(int $customerId): ?Customer
    {
        $this->checkId($customerId);

        $sql = "
            SELECT
                MaKH,
                HoTen,
                SoDienThoai,
                DiaChiMacDinh

            FROM dbo.KhachHang

            WHERE MaKH = ?
        ";

        $row = $this->fetchOne($sql, [$customerId]);

        return $row !== null ? new Customer($row) : null;
    }

    // ==================================================
    // III. QUẢN LÝ DANH MỤC
    // ==================================================

    // 8. Lấy danh sách danh mục.
    public function getCategories(string $keyword = ''): array
    {
        $search = $this->likeKeyword($keyword);

        // Admin xem cả danh mục đang hoạt động và ngừng hoạt động.
        $sql = "
            SELECT MaDM, TenDM, TrangThai

            FROM dbo.DanhMuc

            WHERE TenDM LIKE ?

            ORDER BY MaDM DESC
        ";

        return $this->fetchModels(
            $sql,
            [$search],
            Category::class
        );
    }

    // 9. Lấy danh mục theo mã.
    public function getCategoryById(int $categoryId): ?Category
    {
        $this->checkId($categoryId);

        $sql = "
            SELECT MaDM, TenDM, TrangThai
            FROM dbo.DanhMuc
            WHERE MaDM = ?
        ";

        $row = $this->fetchOne($sql, [$categoryId]);

        return $row !== null ? new Category($row) : null;
    }

    // 10. Thêm danh mục.
    public function createCategory(
        string $name,
        int $status = 1
    ): bool {

        $name = $this->requiredText(
            $name, 120, 'Tên danh mục'
        );

        $this->checkStatus($status);

        $sql = "
            INSERT INTO dbo.DanhMuc (TenDM, TrangThai)
            VALUES (?, ?)
        ";

        return $this->write($sql, [
            $name,
            $status
        ]);
    }

    // 11. Cập nhật danh mục.
    public function updateCategory(
        int $categoryId,
        string $name,
        int $status
    ): bool {

        $this->checkId($categoryId);

        $name = $this->requiredText(
            $name, 120, 'Tên danh mục'
        );

        $this->checkStatus($status);

        // TrangThai = 0 để ngừng hoạt động, không xóa vật lý.
        $sql = "
            UPDATE dbo.DanhMuc
            SET TenDM = ?, TrangThai = ?
            WHERE MaDM = ?
        ";

        return $this->write($sql, [
            $name,
            $status,
            $categoryId
        ]);
    }

    // ==================================================
    // IV. QUẢN LÝ SẢN PHẨM
    // ==================================================

    // 12. Lấy danh sách sản phẩm, tìm kiếm và lọc danh mục.
    public function getProducts(
        string $keyword = '',
        ?int $categoryId = null
    ): array {

        $search = $this->likeKeyword($keyword);

        // Khác ProductService, Admin được xem giá vốn
        // và các sản phẩm đã ngừng hoạt động.
        $sql = "
            SELECT
                sp.MaSP,
                sp.MaDM,
                dm.TenDM,
                sp.MaSKU,
                sp.TenSP,
                sp.GiaVon,
                sp.GiaBan,
                sp.TrangThai

            FROM dbo.SanPham AS sp

            INNER JOIN dbo.DanhMuc AS dm
                ON sp.MaDM = dm.MaDM

            WHERE (
                sp.TenSP LIKE ?
                OR sp.MaSKU LIKE ?
            )
        ";

        $params = [$search, $search];

        // Lọc theo danh mục.
        if ($categoryId !== null) {

            $this->checkId($categoryId);

            $sql .= " AND sp.MaDM = ?";

            $params[] = $categoryId;
        }

        $sql .= " ORDER BY sp.MaSP DESC";

        return $this->fetchModels(
            $sql,
            $params,
            Product::class
        );
    }

    // 13. Lấy chi tiết sản phẩm.
    public function getProductById(int $productId): ?Product
    {
        $this->checkId($productId);

        $sql = "
            SELECT
                sp.MaSP,
                sp.MaDM,
                dm.TenDM,
                sp.MaSKU,
                sp.TenSP,
                sp.GiaVon,
                sp.GiaBan,
                sp.TrangThai

            FROM dbo.SanPham AS sp

            INNER JOIN dbo.DanhMuc AS dm
                ON sp.MaDM = dm.MaDM

            WHERE sp.MaSP = ?
        ";

        $row = $this->fetchOne($sql, [$productId]);

        return $row !== null ? new Product($row) : null;
    }

    // 14. Thêm sản phẩm.
    public function createProduct(
        int $categoryId,
        string $sku,
        string $name,
        string $costPrice,
        string $salePrice,
        int $status = 1
    ): bool {

        $this->checkId($categoryId);

        $sku = $this->validateSku($sku, 40);

        $name = $this->requiredText(
            $name, 180, 'Tên sản phẩm'
        );

        $costPrice = $this->decimal($costPrice, 'Giá vốn');

        $salePrice = $this->decimal($salePrice, 'Giá bán');

        $this->checkStatus($status);

        $sql = "
            INSERT INTO dbo.SanPham (
                MaDM,
                MaSKU,
                TenSP,
                GiaVon,
                GiaBan,
                TrangThai
            )
            VALUES (?, ?, ?, ?, ?, ?)
        ";

        return $this->write($sql, [
            $categoryId,
            $sku,
            $name,
            $costPrice,
            $salePrice,
            $status
        ]);
    }

    // 15. Cập nhật sản phẩm.
    public function updateProduct(
        int $productId,
        int $categoryId,
        string $sku,
        string $name,
        string $costPrice,
        string $salePrice,
        int $status
    ): bool {

        $this->checkId($productId);
        $this->checkId($categoryId);

        $sku = $this->validateSku($sku, 40);

        $name = $this->requiredText(
            $name, 180, 'Tên sản phẩm'
        );

        $costPrice = $this->decimal($costPrice, 'Giá vốn');

        $salePrice = $this->decimal($salePrice, 'Giá bán');

        $this->checkStatus($status);

        // Trigger tự kiểm tra giá và ghi AuditLog khi thay đổi giá.
        $sql = "
            UPDATE dbo.SanPham
            SET
                MaDM = ?,
                MaSKU = ?,
                TenSP = ?,
                GiaVon = ?,
                GiaBan = ?,
                TrangThai = ?

            WHERE MaSP = ?
        ";

        return $this->write($sql, [
            $categoryId,
            $sku,
            $name,
            $costPrice,
            $salePrice,
            $status,
            $productId
        ]);
    }

    // ==================================================
    // V. QUẢN LÝ BIẾN THỂ SẢN PHẨM
    // ==================================================

    // 16. Lấy danh sách biến thể và tìm kiếm.
    public function getVariants(
        string $keyword = '',
        ?int $productId = null
    ): array {

        $search = $this->likeKeyword($keyword);

        // Giá bán biến thể = Giá bán gốc + Chênh lệch giá.
        $sql = "
            SELECT
                bt.MaBienThe,
                bt.MaSP,
                sp.TenSP,
                bt.SKU_BienThe,
                bt.Size,
                bt.MauSac,
                bt.ChenhLechGia,
                bt.SoLuongTon,
                bt.TrangThai,
                sp.GiaBan + bt.ChenhLechGia AS GiaBanHienThi

            FROM dbo.BienTheSanPham AS bt

            INNER JOIN dbo.SanPham AS sp
                ON bt.MaSP = sp.MaSP

            WHERE (
                bt.SKU_BienThe LIKE ?
                OR sp.TenSP LIKE ?
                OR bt.MauSac LIKE ?
                OR bt.Size LIKE ?
            )
        ";

        $params = [
            $search,
            $search,
            $search,
            $search
        ];

        // Lọc theo sản phẩm gốc.
        if ($productId !== null) {

            $this->checkId($productId);

            $sql .= " AND bt.MaSP = ?";

            $params[] = $productId;
        }

        $sql .= " ORDER BY bt.MaBienThe DESC";

        return $this->fetchModels(
            $sql,
            $params,
            ProductVariant::class
        );
    }

    // 17. Lấy thông tin một biến thể.
    public function getVariantById(
        int $variantId
    ): ?ProductVariant {

        $this->checkId($variantId);

        $sql = "
            SELECT
                bt.MaBienThe,
                bt.MaSP,
                sp.TenSP,
                bt.SKU_BienThe,
                bt.Size,
                bt.MauSac,
                bt.ChenhLechGia,
                bt.SoLuongTon,
                bt.TrangThai,
                sp.GiaBan + bt.ChenhLechGia AS GiaBanHienThi

            FROM dbo.BienTheSanPham AS bt

            INNER JOIN dbo.SanPham AS sp
                ON bt.MaSP = sp.MaSP

            WHERE bt.MaBienThe = ?
        ";

        $row = $this->fetchOne($sql, [$variantId]);

        return $row !== null ? new ProductVariant($row) : null;
    }

    // 18. Thêm biến thể sản phẩm.
    public function createVariant(
        int $productId,
        string $sku,
        string $size,
        string $color,
        string $priceDifference,
        int $status = 1
    ): bool {

        $this->checkId($productId);

        $sku = $this->validateSku($sku, 60);

        $size = $this->validateSize($size);

        $color = $this->requiredText(
            $color, 50, 'Màu sắc'
        );

        // Chênh lệch giá được phép âm.
        // Trigger sẽ kiểm tra giá bán cuối cùng không được âm.
        $priceDifference = $this->decimal(
            $priceDifference,
            'Chênh lệch giá',
            true
        );

        $this->checkStatus($status);

        // Không nhập SoLuongTon vì mặc định tồn kho ban đầu bằng 0.
        // Muốn tăng tồn kho phải thực hiện qua WarehouseService.
        $sql = "
            INSERT INTO dbo.BienTheSanPham (
                MaSP,
                SKU_BienThe,
                Size,
                MauSac,
                ChenhLechGia,
                TrangThai
            )
            VALUES (?, ?, ?, ?, ?, ?)
        ";

        return $this->write($sql, [
            $productId,
            $sku,
            $size,
            $color,
            $priceDifference,
            $status
        ]);
    }

    // 19. Cập nhật biến thể sản phẩm.
    public function updateVariant(
        int $variantId,
        string $sku,
        string $size,
        string $color,
        string $priceDifference,
        int $status
    ): bool {

        $this->checkId($variantId);

        $sku = $this->validateSku($sku, 60);

        $size = $this->validateSize($size);

        $color = $this->requiredText(
            $color, 50, 'Màu sắc'
        );

        $priceDifference = $this->decimal(
            $priceDifference,
            'Chênh lệch giá',
            true
        );

        $this->checkStatus($status);

        // Theo 06_security_roles.sql, Admin không được
        // cập nhật trực tiếp MaSP và SoLuongTon của biến thể.
        $sql = "
            UPDATE dbo.BienTheSanPham
            SET
                SKU_BienThe = ?,
                Size = ?,
                MauSac = ?,
                ChenhLechGia = ?,
                TrangThai = ?

            WHERE MaBienThe = ?
        ";

        return $this->write($sql, [
            $sku,
            $size,
            $color,
            $priceDifference,
            $status,
            $variantId
        ]);
    }

    // ==================================================
    // VI. CÁC PHƯƠNG THỨC HỖ TRỢ DÙNG CHUNG
    // ==================================================

    // 20. Truy vấn và chuyển dữ liệu thành danh sách Model.
    private function fetchModels(
        string $sql,
        array $params,
        string $modelClass
    ): array {

        $stmt = $this->db->prepare($sql);

        $stmt->execute($params);

        $models = [];

        foreach ($stmt->fetchAll() as $row) {

            // Ví dụ: new Employee($row), new Product($row).
            $models[] = new $modelClass($row);
        }

        return $models;
    }

    // 21. Truy vấn một bản ghi.
    private function fetchOne(
        string $sql,
        array $params
    ): ?array {

        $stmt = $this->db->prepare($sql);

        $stmt->execute($params);

        $row = $stmt->fetch();

        $stmt->closeCursor();

        return $row ?: null;
    }

    // 22. Thực thi câu lệnh INSERT hoặc UPDATE.
    private function write(
        string $sql,
        array $params
    ): bool {

        try {

            $stmt = $this->db->prepare($sql);

            $stmt->execute($params);

            $affectedRows = $stmt->rowCount();

            // Đọc hết kết quả để nhận lỗi từ SQL Server nếu có.
            while ($stmt->nextRowset()) {
                // Không cần sử dụng dữ liệu trả về.
            }

            $stmt->closeCursor();

            return $affectedRows > 0;

        } catch (PDOException $e) {

            $errorCode = (int)($e->errorInfo[1] ?? 0);

            // Vi phạm UNIQUE hoặc PRIMARY KEY.
            if (in_array($errorCode, [2601, 2627], true)) {

                throw new InvalidArgumentException(
                    'Tên đăng nhập, tên danh mục hoặc mã SKU đã tồn tại.'
                );
            }

            // Vi phạm khóa ngoại hoặc CHECK CONSTRAINT.
            if ($errorCode === 547) {

                throw new InvalidArgumentException(
                    'Dữ liệu không hợp lệ hoặc bản ghi liên quan không tồn tại.'
                );
            }

            // Lỗi do Trigger kiểm tra giá bán biến thể.
            if ($errorCode === 51003) {

                throw new InvalidArgumentException(
                    'Giá bán của biến thể không được âm.'
                );
            }

            // Các lỗi khác chuyển lên Controller để xử lý.
            throw $e;
        }
    }

    // 23. Xử lý từ khóa tìm kiếm.
    private function likeKeyword(string $keyword): string
    {
        $keyword = trim($keyword);

        $keyword = strtr($keyword, [
            '[' => '[[]',
            '%' => '[%]',
            '_' => '[_]'
        ]);

        return '%' . $keyword . '%';
    }

    // 24. Kiểm tra mã bản ghi.
    private function checkId(int $id): void
    {
        if ($id <= 0 || $id > 2147483647) {

            throw new InvalidArgumentException(
                'Mã bản ghi không hợp lệ.'
            );
        }
    }

    // 25. Kiểm tra trạng thái hoạt động.
    private function checkStatus(int $status): void
    {
        // 1: Hoạt động.
        // 0: Ngừng hoạt động hoặc bị khóa.
        if (!in_array($status, [0, 1], true)) {

            throw new InvalidArgumentException(
                'Trạng thái chỉ nhận giá trị 0 hoặc 1.'
            );
        }
    }

    // 26. Kiểm tra dữ liệu văn bản bắt buộc.
    private function requiredText(
        string $value,
        int $maxLength,
        string $label
    ): string {

        $value = trim($value);

        if (!preg_match(
            '/^[^\x00-\x1F\x7F]{1,' . $maxLength . '}$/uD',
            $value
        )) {

            throw new InvalidArgumentException(
                $label . ' phải có từ 1 đến '
                . $maxLength . ' ký tự hợp lệ.'
            );
        }

        return $value;
    }

    // 27. Kiểm tra tên đăng nhập.
    private function validateUsername(
        string $username
    ): string {

        $username = trim($username);

        if (!preg_match(
            '/^[A-Za-z0-9_.-]{3,50}$/D',
            $username
        )) {

            throw new InvalidArgumentException(
                'Tên đăng nhập phải có từ 3 đến 50 ký tự chữ, số, '
                . 'dấu chấm, gạch dưới hoặc gạch ngang.'
            );
        }

        return $username;
    }

    // 28. Kiểm tra mã SKU.
    private function validateSku(
        string $sku,
        int $maxLength
    ): string {

        $sku = trim($sku);

        if (!preg_match(
            '/^[A-Za-z0-9_.-]{1,' . $maxLength . '}$/D',
            $sku
        )) {

            throw new InvalidArgumentException(
                'Mã SKU không hợp lệ hoặc vượt quá '
                . $maxLength . ' ký tự.'
            );
        }

        return $sku;
    }

    // 29. Kiểm tra Size.
    private function validateSize(string $size): string
    {
        $size = trim($size);

        if (!preg_match(
            '/^[A-Za-z0-9 .\/-]{1,20}$/D',
            $size
        )) {

            throw new InvalidArgumentException(
                'Size phải có từ 1 đến 20 ký tự hợp lệ.'
            );
        }

        return $size;
    }

    // 30. Kiểm tra dữ liệu DECIMAL(18,2).
    private function decimal(
        string $value,
        string $label,
        bool $allowNegative = false
    ): string {

        $value = trim($value);

        // Chỉ chênh lệch giá được phép nhập số âm.
        $pattern = $allowNegative
            ? '/^-?[0-9]{1,16}(\.[0-9]{1,2})?$/D'
            : '/^[0-9]{1,16}(\.[0-9]{1,2})?$/D';

        if (!preg_match($pattern, $value)) {

            throw new InvalidArgumentException(
                $label . ' không hợp lệ. '
                . 'Vui lòng nhập số không có dấu phân cách hàng nghìn.'
            );
        }

        // Giữ tiền ở dạng chuỗi để tránh sai số float.
        return $value;
    }

    // 31. Băm mật khẩu nhân viên.
    private function hashPassword(string $password): string
    {
        // Đồng bộ với cách xác thực của AuthService.
        if (strlen($password) < 8
            || strlen($password) > 72
            || strpos($password, "\0") !== false) {

            throw new InvalidArgumentException(
                'Mật khẩu phải có từ 8 đến 72 byte hợp lệ.'
            );
        }

        $hash = password_hash(
            $password,
            PASSWORD_BCRYPT
        );

        if ($hash === false) {

            throw new RuntimeException(
                'Không thể xử lý mật khẩu.'
            );
        }

        return $hash;
    }

    // 32. Xác định SQL Login theo vai trò.
    private function getSqlLoginName(int $roleId): string
    {
        $this->checkId($roleId);

        $sql = "
            SELECT MaCode
            FROM dbo.VaiTro
            WHERE MaVaiTro = ?
        ";

        $role = $this->fetchOne($sql, [$roleId]);

        // Ánh xạ theo các SQL Login đã tạo trong 06_security_roles.sql.
        $loginNames = [
            'ADMIN' => 'login_admin',
            'SALES' => 'login_sales',
            'WAREHOUSE' => 'login_warehouse'
        ];

        if ($role === null
            || !isset($loginNames[$role['MaCode']])) {

            throw new InvalidArgumentException(
                'Vai trò nhân viên không hợp lệ.'
            );
        }

        return $loginNames[$role['MaCode']];
    }
}
