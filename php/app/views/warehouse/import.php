<!-- View nhập kho dành cho Admin và Warehouse.
     WarehouseController tự sử dụng layout admin.php. -->

<!-- Tiêu đề trang -->
<div class="d-flex justify-content-between align-items-center
            flex-wrap gap-3 mb-4">

    <div>

        <h2 class="fw-bold mb-1">
            Nhập kho
        </h2>

        <p class="text-secondary mb-0">
            Lập phiếu nhập kho theo từng biến thể sản phẩm.
        </p>

    </div>

    <div class="d-flex flex-wrap gap-2">

        <a href="index.php?controller=warehouse&action=inventory"
           class="btn btn-outline-primary">

            Quản lý tồn kho

        </a>

        <a href="index.php?controller=warehouse&action=history"
           class="btn btn-outline-secondary">

            Lịch sử nhập kho

        </a>

    </div>

</div>

<!-- Thông báo thành công -->
<?php if ($success !== ''): ?>

    <div class="alert alert-success">
        <?= htmlspecialchars($success) ?>
    </div>

<?php endif; ?>

<!-- Thông báo lỗi -->
<?php if ($error !== ''): ?>

    <div class="alert alert-danger">
        <?= htmlspecialchars($error) ?>
    </div>

<?php endif; ?>

<!-- Trường hợp không có biến thể được phép nhập kho -->
<?php if (empty($variants)): ?>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body text-center py-5">

            <h5 class="fw-bold">
                Chưa có biến thể được phép nhập kho
            </h5>

            <p class="text-secondary">
                Chỉ được nhập kho những sản phẩm và biến thể
                đang hoạt động.
            </p>

            <a href="index.php?controller=warehouse&action=inventory"
               class="btn btn-primary">

                Quay lại tồn kho

            </a>

        </div>
    </div>

