<?php

require_once __DIR__ . '/../libs/Controller.php';
require_once __DIR__ . '/../libs/Session.php';

// Xử lý đăng nhập, đăng ký và đăng xuất khỏi hệ thống.
class AuthController extends Controller
{
    // 1. Đăng nhập tài khoản nhân viên hoặc khách hàng.
    public function login(): void
    {
        // Nếu đã đăng nhập thì chuyển đến trang theo vai trò.
        if (Session::isLoggedIn()) {
            $this->redirectByRole(Session::getRole());
        }

        $error = '';

        // Nhận thông báo sau khi đăng ký thành công.
        $success = $_SESSION['flash_success'] ?? '';
        unset($_SESSION['flash_success']);

        $username = '';
        $accountType = 'member';

        // GET hiển thị biểu mẫu, POST xử lý đăng nhập.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!Session::checkCsrf($_POST['csrf_token'] ?? '')) {
                http_response_code(403);
                $error = 'Yêu cầu không hợp lệ. Vui lòng tải lại trang.';
            } else {
                try {
                    $username = trim($this->input('username'));
                    $password = $this->input('password');
                    $accountType = $this->input('account_type');

                    // Kiểm tra thông tin người dùng nhập.
                    if ($username === '' || $password === '') {
                        throw new InvalidArgumentException(
                            'Vui lòng nhập tên đăng nhập và mật khẩu.'
                        );
                    }

                    if (!in_array($accountType, ['member', 'employee'], true)) {
                        $accountType = 'member';

                        throw new InvalidArgumentException(
                            'Loại tài khoản không hợp lệ.'
                        );
                    }

                    // Gọi Service xác thực bằng SQL Login kỹ thuật AUTH.
                    $authService = $this->service('AuthService', 'AUTH');

                    if ($accountType === 'employee') {
                        $user = $authService->loginEmployee(
                            $username,
                            $password
                        );
                    } else {
                        $user = $authService->loginMember(
                            $username,
                            $password
                        );
                    }

                    if ($user === null) {
                        $error = 'Tên đăng nhập hoặc mật khẩu không chính xác, '
                               . 'hoặc tài khoản đã bị khóa.';
                    } else {
                        // Vai trò lấy từ kết quả xác thực, không lấy từ form.
                        Session::login(
                            $user['role'],
                            $user['id'],
                            $user['username']
                        );

                        // Tạo CSRF Token cho phiên đăng nhập mới.
                        Session::csrfToken();

                        // Điều hướng theo vai trò người dùng.
                        $this->redirectByRole($user['role']);
                    }

                } catch (InvalidArgumentException $e) {
                    $error = $e->getMessage();

                } catch (PDOException $e) {
                    // Ghi lỗi SQL phía máy chủ.
                    error_log($e->getMessage());

                    $error = 'Không thể đăng nhập. Vui lòng thử lại sau.';
                }
            }
        }

        // Truyền dữ liệu sang View đăng nhập.
        $this->view('auth/login', [
            'title' => 'Đăng nhập | SportShop Online',
            'username' => $username,
            'accountType' => $accountType,
            'error' => $error,
            'success' => $success,
            'csrfToken' => Session::csrfToken()
        ], 'auth');
    }

    // 2. Đăng ký tài khoản khách hàng thành viên.
    public function register(): void
    {
        // Không đăng ký khi đang đăng nhập.
        if (Session::isLoggedIn()) {
            $this->redirectByRole(Session::getRole());
        }

        $error = '';

        // Dữ liệu biểu mẫu, không lưu mật khẩu.
        $form = [
            'username' => '',
            'full_name' => '',
            'phone' => '',
            'address' => ''
        ];

        // GET hiển thị biểu mẫu, POST xử lý đăng ký.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!Session::checkCsrf($_POST['csrf_token'] ?? '')) {
                http_response_code(403);
                $error = 'Yêu cầu không hợp lệ. Vui lòng tải lại trang.';
            } else {
                try {
                    // Đọc dữ liệu người dùng nhập vào.
                    foreach ($form as $key => $value) {
                        $form[$key] = trim($this->input($key));
                    }

                    $password = $this->input('password');
                    $confirmPassword = $this->input('confirm_password');

                    // Kiểm tra mật khẩu xác nhận.
                    if ($password !== $confirmPassword) {
                        throw new InvalidArgumentException(
                            'Mật khẩu xác nhận không khớp.'
                        );
                    }

                    // Gọi AuthService xử lý đăng ký thành viên.
                    $authService = $this->service('AuthService', 'AUTH');

                    $created = $authService->registerMember(
                        $form['username'],
                        $password,
                        $form['full_name'],
                        $form['phone'],
                        $form['address']
                    );

                    if ($created) {
                        // Lưu thông báo và chuyển về trang đăng nhập.
                        $_SESSION['flash_success'] =
                            'Đăng ký thành công. Vui lòng đăng nhập.';

                        $this->redirect('auth', 'login');
                    } else {
                        $error = 'Tên đăng nhập đã tồn tại.';
                    }

                } catch (InvalidArgumentException $e) {
                    $error = $e->getMessage();

                } catch (PDOException $e) {
                    error_log($e->getMessage());

                    $error = 'Không thể đăng ký. Vui lòng thử lại sau.';
                }
            }
        }

        // Truyền dữ liệu sang View đăng ký.
        $this->view('auth/register', [
            'title' => 'Đăng ký | SportShop Online',
            'form' => $form,
            'error' => $error,
            'csrfToken' => Session::csrfToken()
        ], 'auth');
    }

    // 3. Đăng xuất khỏi hệ thống.
    public function logout(): void
    {
        // Chỉ chấp nhận yêu cầu POST.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Allow: POST');
            http_response_code(405);

            echo 'Phương thức truy cập không được phép.';
            return;
        }

        // Nếu chưa đăng nhập thì chuyển về trang chủ.
        if (!Session::isLoggedIn()) {
            $this->redirect('home', 'index');
        }

        // Kiểm tra CSRF Token.
        if (!Session::checkCsrf($_POST['csrf_token'] ?? '')) {
            http_response_code(403);

            echo 'Yêu cầu đăng xuất không hợp lệ.';
            return;
        }

        // Xóa Session đăng nhập.
        Session::logout();

        // Chuyển về trang chủ.
        $this->redirect('home', 'index');
    }

    // 4. Điều hướng người dùng theo vai trò sau khi đăng nhập.
    private function redirectByRole(string $role): void
    {
        switch ($role) {
            case 'ADMIN':
                $this->redirect('dashboard', 'index');
                break;

            case 'SALES':
                $this->redirect('order', 'manage');
                break;

            case 'WAREHOUSE':
                $this->redirect('warehouse', 'inventory');
                break;

            case 'MEMBER':
                if (!empty($_SESSION['buy_now'])) {
                    header('Location: index.php?controller=order&action=checkout&source=direct', true, 303);
                    exit;
                }
                if (!empty($_SESSION['return_to_cart'])) {
                    $selected = $_SESSION['checkout_after_login'] ?? [];
                    unset($_SESSION['return_to_cart'], $_SESSION['checkout_after_login']);
                    if ($selected) {
                        $query = http_build_query([
                            'controller' => 'order', 'action' => 'checkout', 'variant_ids' => $selected
                        ]);
                        header('Location: index.php?' . $query, true, 303);
                        exit;
                    }
                    $this->redirect('cart', 'index');
                    break;
                }
                $this->redirect('home', 'index');
                break;

            default:
                $this->redirect('home', 'index');
                break;
        }
    }

    // 5. Đọc dữ liệu POST dạng chuỗi.
    private function input(string $name): string
    {
        $value = $_POST[$name] ?? '';

        if (!is_string($value) || strlen($value) > 4096) {
            throw new InvalidArgumentException(
                'Dữ liệu biểu mẫu không hợp lệ.'
            );
        }

        return $value;
    }

    // 6. Chuyển hướng sang Controller và action khác.
    private function redirect(string $controller, string $action): void
    {
        $params = [
            'controller' => $controller,
            'action' => $action
        ];

        // HTTP 303 giúp trình duyệt không gửi lại biểu mẫu POST.
        header(
            'Location: index.php?' . http_build_query($params),
            true,
            303
        );

        exit;
    }

    // 4. Hiển thị thông tin cá nhân của Member (GET).
