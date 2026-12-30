<?php

require_once __DIR__ . '/../../libs/ProductImage.php';

$escape = static fn($value): string =>
    htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');

$money = static fn($value): string =>
    number_format((float)$value, 0, ',', '.') . ' đ';

?>

<?php if ($error !== ''): ?>

    <div class="alert alert-danger">
        <?= $escape($error) ?>
    </div>

<?php elseif (empty($products)): ?>

    <div class="alert alert-light border text-center py-5">
        Không tìm thấy sản phẩm phù hợp.
    </div>

<?php else: ?>

    <div class="row row-cols-2 row-cols-md-3
                row-cols-lg-4 row-cols-xl-6 g-3">

        <?php foreach ($products as $product): ?>

            <?php

            $images = ProductImage::getImages($product->MaSKU);

            $detailUrl = 'index.php?controller=catalog&action=detail&id='
                       . (int)$product->MaSP;

            $inStock = $product->hasStock();

            ?>

            <div class="col">

                <article class="card product-card border-0 shadow-sm h-100">

                    <!-- Hình ảnh sản phẩm -->
                    <a href="<?= $escape($detailUrl) ?>">

                        <?php if (!empty($images)): ?>

                            <img src="<?= $escape($images[0]) ?>"
                                 class="card-img-top"
                                 alt="<?= $escape($product->TenSP) ?>"
                                 loading="lazy">

                        <?php else: ?>

                            <div class="product-placeholder">
                                Chưa có ảnh
                            </div>

                        <?php endif; ?>

                    </a>

                    <div class="card-body p-3 d-flex flex-column">

                        <!-- Danh mục -->
                        <small class="text-secondary mb-1">

                            <?= $escape($product->TenDM) ?>

                        </small>

                        <!-- Tên sản phẩm -->
                        <a href="<?= $escape($detailUrl) ?>"
                           class="product-name mb-2 text-decoration-none">

                            <?= $escape($product->TenSP) ?>

                        </a>

                        <!-- Giá sản phẩm -->
                        <div class="product-price mt-auto">

                            <?= $money($product->GiaThapNhat) ?>

                            <?php if (
                                (float)$product->GiaThapNhat
                                !== (float)$product->GiaCaoNhat
                            ): ?>

                                <small class="d-block fs-6 fw-normal">
                                    Đến <?= $money($product->GiaCaoNhat) ?>
                                </small>

                            <?php endif; ?>

                        </div>

                        <!-- Trạng thái tồn kho -->
                        <div class="my-2">

                            <?php if ($inStock): ?>

                                <span class="badge text-bg-success">
                                    Còn hàng
                                </span>

                            <?php else: ?>

                                <span class="badge text-bg-secondary">
                                    Hết hàng
                                </span>

                            <?php endif; ?>

                        </div>

                        <!-- Các nút chức năng của khách hàng -->
                        <div class="d-grid gap-2">

                            <?php if (Session::hasRole('GUEST', 'MEMBER')): ?>

                                <?php if ($inStock): ?>

                                    <!-- Mở hộp chọn biến thể để thêm giỏ -->
                                    <a href="<?= $escape($detailUrl) ?>"
                                       class="btn btn-outline-primary btn-sm"
                                       data-quick-add>

                                        Thêm giỏ hàng

                                    </a>

                                    <!-- Chọn biến thể trước khi đặt hàng -->
                                    <a href="<?= $escape($detailUrl) ?>#product-purchase"
                                       class="btn btn-primary btn-sm">

                                        Đặt hàng

                                    </a>

                                <?php else: ?>

                                    <button type="button"
                                            class="btn btn-outline-secondary btn-sm"
                                            disabled>

                                        Thêm giỏ hàng

                                    </button>

                                    <button type="button"
                                            class="btn btn-secondary btn-sm"
                                            disabled>

                                        Đặt hàng

                                    </button>

                                <?php endif; ?>

                            <?php else: ?>

                                <a href="<?= $escape($detailUrl) ?>"
                                   class="btn btn-outline-primary btn-sm">

                                    Xem chi tiết

                                </a>

                            <?php endif; ?>

                        </div>

                    </div>

                </article>

            </div>

        <?php endforeach; ?>

    </div>

<?php endif; ?>