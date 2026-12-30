<!-- View quản lý danh mục dành cho Admin.
     AdminController tự sử dụng layout admin.php. -->

<?php

// Xác định đang thêm mới hay cập nhật danh mục.
$isEdit = $editCategory !== null;

// Chọn phương thức xử lý trong AdminController.
$formAction = $isEdit ? 'updateCategory' : 'createCategory';

// Mặc định danh mục mới có trạng thái hoạt động.
$selectedStatus = $editCategory->TrangThai ?? 1;

// Giữ từ khóa khi chuyển sang chế độ sửa.
$listParams = [
    'controller' => 'admin',
    'action' => 'categories',
    'keyword' => $keyword
];

$listUrl = 'index.php?' . http_build_query($listParams);

?>

<!-- Tiêu đề trang -->
<div class="d-flex justify-content-between align-items-center
            flex-wrap gap-3 mb-4">

    <div>

        <h2 class="fw-bold mb-1">
            Quản lý danh mục
        </h2>

        <p class="text-secondary mb-0">
            Thêm, cập nhật và quản lý trạng thái danh mục sản phẩm.
        </p>

    </div>

    <a href="<?= htmlspecialchars($listUrl) ?>#category-form"
       class="btn btn-primary">

        + Thêm danh mục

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
     1. BIỂU MẪU THÊM/SỬA DANH MỤC
     ================================================== -->

<div class="card border-0 shadow-sm rounded-3 mb-4"
     id="category-form">

    <div class="card-header bg-white p-4">

        <div class="d-flex justify-content-between align-items-center
                    flex-wrap gap-2">

            <h5 class="fw-bold mb-0">

                <?php if ($isEdit): ?>

                    Cập nhật danh mục #<?= $editCategory->MaDM ?>

                <?php else: ?>

                    Thêm danh mục mới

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

            <!-- Mã danh mục khi cập nhật -->
            <?php if ($isEdit): ?>

                <input type="hidden"
                       name="category_id"
                       value="<?= $editCategory->MaDM ?>">

            <?php endif; ?>

            <!-- Tên danh mục -->
            <div class="col-12 col-md-7">

                <label for="name" class="form-label fw-semibold">

                    Tên danh mục

                </label>

                <input type="text"
                       class="form-control"
                       id="name"
                       name="name"
                       maxlength="120"
                       placeholder="Nhập tên danh mục..."
                       value="<?= htmlspecialchars(
                           $editCategory->TenDM ?? ''
                       ) ?>"
                       required>

                <div class="form-text">

                    Tên danh mục không được trùng và tối đa 120 ký tự.

                </div>

            </div>

            <!-- Trạng thái danh mục -->
            <div class="col-12 col-md-5">

                <label for="status" class="form-label fw-semibold">

                    Trạng thái

                </label>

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

                        Ngừng hoạt động

                    </option>

                </select>

            </div>

            <!-- Các nút thao tác -->
            <div class="col-12 d-flex flex-wrap gap-2 mt-4">

                <button type="submit" class="btn btn-primary">

                    <?= $isEdit
                        ? 'Lưu thay đổi'
                        : 'Thêm danh mục' ?>

                </button>

                <?php if ($isEdit): ?>

                    <a href="<?= htmlspecialchars($listUrl) ?>"
                       class="btn btn-outline-secondary">

                        Hủy

                    </a>

                <?php endif; ?>

            </div>

        </form>

        <div class="alert alert-info small mt-4 mb-0">

            Khi ngừng hoạt động một danh mục, các sản phẩm thuộc
            danh mục đó sẽ không còn được hiển thị trên hệ thống
            bán hàng và không được phép nhập kho cho đến khi
            danh mục hoạt động trở lại.

        </div>

    </div>

</div>

<!-- ==================================================
     2. BỘ TÌM KIẾM DANH MỤC
     ================================================== -->