public function profile(): void
{
    // Kiểm tra đăng nhập.
    if (!Session::isLoggedIn()) {
        header('Location: index.php?controller=auth&action=login');
        exit;
    }

    // Chỉ Member được truy cập.
    if (!Session::hasRole('MEMBER')) {
        http_response_code(403);
        echo 'Bạn không có quyền truy cập.';
        return;
    }

    // Lấy thông báo từ Session.
    $success = $_SESSION['flash_success'] ?? '';
    $error = $_SESSION['flash_error'] ?? '';

    unset($_SESSION['flash_success']);
    unset($_SESSION['flash_error']);

    try {
        // Khởi tạo CustomerService với vai trò MEMBER.
        $customerService = $this->service(
            'CustomerService',
            'MEMBER'
        );

        // Lấy thông tin khách hàng đang đăng nhập.
        $customer = $customerService->getProfile();

        if ($customer === null) {
            http_response_code(404);
            echo 'Không tìm thấy thông tin khách hàng.';
            return;
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());

        http_response_code(500);
        echo 'Không thể tải thông tin cá nhân.';
        return;
    }

    // Hiển thị View với layout main.php.
    $this->view('auth/profile', [
        'title' => 'Thông tin cá nhân | SportShop Online',
        'customer' => $customer,
        'success' => $success,
        'error' => $error,
        'csrfToken' => Session::csrfToken()
    ], 'main');
}

