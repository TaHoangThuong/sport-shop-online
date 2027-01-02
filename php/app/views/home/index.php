<?php
$escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');

// Mỗi danh mục dùng một đường vẽ SVG trên khung 32 x 32.
$icons = [
    'Áo thể thao' => 'M11 4 3 8l3 7 4-2v15h12V13l4 2 3-7-8-4a5 5 0 0 1-10 0Z',
    'Dã ngoại và leo núi' => 'M2 26 13 6l11 20H2Zm17-10 4-6 7 16h-6M9 14l4 2 4-2',
    'Đồ bơi' => 'M14 14Q12 11 5 12C1 13 4 22 9 22Q14 22 14 14ZM18 14Q20 11 27 12C31 13 28 22 23 22Q18 22 18 14ZM14 15q2-2 4 0M4 12Q6 6 16 6t12 6M7 16l2-1m13 1 2-1',
    'Dụng cụ thể thao' => 'M3 16a13 13 0 1 0 26 0 13 13 0 1 0-26 0M3 16h26M16 3v26M7 7q11 9 0 18M25 7q-11 9 0 18',
    'Giày thể thao' => 'M3 21V10l4-2q3 6 8 1l6 7 6 2q3 1 2 6H5q-2 0-2-3Zm0 0h26M17 12l-3 2m6 1-3 2',
    'Phụ kiện thể thao' => 'M6 26V14a10 10 0 0 1 20 0v12q0 2-2 2H8q-2 0-2-2ZM12 5V4a4 2 0 0 1 8 0v1M10 28v-9q0-2 2-2h8q2 0 2 2v9M10 21h12M14 11h4',
    'Quần thể thao' => 'M6 5h20l3 21H19l-3-11-3 11H3ZM6 9h20M14 9v4m4-4v3M9 12l-3 4m17-4 3 4',
    'Tennis và Pickleball' => 'M13 19C4 10 21-2 27 5S22 28 13 19ZM10 14l-1 7 2 2 7-1M9 21l-7 7 2 2 7-7M17 9l6 6M16 15l6-6M23 26a3 3 0 1 0 6 0 3 3 0 1 0-6 0',
    'Yoga và Pilates' => 'M13 6a3 3 0 1 0 6 0 3 3 0 1 0-6 0M3 20q5 0 7-5 1-3 6-3t6 3q2 5 7 5M13 17l-1 5m7-5 1 5M16 24C1 17 1 29 16 28S31 17 16 24ZM16 24l-6 3',
];

// Biểu tượng mặc định cho danh mục được thêm sau này.
$defaultIcon = 'M4 4h9v9H4ZM19 4h9v9h-9ZM4 19h9v9H4ZM19 19h9v9h-9Z';
?>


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

<div class="ss-home" lang="vi">
    <section class="ss-hero">
        <div class="ss-hero-copy">
            <h1>NÂNG TẦM PHONG CÁCH
                <span>BỨT PHÁ HIỆU SUẤT</span></h1>
            <p>Khám phá bộ sưu tập quần áo, giày và dụng cụ thể thao dành cho bạn.</p>
            <a class="ss-cta" href="index.php?controller=catalog&amp;action=index">
                Khám phá ngay
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2.6" stroke-linecap="round"
                     stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 12h16m-7-7 7 7-7 7"/>
                </svg>
            </a>
        </div>
        <div class="ss-hero-art" aria-hidden="true"></div>
    </section>

    <section class="ss-group">
        <h2>Danh mục sản phẩm</h2>
        <div class="ss-squares">
            <?php foreach ($categories as $category): ?>
                <?php $name = trim((string)$category->TenDM); ?>
                <a class="ss-tile" href="index.php?controller=catalog&amp;action=index&amp;category_id=<?= (int)$category->MaDM ?>">
                    <svg width="28" height="28" viewBox="0 0 32 32" fill="none"
                         stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"
                         stroke-linecap="round" aria-hidden="true">
                        <path d="<?= $icons[$name] ?? $defaultIcon ?>"/>
                    </svg>
                    <span><?= $escape($name) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<section data-live-part="results" class="mb-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0"><?= $keyword === '' ? 'Sản phẩm gợi ý' : 'Kết quả tìm kiếm' ?></h4>
        <a href="index.php?controller=catalog&amp;action=index">Xem tất cả</a>
    </div>
    <?php require __DIR__ . '/../catalog/_product_grid.php'; ?>
</section>