<div class="card border-0 shadow-sm rounded-3 mb-4">

    <div class="card-body p-4">

        <form method="GET" data-live-filter
              action="index.php"
              class="row g-3 align-items-end">

            <input type="hidden" name="controller" value="admin">
            <input type="hidden" name="action" value="categories">
            <?php if ($editCategory !== null): ?>
                <input type="hidden" name="edit_id" value="<?= (int)$editCategory->MaDM ?>">
            <?php endif; ?>

            <div class="col-12 col-md-7">

                <label for="keyword" class="form-label fw-semibold">

                    Tìm kiếm danh mục

                </label>

                <input type="search"
                       class="form-control"
                       id="keyword"
                       name="keyword"
                       maxlength="200"
                       placeholder="Nhập tên danh mục..."
                       value="<?= htmlspecialchars($keyword) ?>">

            </div>

            <div class="col-12 col-md-auto d-flex flex-wrap gap-2">

                <button type="submit" class="btn btn-primary">

                    Tìm kiếm

                </button>

                <a data-live-reset href="index.php?controller=admin&action=categories"
                   class="btn btn-outline-secondary">

                    Đặt lại

                </a>

            </div>

        </form>

    </div>

</div>

<div data-live-part="results">
<!-- ==================================================
     3. BẢNG DANH SÁCH DANH MỤC
     ================================================== -->

<div class="card border-0 shadow-sm rounded-3">

    <div class="card-header bg-white p-4">

        <div class="d-flex justify-content-between align-items-center
                    flex-wrap gap-2">

            <h5 class="fw-bold mb-0">

                Danh sách danh mục

            </h5>

            <span class="small text-secondary">

                <?= count($categories) ?> danh mục

            </span>

        </div>

    </div>

    <!-- Trường hợp không có danh mục -->
    <?php if (empty($categories)): ?>

        <div class="card-body text-center py-5">

            <?php if ($keyword !== ''): ?>

                <h5 class="fw-bold">

                    Không tìm thấy danh mục

                </h5>

                <p class="text-secondary">

                    Vui lòng thử từ khóa tìm kiếm khác.

                </p>

                <a href="index.php?controller=admin&action=categories"
                   class="btn btn-outline-primary">

                    Xem tất cả danh mục

                </a>

            <?php else: ?>

                <h5 class="fw-bold">

                    Chưa có danh mục sản phẩm

                </h5>

                <a href="#category-form"
                   class="btn btn-primary mt-2">

                    Thêm danh mục

                </a>

            <?php endif; ?>

        </div>

    <?php else: ?>

        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0">

                <thead class="table-light">

                    <tr>
                        <th class="ps-3 text-nowrap">Mã danh mục</th>
                        <th>Tên danh mục</th>
                        <th class="text-center">Trạng thái</th>
                        <th class="text-center">Thao tác</th>
                    </tr>

                </thead>

                <tbody>

                    <!-- Mỗi phần tử là một đối tượng Category -->
                    <?php foreach ($categories as $category): ?>

                        <?php

                        // Đánh dấu danh mục đang được chỉnh sửa.
                        $isSelected = $isEdit
                            && $category->MaDM === $editCategory->MaDM;

                        // Tạo URL sửa và giữ từ khóa tìm kiếm.
                        $editUrl = 'index.php?' . http_build_query(
                            array_merge($listParams, [
                                'edit_id' => $category->MaDM
                            ])
                        ) . '#category-form';

                        ?>

                        <tr class="<?= $isSelected ? 'table-active' : '' ?>">

                            <!-- Mã danh mục -->
                            <td class="ps-3 py-3 fw-semibold">

                                #<?= $category->MaDM ?>

                            </td>

                            <!-- Tên danh mục -->
                            <td>

                                <span class="fw-semibold text-break">

                                    <?= htmlspecialchars($category->TenDM) ?>

                                </span>

                            </td>

                            <!-- Trạng thái hoạt động -->
                            <td class="text-center">

                                <?php if ($category->isActive()): ?>

                                    <span class="badge text-bg-success">

                                        Đang hoạt động

                                    </span>

                                <?php else: ?>

                                    <span class="badge text-bg-secondary">

                                        Ngừng hoạt động

                                    </span>

                                <?php endif; ?>

                            </td>

                            <!-- Các nút thao tác -->
                            <td>

                                <div class="d-flex justify-content-center
                                            flex-wrap gap-2">

                                    <!-- Sửa danh mục -->
                                    <a href="<?= htmlspecialchars($editUrl) ?>"
                                       class="btn btn-outline-primary btn-sm">

                                        Sửa

                                    </a>

                                    <!-- Xem sản phẩm thuộc danh mục -->
                                    <a href="index.php?controller=admin&action=products&category_id=<?= $category->MaDM ?>"
                                       class="btn btn-outline-secondary btn-sm text-nowrap">

                                        Xem sản phẩm

                                    </a>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</div>
</div>
