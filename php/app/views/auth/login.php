<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-5">

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4 p-md-5">

                <!-- Tiêu đề -->
                <div class="text-center mb-4">
                    <h1 class="h3 fw-bold mb-2">Đăng nhập</h1>
                    <p class="text-secondary mb-0">
                        Chào mừng bạn trở lại SportShop Online!
                    </p>
                </div>

                <!-- Thông báo thành công -->
                <?php if ($success !== ''): ?>
                    <div class="alert alert-success" role="status">
                        <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <!-- Thông báo lỗi -->
                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger" role="alert">
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <!-- Biểu mẫu đăng nhập -->
                <form method="post"
                      action="index.php?controller=auth&amp;action=login">

                    <input type="hidden" name="csrf_token"
                           value="<?= htmlspecialchars(
                               $csrfToken,
                               ENT_QUOTES,
                               'UTF-8'
                           ) ?>">

                    <!-- Loại tài khoản -->
                    <div class="mb-3">
                        <label for="account_type"
                               class="form-label fw-semibold">
                            Loại tài khoản
                        </label>

                        <select class="form-select"
                                id="account_type"
                                name="account_type"
                                required>

                            <option value="member"
                                <?= $accountType === 'member'
                                    ? 'selected' : '' ?>>
                                Khách hàng thành viên
                            </option>

                            <option value="employee"
                                <?= $accountType === 'employee'
                                    ? 'selected' : '' ?>>
                                Nhân viên / Quản trị viên
                            </option>
                        </select>
                    </div>

                    <!-- Tên đăng nhập -->
                    <div class="mb-3">
                        <label for="username"
                               class="form-label fw-semibold">
                            Tên đăng nhập
                        </label>

                        <input type="text"
                               class="form-control"
                               id="username"
                               name="username"
                               value="<?= htmlspecialchars(
                                   $username,
                                   ENT_QUOTES,
                                   'UTF-8'
                               ) ?>"
                               placeholder="Nhập tên đăng nhập"
                               maxlength="50"
                               autocomplete="username"
                               required>
                    </div>

                    <!-- Mật khẩu -->
                    <div class="mb-4">
                        <label for="password"
                               class="form-label fw-semibold">
                            Mật khẩu
                        </label>

                        <input type="password"
                               class="form-control"
                               id="password"
                               name="password"
                               placeholder="Nhập mật khẩu"
                               maxlength="72"
                               autocomplete="current-password"
                               required>
                    </div>

                    <!-- Nút đăng nhập -->
                    <button type="submit"
                            class="btn btn-dark w-100 py-2 fw-semibold">
                        Đăng nhập
                    </button>

                </form>

                <hr class="my-4">

                <!-- Liên kết đăng ký -->
                <div class="text-center">
                    <span class="text-secondary">
                        Chưa có tài khoản?
                    </span>

                    <a href="index.php?controller=auth&amp;action=register"
                       class="link-dark fw-semibold">
                        Đăng ký ngay
                    </a>
                </div>

            </div>
        </div>

    </div>
</div>