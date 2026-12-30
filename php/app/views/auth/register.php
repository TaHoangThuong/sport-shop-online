<div class="row justify-content-center">
    <div class="col-12 col-md-10 col-lg-8 col-xl-7">

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4 p-md-5">

                <!-- Tiêu đề -->
                <div class="text-center mb-4">
                    <h1 class="h3 fw-bold mb-2">
                        Đăng ký tài khoản
                    </h1>

                    <p class="text-secondary mb-0">
                        Trở thành thành viên của SportShop Online.
                    </p>
                </div>

                <!-- Thông báo lỗi -->
                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger" role="alert">
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <!-- Biểu mẫu đăng ký -->
                <form method="post"
                      action="index.php?controller=auth&amp;action=register">

                    <input type="hidden" name="csrf_token"
                           value="<?= htmlspecialchars(
                               $csrfToken,
                               ENT_QUOTES,
                               'UTF-8'
                           ) ?>">

                    <div class="row g-3">

                        <!-- Họ và tên -->
                        <div class="col-12">
                            <label for="full_name"
                                   class="form-label fw-semibold">
                                Họ và tên
                            </label>

                            <input type="text"
                                   class="form-control"
                                   id="full_name"
                                   name="full_name"
                                   value="<?= htmlspecialchars(
                                       $form['full_name'],
                                       ENT_QUOTES,
                                       'UTF-8'
                                   ) ?>"
                                   placeholder="Nhập họ và tên"
                                   maxlength="120"
                                   autocomplete="name"
                                   required>
                        </div>

                        <!-- Tên đăng nhập -->
                        <div class="col-12 col-md-6">
                            <label for="username"
                                   class="form-label fw-semibold">
                                Tên đăng nhập
                            </label>

                            <input type="text"
                                   class="form-control"
                                   id="username"
                                   name="username"
                                   value="<?= htmlspecialchars(
                                       $form['username'],
                                       ENT_QUOTES,
                                       'UTF-8'
                                   ) ?>"
                                   placeholder="Nhập tên đăng nhập"
                                   minlength="3"
                                   maxlength="50"
                                   pattern="[A-Za-z0-9_.\-]{3,50}"
                                   autocomplete="username"
                                   required>

                            <div class="form-text">
                                Từ 3–50 ký tự hợp lệ.
                            </div>
                        </div>

                        <!-- Số điện thoại -->
                        <div class="col-12 col-md-6">
                            <label for="phone"
                                   class="form-label fw-semibold">
                                Số điện thoại
                            </label>

                            <input type="tel"
                                   class="form-control"
                                   id="phone"
                                   name="phone"
                                   value="<?= htmlspecialchars(
                                       $form['phone'],
                                       ENT_QUOTES,
                                       'UTF-8'
                                   ) ?>"
                                   placeholder="Nhập số điện thoại"
                                   maxlength="16"
                                   pattern="\+?[0-9]{8,15}"
                                   autocomplete="tel"
                                   required>
                        </div>

                        <!-- Mật khẩu -->
                        <div class="col-12 col-md-6">
                            <label for="password"
                                   class="form-label fw-semibold">
                                Mật khẩu
                            </label>

                            <input type="password"
                                   class="form-control"
                                   id="password"
                                   name="password"
                                   placeholder="Nhập mật khẩu"
                                   minlength="8"
                                   maxlength="72"
                                   autocomplete="new-password"
                                   required>

                            <div class="form-text">
                                Mật khẩu từ 8–72 byte.
                            </div>
                        </div>

                        <!-- Xác nhận mật khẩu -->
                        <div class="col-12 col-md-6">
                            <label for="confirm_password"
                                   class="form-label fw-semibold">
                                Xác nhận mật khẩu
                            </label>

                            <input type="password"
                                   class="form-control"
                                   id="confirm_password"
                                   name="confirm_password"
                                   placeholder="Nhập lại mật khẩu"
                                   minlength="8"
                                   maxlength="72"
                                   autocomplete="new-password"
                                   required>
                        </div>

                        <!-- Địa chỉ -->
                        <div class="col-12">
                            <label for="address"
                                   class="form-label fw-semibold">
                                Địa chỉ mặc định
                                <span class="text-secondary fw-normal">
                                    (Không bắt buộc)
                                </span>
                            </label>

                            <input type="text"
                                   class="form-control"
                                   id="address"
                                   name="address"
                                   value="<?= htmlspecialchars(
                                       $form['address'],
                                       ENT_QUOTES,
                                       'UTF-8'
                                   ) ?>"
                                   placeholder="Nhập địa chỉ nhận hàng"
                                   maxlength="250"
                                   autocomplete="street-address">
                        </div>

                        <!-- Nút đăng ký -->
                        <div class="col-12 mt-4">
                            <button type="submit"
                                    class="btn btn-dark w-100 py-2 fw-semibold">
                                Đăng ký
                            </button>
                        </div>

                    </div>

                </form>

                <hr class="my-4">

                <!-- Liên kết trở về đăng nhập -->
                <div class="text-center">
                    <span class="text-secondary">
                        Đã có tài khoản?
                    </span>

                    <a href="index.php?controller=auth&amp;action=login"
                       class="link-dark fw-semibold">
                        Đăng nhập
                    </a>
                </div>

            </div>
        </div>

    </div>
</div>