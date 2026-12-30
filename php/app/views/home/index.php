<?php $escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); ?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="index.php" data-live-filter>
            <input type="hidden" name="controller" value="home">
            <input type="hidden" name="action" value="index">
            <div class="input-group">
                <input type="search" name="keyword" class="form-control"
                       value="<?= $escape($keyword) ?>" maxlength="180"
                       placeholder="Tìm theo tên sản phẩm..." aria-label="Tìm sản phẩm">
                <button type="submit" class="btn btn-primary px-4">Tìm kiếm</button>
            </div>
        </form>
    </div>
</div>

<section class="home-banner rounded-3 mb-4 p-4 p-lg-5">
    <div>
        <h1 class="display-5 fw-bold mb-3">Sẵn sàng cho mọi chuyển động</h1>
        <p class="fs-5 mb-4">Khám phá thời trang, giày và dụng cụ thể thao tại SportShop Online.</p>
        <a href="index.php?controller=catalog&amp;action=index" class="btn btn-light btn-lg">Khám phá sản phẩm</a>
    </div>
</section>

<section class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white"><h5 class="fw-bold mb-0">Danh mục sản phẩm</h5></div>
    <div class="card-body">
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3">
            <?php foreach ($categories as $category): ?>
                <?php $icons = ['Áo thể thao'=>'👕','Quần thể thao'=>'🩳','Giày thể thao'=>'👟',
                    'Dụng cụ thể thao'=>'⚽','Phụ kiện thể thao'=>'🎒']; ?>
                <div class="col">
                    <a href="index.php?controller=catalog&amp;action=index&amp;category_id=<?= (int)$category->MaDM ?>"
                       class="category-card">
                        <span class="category-icon"><?= $icons[$category->TenDM] ?? '🏅' ?></span>
                        <span class="fw-semibold"><?= $escape($category->TenDM) ?></span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section data-live-part="results" class="mb-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0"><?= $keyword === '' ? 'Sản phẩm gợi ý' : 'Kết quả tìm kiếm' ?></h4>
        <a href="index.php?controller=catalog&amp;action=index">Xem tất cả</a>
    </div>
    <?php require __DIR__ . '/../catalog/_product_grid.php'; ?>
</section>
