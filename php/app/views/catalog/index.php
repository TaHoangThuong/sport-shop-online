<?php

$escape = static fn($value): string =>
    htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');

?>

<!-- Tiêu đề -->
<div class="mb-4">

    <h2 class="fw-bold mb-1">Sản phẩm</h2>

</div>

<!-- Bộ lọc sản phẩm -->
<div class="card border-0 shadow-sm mb-4">

    <div class="card-body p-4">

        <form method="GET"
              action="index.php"
              class="row g-3 align-items-end"
              data-live-filter>

            <input type="hidden"
                   name="controller"
                   value="catalog">

            <input type="hidden"
                   name="action"
                   value="index">

            <!-- Tìm kiếm theo tên sản phẩm -->
            <div class="col-md-6">

                <label for="keyword" class="form-label fw-semibold">
                    Tên sản phẩm
                </label>

                <input type="search"
                       id="keyword"
                       name="keyword"
                       class="form-control"
                       maxlength="180"
                       value="<?= $escape($keyword) ?>"
                       placeholder="Nhập tên sản phẩm cần tìm...">

            </div>

            <!-- Lọc theo danh mục -->
            <div class="col-md-4">

                <label for="category_id" class="form-label fw-semibold">
                    Danh mục
                </label>

                <select id="category_id"
                        name="category_id"
                        class="form-select">

                    <option value="">
                        Tất cả danh mục
                    </option>

                    <?php foreach ($categories as $category): ?>

                        <option value="<?= (int)$category->MaDM ?>"
                            <?= $categoryId === $category->MaDM
                                ? 'selected' : '' ?>>

                            <?= $escape($category->TenDM) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- Đặt lại bộ lọc -->
            <div class="col-md-2 d-flex gap-2">

                <button type="submit"
                        class="btn btn-primary">

                    Tìm kiếm

                </button>

                <a href="index.php?controller=catalog&action=index"
                   class="btn btn-outline-secondary w-100"
                   data-live-reset>

                    Đặt lại

                </a>

            </div>

        </form>

    </div>

</div>

<!-- Kết quả tìm kiếm tự động -->
<div data-live-part="results">

    <?php if ($error === ''): ?>

        <p class="text-secondary mb-3">

            Tìm thấy <?= count($products) ?> sản phẩm

        </p>

    <?php endif; ?>

    <!-- Sử dụng chung thẻ sản phẩm với trang chủ -->
    <?php require __DIR__ . '/_product_grid.php'; ?>

</div>