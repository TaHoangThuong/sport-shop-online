<?php
$escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$money = static fn($value): string => number_format((float)$value, 0, ',', '.') . ' đ';
?>
<h2 class="fw-bold mb-4">Xác nhận đặt hàng</h2>
<?php if ($error !== ''): ?><div class="alert alert-danger"><?= $escape($error) ?></div><?php endif; ?>

<form method="POST" action="index.php?controller=order&amp;action=create" data-checkout-confirm>
    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
    <input type="hidden" name="checkout_token" value="<?= $escape($checkoutToken) ?>">

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <h5 class="fw-bold mb-3">Thông tin giao hàng</h5>
                    <label for="address" class="form-label">Địa chỉ giao hàng</label>
                    <textarea class="form-control" name="address" id="address" rows="3"
                              maxlength="250" required><?= $escape($address) ?></textarea>
                    <div class="form-text">Địa chỉ mặc định của bạn được điền sẵn. Bạn có thể sửa cho đơn này.</div>
                </div>
            </div>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <h5 class="fw-bold mb-3">Phương thức thanh toán</h5>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="radio" id="cod" name="payment_method" value="COD" checked required>
                        <label class="form-check-label" for="cod">Thanh toán khi nhận hàng (COD)</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" id="transfer" name="payment_method" value="CHUYEN_KHOAN">
                        <label class="form-check-label" for="transfer">Chuyển khoản ngân hàng (mô phỏng)</label>
                    </div>
                </div>
            </div>
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold">Sản phẩm đặt mua</div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead class="table-light">
                            <tr><th>Sản phẩm</th><th>SL</th><th class="text-end">Thành tiền</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td>
                                    <strong><?= $escape($item['TenSP']) ?></strong>
                                    <div class="small text-muted"><?= $escape($item['MauSac']) ?> · Size <?= $escape($item['Size']) ?></div>
                                    <div class="small"><?= $money($item['GiaBanHienThi']) ?>/sản phẩm</div>
                                </td>
                                <td><?= (int)$item['SoLuong'] ?></td>
                                <td class="text-end text-nowrap"><?= $money($item['ThanhTien']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h5 class="fw-bold mb-4">Tóm tắt đơn hàng</h5>
                    <div class="d-flex justify-content-between mb-2"><span>Số sản phẩm</span><strong><?= (int)$totalQuantity ?></strong></div>
                    <div class="d-flex justify-content-between mb-2"><span>Tạm tính</span><strong><?= $money($subtotal) ?></strong></div>
                    <div class="d-flex justify-content-between mb-2"><span>Phí vận chuyển</span><strong><?= $money($shippingFee) ?></strong></div>
                    <p class="form-text">25.000 đ cho sản phẩm đầu tiên, thêm 5.000 đ cho mỗi sản phẩm tiếp theo, tối đa 50.000 đ/đơn.</p>
                    <hr>
                    <span>Tổng tiền dự kiến</span>
                    <h3 class="text-primary fw-bold mb-3"><?= $money($total) ?></h3>
                    <p class="small text-muted">Giá và tồn kho được kiểm tra lại khi xác nhận đơn.</p>
                    <button type="submit" class="btn btn-primary w-100" <?= $canCreateOrder ? '' : 'disabled' ?>>Xác nhận đặt hàng</button>
                    <a class="btn btn-outline-secondary w-100 mt-2"
                       href="index.php?controller=<?= $source === 'direct' ? 'catalog' : 'cart' ?>&amp;action=index">Quay lại</a>
                </div>
            </div>
        </div>
    </div>
</form>
