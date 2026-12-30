<?php

require_once __DIR__ . '/../../libs/ProductImage.php';

$escape = static fn($value): string =>
    htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');

$money = static fn($value): string =>
    number_format((float)$value, 0, ',', '.') . ' đ';

?>

<?php if ($product === null): ?>

    <div class="alert alert-warning">
        <?= $escape($error) ?>
    </div>

    <a href="index.php?controller=catalog&action=index"
       class="btn btn-primary">

        Quay lại danh sách sản phẩm

    </a>

<?php else: ?>

    <?php

    // Lấy toàn bộ ảnh của sản phẩm.
    $images = ProductImage::getImages($product->MaSKU);

    // Lưu vị trí ảnh tương ứng với từng biến thể.
    $variantImageIndexes = [];

    foreach ($variants as $variant) {

        $variantId = (int)$variant->MaBienThe;

        $variantSku = $variant->SKU_BienThe;

        // Tìm ảnh theo SKU biến thể.
        $variantImages = ProductImage::getImages($variantSku);

        // Bổ sung ảnh biến thể vào bộ ảnh sản phẩm nếu chưa có.
        foreach ($variantImages as $image) {

            if (!in_array($image, $images, true)) {

                $images[] = $image;

            }
        }

        $variantImageIndexes[$variantId] = -1;

        // Xác định vị trí ảnh của biến thể trong Carousel.
        if (!empty($variantImages)) {

            $index = array_search(
                $variantImages[0],
                $images,
                true
            );

            if ($index !== false) {

                $variantImageIndexes[$variantId] = $index;

            }

        } elseif ($variantSku) {

            // Hỗ trợ ảnh biến thể trong thư mục riêng của sản phẩm.
            foreach ($images as $index => $image) {

                $filename = pathinfo(
                    rawurldecode(basename($image)),
                    PATHINFO_FILENAME
                );

                if ($filename === $variantSku
                    || str_starts_with($filename, $variantSku . '-')) {

                    $variantImageIndexes[$variantId] = $index;

                    break;

                }
            }
        }
    }

    ?>

    <!-- Đường dẫn điều hướng -->
    <nav aria-label="Đường dẫn">

        <ol class="breadcrumb mb-4">

            <li class="breadcrumb-item">

                <a href="index.php?controller=home&action=index">
                    Trang chủ
                </a>

            </li>

            <li class="breadcrumb-item">

                <a href="index.php?controller=catalog&action=index">
                    Sản phẩm
                </a>

            </li>

            <li class="breadcrumb-item active">

                <?= $escape($product->TenSP) ?>

            </li>

        </ol>

    </nav>

    <div class="card border-0 shadow-sm">

        <div class="card-body p-3 p-lg-4">

            <div class="row g-4 g-lg-5">

                <!-- ======================================== -->
                <!-- CỘT TRÁI: HÌNH ẢNH SẢN PHẨM              -->
                <!-- ======================================== -->

                <div class="col-lg-5">

                    <?php if (!empty($images)): ?>

                        <!-- Bộ ảnh chính -->
                        <div id="productGallery"
                             class="carousel slide"
                             data-bs-touch="true"
                             data-bs-interval="false">

                            <div class="carousel-inner border rounded-3">

                                <?php foreach ($images as $index => $image): ?>

                                    <div class="carousel-item
                                                <?= $index === 0
                                                    ? 'active' : '' ?>">

                                        <img src="<?= $escape($image) ?>"
                                             class="d-block w-100 detail-gallery-image"
                                             alt="<?= $escape($product->TenSP) ?>">

                                    </div>

                                <?php endforeach; ?>

                            </div>

                            <?php if (count($images) > 1): ?>

                                <!-- Ảnh trước -->
                                <button type="button"
                                        class="carousel-control-prev"
                                        data-bs-target="#productGallery"
                                        data-bs-slide="prev">

                                    <span class="carousel-control-prev-icon
                                                 bg-dark rounded-circle">
                                    </span>

                                    <span class="visually-hidden">
                                        Ảnh trước
                                    </span>

                                </button>

                                <!-- Ảnh tiếp theo -->
                                <button type="button"
                                        class="carousel-control-next"
                                        data-bs-target="#productGallery"
                                        data-bs-slide="next">

                                    <span class="carousel-control-next-icon
                                                 bg-dark rounded-circle">
                                    </span>

                                    <span class="visually-hidden">
                                        Ảnh tiếp theo
                                    </span>

                                </button>

                            <?php endif; ?>

                        </div>

                        <!-- Danh sách ảnh thu nhỏ -->
                        <div class="d-flex gap-2 mt-3 overflow-auto pb-2">

                            <?php foreach ($images as $index => $image): ?>

                                <button type="button"
                                        class="btn border p-1 flex-shrink-0
                                               <?= $index === 0
                                                   ? 'border-primary' : '' ?>"
                                        data-bs-target="#productGallery"
                                        data-bs-slide-to="<?= $index ?>"
                                        data-gallery-thumbnail="<?= $index ?>"
                                        aria-label="Xem ảnh <?= $index + 1 ?>">

                                    <img src="<?= $escape($image) ?>"
                                         class="gallery-thumbnail"
                                         alt="Ảnh <?= $index + 1 ?>">

                                </button>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <div class="product-placeholder detail-placeholder
                                    border rounded-3">

                            Chưa có ảnh sản phẩm

                        </div>

                    <?php endif; ?>

                    <!-- Thông báo nếu biến thể chưa có ảnh riêng -->
                    <div id="variantImageNotice"
                         class="small text-secondary mt-2"
                         aria-live="polite">
                    </div>

                </div>

                <!-- ======================================== -->
                <!-- CỘT PHẢI: THÔNG TIN VÀ ĐẶT HÀNG         -->
                <!-- ======================================== -->

                <div class="col-lg-7">

                    <!-- Danh mục -->
                    <p class="text-secondary mb-2">

                        <?= $escape($product->TenDM) ?>

                    </p>

                    <!-- Tên sản phẩm -->
                    <h1 class="h2 fw-bold mb-3" id="productTitle">

                        <?= $escape($product->TenSP) ?>

                    </h1>

                    <!-- Mã sản phẩm -->
                    <p class="small text-secondary mb-4">

                        Mã sản phẩm: <?= $escape($product->MaSKU) ?>

                    </p>

                    <?php if (empty($variants)): ?>

                        <div class="alert alert-warning">

                            Sản phẩm hiện chưa có biến thể để đặt hàng.

                        </div>

                    <?php else: ?>

                        <!-- Biểu mẫu mua sản phẩm -->
                        <form method="POST"
                              action="index.php?controller=cart&action=add"
                              id="product-purchase"
                              data-variant-form
                              <?= $canAddToCart ? 'data-cart-add' : '' ?>>

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= $escape($csrfToken) ?>">

                            <input type="hidden"
                                   name="product_id"
                                   value="<?= (int)$product->MaSP ?>">

                            <input type="hidden"
                                   name="return_page"
                                   value="detail">

                            <!-- ======================================== -->
                            <!-- CHỌN BIẾN THỂ                            -->
                            <!-- ======================================== -->

                            <div class="mb-4">

                                <div class="fw-semibold mb-3">

                                    Chọn màu sắc và size

                                </div>

                                <!-- Các ô chọn biến thể -->
                                <div id="variantTiles" hidden>

                                    <div class="row row-cols-2
                                                row-cols-md-3 g-2">

                                        <?php foreach ($variants as $variant): ?>

                                            <?php

                                            $inStock = $variant->hasStock();

                                            $imageIndex = $variantImageIndexes[
                                                (int)$variant->MaBienThe
                                            ] ?? -1;

                                            ?>

                                            <div class="col">

                                                <button type="button"
                                                        class="btn btn-outline-secondary
                                                               w-100 h-100 text-start p-3"
                                                        data-variant-choice="<?= (int)$variant->MaBienThe ?>"
                                                        data-image-index="<?= $imageIndex ?>"
                                                        aria-pressed="false"
                                                        <?= !$inStock ? 'disabled' : '' ?>>

                                                    <!-- Trạng thái tồn kho -->
                                                    <div class="d-flex
                                                                justify-content-end
                                                                mb-2">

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

                                                    <!-- Mã SKU biến thể -->
                                                    <div class="small fw-semibold
                                                                text-break mb-2">

                                                        <?= $escape($variant->SKU_BienThe) ?>

                                                    </div>

                                                    <!-- Màu sắc -->
                                                    <div class="fw-bold">

                                                        Màu: <?= $escape($variant->MauSac) ?>

                                                    </div>

                                                    <!-- Size -->
                                                    <div class="small mt-1">

                                                        Size: <?= $escape($variant->Size) ?>

                                                    </div>

                                                    <!-- Giá bán -->
                                                    <div class="fw-bold mt-2">

                                                        <?= $money($variant->GiaBanHienThi) ?>

                                                    </div>

                                                </button>

                                            </div>

                                        <?php endforeach; ?>

                                    </div>

                                </div>

                                <!-- Select gửi mã biến thể về Controller -->
                                <div id="variantSelectGroup">

                                    <label for="variant_id"
                                           class="visually-hidden">

                                        Chọn biến thể

                                    </label>

                                    <select name="variant_id"
                                            id="variant_id"
                                            class="form-select"
                                            required>

                                        <option value="">

                                            Chọn biến thể sản phẩm

                                        </option>

                                        <?php foreach ($variants as $variant): ?>

                                            <option
                                                value="<?= (int)$variant->MaBienThe ?>"
                                                data-price="<?= $escape($variant->GiaBanHienThi) ?>"
                                                data-stock="<?= (int)$variant->SoLuongTon ?>"
                                                <?= !$variant->hasStock()
                                                    ? 'disabled' : '' ?>>

                                                <?= $escape($variant->SKU_BienThe) ?>

                                                - <?= $escape($variant->MauSac) ?>

                                                - Size <?= $escape($variant->Size) ?>

                                                - <?= $money($variant->GiaBanHienThi) ?>

                                                - <?= $variant->hasStock()
                                                    ? 'Còn hàng'
                                                    : 'Hết hàng' ?>

                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                </div>

                                <!-- Tồn kho biến thể đã chọn -->
                                <div class="small text-secondary mt-3"
                                     data-stock-hint>

                                    Vui lòng chọn biến thể sản phẩm.

                                </div>

                            </div>

                            <?php if ($canAddToCart): ?>

                                <!-- Chọn số lượng -->
                                <div class="mb-4">

                                    <label for="quantity"
                                           class="form-label fw-semibold">

                                        Số lượng

                                    </label>

                                    <input type="number"
                                           id="quantity"
                                           name="quantity"
                                           class="form-control text-center"
                                           style="max-width: 130px;"
                                           min="1"
                                           value="1"
                                           required>

                                </div>

                                <!-- Các nút chức năng -->
                                <div class="d-flex flex-wrap gap-3">

                                    <button type="submit"
                                            class="btn btn-outline-primary
                                                   btn-lg flex-grow-1"
                                            data-purchase-button>

                                        Thêm giỏ hàng

                                    </button>

                                    <button type="submit"
                                            class="btn btn-primary
                                                   btn-lg flex-grow-1"
                                            formaction="index.php?controller=order&action=buyNow"
                                            data-buy-now
                                            data-purchase-button>

                                        Đặt hàng

                                    </button>

                                </div>

                            <?php endif; ?>

                        </form>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

    <!-- ======================================== -->
    <!-- JAVASCRIPT XỬ LÝ CHỌN BIẾN THỂ VÀ ẢNH    -->
    <!-- ======================================== -->

    <script>

        (() => {

            const form = document.getElementById('product-purchase');

            if (!form) return;

            const select = form.querySelector('[name="variant_id"]');

            const tiles = form.querySelector('#variantTiles');

            const selectGroup = form.querySelector('#variantSelectGroup');

            const buttons = form.querySelectorAll('[data-variant-choice]');

            const gallery = document.getElementById('productGallery');

            const thumbnails = document.querySelectorAll(
                '[data-gallery-thumbnail]'
            );

            const imageNotice = document.getElementById(
                'variantImageNotice'
            );

            if (!select || !tiles || !selectGroup) return;

            // Hiển thị các ô chọn biến thể.
            tiles.hidden = false;
            selectGroup.hidden = true;

            // Đánh dấu ảnh thu nhỏ đang được hiển thị.
            if (gallery) {

                gallery.addEventListener('slid.bs.carousel', event => {

                    thumbnails.forEach(thumbnail => {

                        const index = Number(
                            thumbnail.dataset.galleryThumbnail
                        );

                        thumbnail.classList.toggle(
                            'border-primary',
                            index === event.to
                        );

                    });

                });

            }

            // Xử lý khi khách hàng chọn biến thể.
            buttons.forEach(button => {

                button.addEventListener('click', () => {

                    if (button.disabled) return;

                    // 1. Bỏ trạng thái lựa chọn cũ.
                    buttons.forEach(item => {

                        item.classList.remove('btn-primary');

                        item.classList.add('btn-outline-secondary');

                        item.setAttribute('aria-pressed', 'false');

                    });

                    // 2. Đánh dấu biến thể được chọn.
                    button.classList.remove('btn-outline-secondary');

                    button.classList.add('btn-primary');

                    button.setAttribute('aria-pressed', 'true');

                    // 3. Cập nhật mã biến thể.
                    select.value = button.dataset.variantChoice;

                    // 4. Cập nhật tồn kho và giới hạn số lượng.
                    select.dispatchEvent(
                        new Event('change', { bubbles: true })
                    );

                    // 5. Lấy vị trí ảnh tương ứng với biến thể.
                    const imageIndex = Number(
                        button.dataset.imageIndex
                    );

                    // 6. Chuyển đến ảnh tương ứng.
                    if (imageIndex >= 0
                        && gallery
                        && typeof bootstrap !== 'undefined') {

                        const carousel = bootstrap.Carousel
                            .getOrCreateInstance(gallery);

                        carousel.to(imageIndex);

                        if (imageNotice) {

                            imageNotice.textContent = '';

                        }

                    } else if (imageNotice) {

                        imageNotice.textContent = imageIndex < 0
                            ? 'Biến thể này chưa có ảnh riêng.'
                            : 'Không thể tự động chuyển ảnh.';

                    }

                });

            });

        })();

    </script>

<?php endif; ?>