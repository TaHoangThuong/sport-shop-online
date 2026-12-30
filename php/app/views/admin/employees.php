<!-- View quản lý nhân viên dành cho Admin.
     AdminController tự sử dụng layout admin.php. -->

<?php

// Xác định đang thêm mới hay cập nhật nhân viên.
$isEdit = $editEmployee !== null;

// Kiểm tra Admin có đang chỉnh sửa chính tài khoản của mình không.
$isSelf = $isEdit
    && $editEmployee->MaND === $currentAdminId;

// Chọn phương thức xử lý tương ứng trong AdminController.
$formAction = $isEdit ? 'updateEmployee' : 'createEmployee';

// Giá trị mặc định của biểu mẫu.
$selectedRoleId = $editEmployee->MaVaiTro ?? null;
$selectedStatus = $editEmployee->TrangThai ?? 1;

$salaryValue = $editEmployee->LuongCoBan ?? '0';

// Chuẩn hóa giá trị lương nếu PDO trả về dạng .00.
if (substr($salaryValue, 0, 1) === '.') {
    $salaryValue = '0' . $salaryValue;
}

// Màu hiển thị vai trò.
$roleColors = [
    'ADMIN'     => 'dark',
    'SALES'     => 'primary',
    'WAREHOUSE' => 'info'
];

// Giữ từ khóa tìm kiếm khi chuyển sang chế độ sửa.
$listParams = [
    'controller' => 'admin',
    'action' => 'employees',
    'keyword' => $keyword
];

$listUrl = 'index.php?' . http_build_query($listParams);

?>

<!-- Tiêu đề trang -->
<div class="d-flex justify-content-between align-items-center
            flex-wrap gap-3 mb-4">

    <div>

        <h2 class="fw-bold mb-1">
            Quản lý nhân viên
        </h2>

        <p class="text-secondary mb-0">
            Quản lý tài khoản, vai trò và trạng thái của nhân viên.
        </p>

    </div>

    <a href="<?= htmlspecialchars($listUrl) ?>#employee-form"
       class="btn btn-primary">

        + Thêm nhân viên

    </a>

</div>

<!-- Thông báo thành công -->
<?php if ($success !== ''): ?>

    <div class="alert alert-success alert-dismissible fade show">

        <?= htmlspecialchars($success) ?>

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Đóng">
        </button>

    </div>

<?php endif; ?>

<div data-live-part="errors">
<!-- Thông báo lỗi -->
<?php if ($error !== ''): ?>

    <div class="alert alert-danger alert-dismissible fade show">

        <?= htmlspecialchars($error) ?>

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Đóng">
        </button>

    </div>

<?php endif; ?>
</div>

<!-- ==================================================
     1. BIỂU MẪU THÊM/SỬA NHÂN VIÊN
     ================================================== -->