<?php else: ?>

    <!-- Form nhập kho gửi POST đến phương thức import().
         Mã nhân viên lấy từ Session.
         Tổng tiền và tồn kho được xử lý bởi Stored Procedure. -->
    <form method="POST"
          action="index.php?controller=warehouse&action=import">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars($csrfToken) ?>">

        <div class="row g-4">

            <!-- CỘT TRÁI: THÔNG TIN NHẬP KHO -->
            <div class="col-12 col-lg-7">

                <!-- Thông tin phiếu nhập -->
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-4">
                            Thông tin phiếu nhập
                        </h5>

                        <!-- Nhà cung cấp -->
                        <div class="mb-4">

                            <label for="supplier"
                                   class="form-label fw-semibold">

                                Nhà cung cấp

                            </label>

                            <input type="text"
                                   class="form-control"
                                   id="supplier"
                                   name="supplier"
                                   maxlength="150"
                                   placeholder="Nhập tên nhà cung cấp..."
                                   required>

                        </div>

                        <!-- Chọn biến thể nhập kho -->
                        <div class="mb-3">

                            <label for="variant_id"
                                   class="form-label fw-semibold">

                                Biến thể sản phẩm

                            </label>

                            <select class="form-select"
                                    id="variant_id"
                                    name="variant_id"
                                    required>

                                <option value="">
                                    -- Chọn biến thể nhập kho --
                                </option>

                                <?php foreach ($variants as $variant): ?>

                                    <option value="<?= $variant->MaBienThe ?>"
                                            data-stock="<?= $variant->SoLuongTon ?>"
                                            <?= $selectedVariantId === $variant->MaBienThe
                                                ? 'selected' : '' ?>>

                                        <?= htmlspecialchars($variant->TenSP) ?>

                                        | <?= htmlspecialchars($variant->SKU_BienThe) ?>

                                        | Size <?= htmlspecialchars($variant->Size) ?>

                                        | <?= htmlspecialchars($variant->MauSac) ?>

                                        | Tồn: <?= $variant->SoLuongTon ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <div class="form-text">
                                Biến thể hết hàng vẫn có thể được nhập thêm.
                            </div>

                        </div>

                    </div>
                </div>

                <!-- Số lượng và đơn giá nhập -->
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-4">
                            Số lượng và đơn giá nhập
                        </h5>

                        <!-- Số lượng nhập -->
                        <div class="mb-4">

                            <label for="quantity"
                                   class="form-label fw-semibold">

                                Số lượng nhập

                            </label>

                            <input type="number"
                                   class="form-control"
                                   id="quantity"
                                   name="quantity"
                                   min="1"
                                   max="2147483647"
                                   step="1"
                                   value="1"
                                   required>

                            <div class="form-text">
                                Số lượng nhập phải là số nguyên dương.
                            </div>

                        </div>

                        <!-- Đơn giá nhập -->
                        <div class="mb-3">

                            <label for="unit_cost"
                                   class="form-label fw-semibold">

                                Đơn giá nhập

                            </label>

                            <!-- Sử dụng kiểu text để giữ chính xác
                                 dữ liệu DECIMAL khi gửi lên Controller. -->
                            <div class="input-group">

                                <input type="text"
                                       class="form-control"
                                       id="unit_cost"
                                       name="unit_cost"
                                       inputmode="decimal"
                                       maxlength="19"
                                       pattern="[0-9]{1,16}(\.[0-9]{1,2})?"
                                       placeholder="Ví dụ: 150000"
                                       required>

                                <span class="input-group-text">
                                    ₫
                                </span>

                            </div>

                            <div class="form-text">
                                Đơn giá không âm, sử dụng dấu chấm cho
                                phần thập phân, tối đa 2 chữ số.
                            </div>

                        </div>

                    </div>
                </div>

            </div>

            <!-- CỘT PHẢI: TÓM TẮT PHIẾU NHẬP -->
            <div class="col-12 col-lg-5">

                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-4">
                            Tóm tắt phiếu nhập
                        </h5>

                        <!-- Tồn kho hiện tại -->
                        <div class="d-flex justify-content-between mb-3">

                            <span class="text-secondary">
                                Tồn kho hiện tại
                            </span>

                            <strong id="current_stock">
                                --
                            </strong>

                        </div>

                        <!-- Số lượng nhập -->
                        <div class="d-flex justify-content-between mb-3">

                            <span class="text-secondary">
                                Số lượng nhập
                            </span>

                            <strong id="import_quantity">
                                --
                            </strong>

                        </div>

                        <!-- Tồn kho dự kiến -->
                        <div class="d-flex justify-content-between mb-3">

                            <span class="text-secondary">
                                Tồn kho sau khi nhập
                            </span>

                            <strong class="text-success"
                                    id="estimated_stock">

                                --

                            </strong>

                        </div>

                        <hr>

                        <!-- Tổng tiền nhập dự kiến -->
                        <p class="text-secondary mb-2">
                            Tổng tiền nhập dự kiến
                        </p>

                        <h3 class="fw-bold text-success text-break mb-3"
                            id="estimated_cost">

                            --

                        </h3>

                        <div class="alert alert-info small">

                            Khi xác nhận nhập kho, hệ thống sẽ tạo phiếu nhập,
                            tăng số lượng tồn kho và cập nhật giá vốn
                            thông qua Stored Procedure.

                        </div>

                        <!-- Nút xác nhận nhập kho -->
                        <button type="submit"
                                class="btn btn-primary btn-lg w-100"
                                id="submit_import">

                            Xác nhận nhập kho

                        </button>

                        <!-- Nút quay lại -->
                        <a href="index.php?controller=warehouse&action=inventory"
                           class="btn btn-outline-secondary w-100 mt-2">

                            Quay lại tồn kho

                        </a>

                    </div>
                </div>

            </div>

        </div>

    </form>

    <!-- JavaScript hỗ trợ tính tồn kho và tổng tiền dự kiến.
         Chỉ dùng để hiển thị, không thay thế xử lý tại SQL Server. -->
    <script>

        const variantSelect = document.getElementById('variant_id');
        const quantityInput = document.getElementById('quantity');
        const unitCostInput = document.getElementById('unit_cost');

        const currentStockText = document.getElementById('current_stock');
        const importQuantityText = document.getElementById('import_quantity');
        const estimatedStockText = document.getElementById('estimated_stock');
        const estimatedCostText = document.getElementById('estimated_cost');

        const submitButton = document.getElementById('submit_import');

        // Định dạng số theo kiểu Việt Nam.
        function formatNumber(value) {
            return value.toLocaleString('vi-VN', {
                maximumFractionDigits: 2
            });
        }

        // Cập nhật thông tin tóm tắt phiếu nhập.
        function updateSummary() {

            const selectedOption =
                variantSelect.options[variantSelect.selectedIndex];

            // Nếu chưa chọn biến thể.
            if (selectedOption.value === '') {

                currentStockText.textContent = '--';
                importQuantityText.textContent = '--';
                estimatedStockText.textContent = '--';
                estimatedCostText.textContent = '--';

                quantityInput.max = 2147483647;
                submitButton.disabled = true;

                return;
            }

            // Lấy tồn kho hiện tại của biến thể đã chọn.
            const currentStock = Number(selectedOption.dataset.stock);

            // Lấy số lượng và đơn giá nhập.
            const quantity = Number(quantityInput.value);
            const unitCost = Number(unitCostInput.value);

            // Giới hạn số lượng để tránh vượt kiểu INT của SQL Server.
            const maxQuantity = 2147483647 - currentStock;

            quantityInput.max = maxQuantity;

            // Kiểm tra số lượng.
            const validQuantity = Number.isInteger(quantity)
                && quantity >= 1
                && quantity <= maxQuantity;

            // Kiểm tra đơn giá theo DECIMAL(18,2).
            const validCost =
                /^[0-9]{1,16}(\.[0-9]{1,2})?$/.test(unitCostInput.value);

            // Hiển thị tồn kho hiện tại.
            currentStockText.textContent = formatNumber(currentStock);

            // Hiển thị số lượng nhập.
            importQuantityText.textContent = validQuantity
                ? formatNumber(quantity)
                : '--';

            // Tính tồn kho dự kiến sau khi nhập.
            estimatedStockText.textContent = validQuantity
                ? formatNumber(currentStock + quantity)
                : '--';

            // Tính tổng tiền nhập dự kiến.
            estimatedCostText.textContent = validQuantity && validCost
                ? formatNumber(quantity * unitCost) + ' ₫'
                : '--';

            // Chỉ bật nút nhập kho khi số lượng và đơn giá hợp lệ.
            submitButton.disabled = !(validQuantity && validCost);
        }

        // Cập nhật khi người dùng thay đổi dữ liệu.
        variantSelect.addEventListener('change', updateSummary);
        quantityInput.addEventListener('input', updateSummary);
        unitCostInput.addEventListener('input', updateSummary);

        // Khởi tạo thông tin tóm tắt.
        updateSummary();

    </script>

<?php endif; ?>