// 5. Cập nhật thông tin cá nhân của Member (POST).
public function updateProfile(): void
{
    // Chỉ chấp nhận phương thức POST.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        echo 'Phương thức truy cập không được phép.';
        return;
    }

    // Kiểm tra đăng nhập.
    if (!Session::isLoggedIn()) {
        header('Location: index.php?controller=auth&action=login');
        exit;
    }

    // Kiểm tra vai trò.
    if (!Session::hasRole('MEMBER')) {
        http_response_code(403);
        echo 'Bạn không có quyền truy cập.';
        return;
    }

    // Kiểm tra token CSRF.
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !Session::checkCsrf($token)) {
        http_response_code(403);
        echo 'Yêu cầu không hợp lệ. Vui lòng tải lại trang.';
        return;
    }

    // Xóa thông báo cũ.
    unset($_SESSION['flash_success']);
    unset($_SESSION['flash_error']);

    try {
        // Nhận dữ liệu từ biểu mẫu.
        $fullName = $_POST['full_name'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $address = $_POST['address'] ?? '';

        if (!is_string($fullName) ||
            !is_string($phone) ||
            !is_string($address)) {
            throw new InvalidArgumentException(
                'Dữ liệu không hợp lệ.'
            );
        }

        // Khởi tạo CustomerService.
        $customerService = $this->service(
            'CustomerService',
            'MEMBER'
        );

        // Cập nhật thông tin cá nhân.
        // Mã khách hàng được CustomerService lấy từ Session.
        $result = $customerService->updateProfile(
            $fullName,
            $phone,
            $address
        );

        if ($result) {
            $_SESSION['flash_success'] =
                'Cập nhật thông tin cá nhân thành công.';
        } else {
            $_SESSION['flash_error'] =
                'Không thể cập nhật thông tin cá nhân.';
        }

    } catch (InvalidArgumentException $e) {
        // Lỗi kiểm tra dữ liệu từ Service.
        $_SESSION['flash_error'] = $e->getMessage();

    } catch (PDOException $e) {
        // Ghi nhật ký lỗi, không hiển thị lỗi SQL cho người dùng.
        error_log($e->getMessage());

        $_SESSION['flash_error'] =
            'Có lỗi xảy ra. Vui lòng thử lại sau.';
    }

    // Quay lại trang thông tin cá nhân.
    // HTTP 303 tránh gửi lại biểu mẫu khi tải lại trang.
    header(
        'Location: index.php?controller=auth&action=profile',
        true,
        303
    );
    exit;
}
}