<div class="card border-0 shadow-sm rounded-3 mb-4"
     id="employee-form">

    <div class="card-header bg-white p-4">

        <div class="d-flex justify-content-between align-items-center
                    flex-wrap gap-2">

            <h5 class="fw-bold mb-0">

                <?php if ($isEdit): ?>

                    Cập nhật nhân viên #<?= $editEmployee->MaND ?>

                <?php else: ?>

                    Thêm nhân viên mới

                <?php endif; ?>

            </h5>

            <?php if ($isEdit): ?>

                <a href="<?= htmlspecialchars($listUrl) ?>"
                   class="btn btn-outline-secondary btn-sm">

                    Hủy chỉnh sửa

                </a>

            <?php endif; ?>

        </div>

    </div>

    <div class="card-body p-4">

        <form method="POST"
              action="index.php?controller=admin&action=<?= $formAction ?>"
              class="row g-3">

            <!-- CSRF Token -->
            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($csrfToken) ?>">

            <!-- Mã nhân viên khi cập nhật -->
            <?php if ($isEdit): ?>

                <input type="hidden"
                       name="employee_id"
                       value="<?= $editEmployee->MaND ?>">

            <?php endif; ?>

            <!-- Tên đăng nhập -->
            <div class="col-12 col-md-6 col-xl-4">

                <label for="username" class="form-label fw-semibold">

                    Tên đăng nhập

                </label>

                <input type="text"
                       class="form-control"
                       id="username"
                       name="username"
                       minlength="3"
                       maxlength="50"
                       pattern="[A-Za-z0-9_.\-]{3,50}"
                       placeholder="Nhập tên đăng nhập"
                       value="<?= htmlspecialchars(
                           $editEmployee->TenDangNhap ?? ''
                       ) ?>"
                       required>

                <div class="form-text">
                    Từ 3 đến 50 ký tự chữ, số, dấu chấm hoặc gạch.
                </div>

            </div>

            <!-- Họ và tên -->
            <div class="col-12 col-md-6 col-xl-4">

                <label for="full_name" class="form-label fw-semibold">

                    Họ và tên

                </label>

                <input type="text"
                       class="form-control"
                       id="full_name"
                       name="full_name"
                       maxlength="120"
                       placeholder="Nhập họ và tên"
                       value="<?= htmlspecialchars(
                           $editEmployee->HoTen ?? ''
                       ) ?>"
                       required>

            </div>

            <!-- Mật khẩu -->
            <div class="col-12 col-md-6 col-xl-4">

                <label for="password" class="form-label fw-semibold">

                    <?= $isEdit ? 'Mật khẩu mới' : 'Mật khẩu' ?>

                </label>

                <input type="password"
                       class="form-control"
                       id="password"
                       name="password"
                       minlength="8"
                       maxlength="72"
                       autocomplete="new-password"
                       placeholder="<?= $isEdit
                           ? 'Để trống nếu không đổi mật khẩu'
                           : 'Nhập mật khẩu' ?>"
                       <?= $isEdit ? '' : 'required' ?>>

                <div class="form-text">

                    <?= $isEdit
                        ? 'Để trống để giữ nguyên mật khẩu hiện tại.'
                        : 'Mật khẩu phải có ít nhất 8 ký tự.' ?>

                </div>

            </div>

            <!-- Lương cơ bản -->
            <div class="col-12 col-md-6 col-xl-4">

                <label for="salary" class="form-label fw-semibold">

                    Lương cơ bản

                </label>

                <div class="input-group">

                    <input type="text"
                           class="form-control"
                           id="salary"
                           name="salary"
                           inputmode="decimal"
                           maxlength="19"
                           pattern="[0-9]{1,16}(\.[0-9]{1,2})?"
                           value="<?= htmlspecialchars($salaryValue) ?>"
                           required>

                    <span class="input-group-text">

                        ₫

                    </span>

                </div>

                <div class="form-text">
                    Nhập số không âm, không có dấu phân cách hàng nghìn.
                </div>

            </div>

            <!-- Vai trò nhân viên -->
            <div class="col-12 col-md-6 col-xl-4">

                <label for="role_id" class="form-label fw-semibold">

                    Vai trò

                </label>

                <?php if ($isSelf): ?>

                    <!-- Không cho Admin tự hạ quyền tài khoản. -->
                    <input type="hidden"
                           name="role_id"
                           value="<?= $selectedRoleId ?>">

                    <input type="text"
                           class="form-control bg-light"
                           id="role_id"
                           value="<?= htmlspecialchars(
                               $editEmployee->VaiTro->TenVaiTro
                               ?? 'Quản trị viên'
                           ) ?>"
                           readonly>

                <?php else: ?>

                    <select class="form-select"
                            id="role_id"
                            name="role_id"
                            required>

                        <option value="" disabled
                            <?= $selectedRoleId === null ? 'selected' : '' ?>>

                            -- Chọn vai trò --

                        </option>

                        <?php foreach ($roles as $role): ?>

                            <option value="<?= $role->MaVaiTro ?>"
                                <?= $selectedRoleId === $role->MaVaiTro
                                    ? 'selected' : '' ?>>

                                <?= htmlspecialchars($role->TenVaiTro) ?>

                                (<?= htmlspecialchars($role->MaCode) ?>)

                            </option>

                        <?php endforeach; ?>

                    </select>

                <?php endif; ?>

                <div class="form-text">
                    SQL Login được tự động xác định theo vai trò.
                </div>

            </div>

            <!-- Trạng thái tài khoản -->
            <div class="col-12 col-md-6 col-xl-4">

                <label for="status" class="form-label fw-semibold">

                    Trạng thái

                </label>

                <?php if ($isSelf): ?>

                    <!-- Admin không được tự khóa tài khoản. -->
                    <input type="hidden"
                           name="status"
                           value="1">

                    <input type="text"
                           class="form-control bg-light"
                           id="status"
                           value="Đang hoạt động"
                           readonly>

                <?php else: ?>

                    <select class="form-select"
                            id="status"
                            name="status"
                            required>

                        <option value="1"
                            <?= $selectedStatus === 1 ? 'selected' : '' ?>>

                            Đang hoạt động

                        </option>

                        <option value="0"
                            <?= $selectedStatus === 0 ? 'selected' : '' ?>>

                            Đã khóa

                        </option>

                    </select>

                <?php endif; ?>

            </div>

            <!-- Lưu ý khi sửa tài khoản hiện tại -->
            <?php if ($isSelf): ?>

                <div class="col-12">

                    <div class="alert alert-info small mb-0">

                        Bạn đang chỉnh sửa tài khoản của mình.
                        Không thể tự thay đổi vai trò hoặc khóa tài khoản
                        đang đăng nhập.

                    </div>

                </div>

            <?php endif; ?>

            <!-- Các nút thao tác -->
            <div class="col-12 d-flex flex-wrap gap-2 mt-4">

                <button type="submit" class="btn btn-primary">

                    <?= $isEdit
                        ? 'Lưu thay đổi'
                        : 'Thêm nhân viên' ?>

                </button>

                <?php if ($isEdit): ?>

                    <a href="<?= htmlspecialchars($listUrl) ?>"
                       class="btn btn-outline-secondary">

                        Hủy

                    </a>

                <?php endif; ?>

            </div>

        </form>

    </div>

</div>

<!-- ==================================================
     2. BỘ TÌM KIẾM NHÂN VIÊN
     ================================================== -->

<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-body p-4">

        <form method="GET" data-live-filter
              action="index.php"
              class="row g-3 align-items-end">

            <input type="hidden" name="controller" value="admin">
            <input type="hidden" name="action" value="employees">
            <?php if ($editEmployee !== null): ?>
                <input type="hidden" name="edit_id" value="<?= (int)$editEmployee->MaND ?>">
            <?php endif; ?>

            <div class="col-12 col-md-7">

                <label for="keyword" class="form-label fw-semibold">

                    Tìm kiếm nhân viên

                </label>

                <input type="search"
                       class="form-control"
                       id="keyword"
                       name="keyword"
                       maxlength="200"
                       placeholder="Nhập họ tên hoặc tên đăng nhập..."
                       value="<?= htmlspecialchars($keyword) ?>">

            </div>

            <div class="col-12 col-md-auto d-flex flex-wrap gap-2">

                <button type="submit" class="btn btn-primary">

                    Tìm kiếm

                </button>

                <a data-live-reset href="index.php?controller=admin&action=employees"
                   class="btn btn-outline-secondary">

                    Đặt lại

                </a>

            </div>

        </form>

    </div>
</div>

<div data-live-part="results">
<!-- ==================================================
     3. BẢNG DANH SÁCH NHÂN VIÊN
     ================================================== -->

<div class="card border-0 shadow-sm rounded-3">

    <div class="card-header bg-white p-4">

        <div class="d-flex justify-content-between align-items-center
                    flex-wrap gap-2">

            <h5 class="fw-bold mb-0">

                Danh sách nhân viên

            </h5>

            <span class="text-secondary small">

                <?= count($employees) ?> nhân viên

            </span>

        </div>

    </div>

    <!-- Trường hợp không có nhân viên -->
    <?php if (empty($employees)): ?>

        <div class="card-body text-center py-5">

            <?php if ($keyword !== ''): ?>

                <h5 class="fw-bold">

                    Không tìm thấy nhân viên

                </h5>

                <p class="text-secondary">

                    Vui lòng thử từ khóa tìm kiếm khác.

                </p>

                <a href="index.php?controller=admin&action=employees"
                   class="btn btn-outline-primary">

                    Xem tất cả nhân viên

                </a>

            <?php else: ?>

                <h5 class="fw-bold mb-0">

                    Chưa có nhân viên.

                </h5>

            <?php endif; ?>

        </div>

    <?php else: ?>

        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0">

                <thead class="table-light">

                    <tr>
                        <th class="ps-3 text-nowrap">Mã NV</th>
                        <th>Họ tên / Tài khoản</th>
                        <th>Vai trò</th>
                        <th class="text-end text-nowrap">Lương cơ bản</th>
                        <th>SQL Login</th>
                        <th>Trạng thái</th>
                        <th class="text-center">Thao tác</th>
                    </tr>

                </thead>

                <tbody>

                    <!-- Mỗi phần tử là một đối tượng Employee -->
                    <?php foreach ($employees as $employee): ?>

                        <?php

                        // Employee chứa đối tượng Role trong thuộc tính VaiTro.
                        $roleCode = $employee->VaiTro->MaCode ?? '';

                        $roleName = $employee->VaiTro->TenVaiTro
                            ?? 'Không xác định';

                        $roleColor = $roleColors[$roleCode]
                            ?? 'secondary';

                        // Đánh dấu nhân viên đang được chỉnh sửa.
                        $isSelected = $isEdit
                            && $employee->MaND === $editEmployee->MaND;

                        // Tạo URL sửa nhân viên và giữ từ khóa tìm kiếm.
                        $editUrl = 'index.php?' . http_build_query(
                            array_merge($listParams, [
                                'edit_id' => $employee->MaND
                            ])
                        ) . '#employee-form';

                        // Định dạng lương chỉ để hiển thị.
                        $salary = number_format(
                            (float)$employee->LuongCoBan,
                            2,
                            ',',
                            '.'
                        );

                        $salary = rtrim(rtrim($salary, '0'), ',');

                        ?>

                        <tr class="<?= $isSelected ? 'table-active' : '' ?>">

                            <!-- Mã nhân viên -->
                            <td class="ps-3 fw-semibold">

                                #<?= $employee->MaND ?>

                            </td>

                            <!-- Họ tên và tên đăng nhập -->
                            <td class="py-3">

                                <div class="fw-semibold">

                                    <?= htmlspecialchars($employee->HoTen) ?>

                                </div>

                                <div class="small text-secondary">

                                    <?= htmlspecialchars(
                                        $employee->TenDangNhap
                                    ) ?>

                                    <?php if ($employee->MaND === $currentAdminId): ?>

                                        <span class="badge text-bg-light border">

                                            Bạn

                                        </span>

                                    <?php endif; ?>

                                </div>

                            </td>

                            <!-- Vai trò -->
                            <td>

                                <span class="badge text-bg-<?= $roleColor ?>">

                                    <?= htmlspecialchars($roleCode) ?>

                                </span>

                                <div class="small text-secondary mt-1">

                                    <?= htmlspecialchars($roleName) ?>

                                </div>

                            </td>

                            <!-- Lương cơ bản -->
                            <td class="text-end text-nowrap fw-semibold">

                                <?= $salary ?> ₫

                            </td>

                            <!-- SQL Login tương ứng -->
                            <td class="small">

                                <?= htmlspecialchars(
                                    $employee->SqlLoginName ?? ''
                                ) ?>

                            </td>

                            <!-- Trạng thái tài khoản -->
                            <td>

                                <?php if ($employee->isActive()): ?>

                                    <span class="badge text-bg-success">

                                        Đang hoạt động

                                    </span>

                                <?php else: ?>

                                    <span class="badge text-bg-secondary">

                                        Đã khóa

                                    </span>

                                <?php endif; ?>

                            </td>

                            <!-- Nút sửa nhân viên -->
                            <td class="text-center">

                                <a href="<?= htmlspecialchars($editUrl) ?>"
                                   class="btn btn-outline-primary btn-sm">

                                    Sửa

                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</div>
</div>
