/* SportShop Online: tương tác dùng chung. Nạp sau Bootstrap bundle. */
document.addEventListener("DOMContentLoaded", () => {
  initTooltips();
  activeMenu();
  initVariantForms();
  initCartSelection();
  initLiveFilters();
  initPos();
  autoDismissAlerts();
});

function shopMoney(value) {
  return (
    Number(value).toLocaleString("vi-VN", { maximumFractionDigits: 0 }) + " đ"
  );
}

function initTooltips(root = document) {
  if (typeof bootstrap === "undefined") return;
  root
    .querySelectorAll('[data-bs-toggle="tooltip"]')
    .forEach((el) => bootstrap.Tooltip.getOrCreateInstance(el));
}

function activeMenu() {
  const current = new URLSearchParams(location.search);
  document
    .querySelectorAll(".navbar .nav-link, aside .list-group-item")
    .forEach((link) => {
      const url = new URL(link.href, location.href);
      if (
        url.origin === location.origin &&
        url.pathname.endsWith("/index.php") &&
        (url.searchParams.get("controller") || "home") ===
          (current.get("controller") || "home") &&
        (url.searchParams.get("action") || "index") ===
          (current.get("action") || "index")
      ) {
        link.classList.add("active");
        link.setAttribute("aria-current", "page");
      }
    });
}

// Thông báo nổi, chỉ hiển thị text (không chèn HTML từ dữ liệu trả về).
let noticeTimer;
function notifyShop(message, success = true) {
  let notice = document.getElementById("shop-notice");
  if (!notice) {
    notice = document.createElement("div");
    notice.id = "shop-notice";
    notice.setAttribute("role", "status");
    document.body.appendChild(notice);
  }
  notice.className =
    "alert shadow shop-notice " + (success ? "alert-success" : "alert-danger");
  notice.textContent = message;
  notice.hidden = false;
  clearTimeout(noticeTimer);
  noticeTimer = setTimeout(() => {
    notice.hidden = true;
  }, 4000);
}

function autoDismissAlerts(root = document) {
  root.querySelectorAll('.alert[data-auto-dismiss="true"]').forEach((el) => {
    setTimeout(() => {
      if (!el.isConnected) return;
      if (typeof bootstrap !== "undefined")
        bootstrap.Alert.getOrCreateInstance(el).close();
      else el.remove();
    }, 5000);
  });
}

// Cập nhật giá/tồn kho theo option biến thể đã chọn.
function initVariantForms(root = document) {
  root.querySelectorAll("[data-variant-form]").forEach((form) => {
    if (form.dataset.initialized) return;
    form.dataset.initialized = "1";
    const select = form.querySelector('[name="variant_id"]');
    const quantity = form.querySelector('[name="quantity"]');
    const price = form.querySelector("[data-variant-price]");
    const hint = form.querySelector("[data-stock-hint]");
    const update = () => {
      const option = select.selectedOptions[0];
      const selected = option && option.value !== "" && !option.disabled;
      const stock = selected ? Number(option.dataset.stock) : 0;
      if (selected && price)
        price.textContent = shopMoney(option.dataset.price);
      if (hint)
        hint.textContent = selected
          ? "Tồn kho: " + stock
          : "Chọn màu và size để xem tồn kho.";
      if (quantity) {
        if (selected) {
          quantity.max = stock;
          if (Number(quantity.value) > stock)
            quantity.value = Math.max(1, stock);
        } else quantity.removeAttribute("max");
      }
      const qty = quantity ? Number(quantity.value) : 1;
      form.querySelectorAll("[data-purchase-button]").forEach((button) => {
        button.disabled =
          form.dataset.sending === "1" ||
          !selected ||
          !Number.isInteger(qty) ||
          qty < 1 ||
          qty > stock;
      });
    };
    select.addEventListener("change", update);
    if (quantity) quantity.addEventListener("input", update);
    form.addEventListener("cart:updated", update);
    update();
  });
}

// Quick add: tái sử dụng form lựa chọn biến thể ở trang chi tiết,
// không cần gọi thêm CSDL cho từng thẻ sản phẩm ở trang chủ.
document.addEventListener("click", async (event) => {
  const link = event.target.closest("[data-quick-add]");
  if (!link || typeof bootstrap === "undefined" || !window.fetch) return;
  if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
  event.preventDefault();
  if (link.dataset.loading || document.getElementById("quick-add-modal"))
    return;
  link.dataset.loading = "1";

  try {
    const response = await fetch(link.href, {
      credentials: "same-origin",
      cache: "no-store",
    });
    if (!response.ok) throw new Error("Không thể tải biến thể.");
    const remote = new DOMParser().parseFromString(
      await response.text(),
      "text/html",
    );
    const remoteForm = remote.querySelector("#product-purchase[data-cart-add]");
    if (!remoteForm) throw new Error("Sản phẩm không còn khả dụng.");

    const modalEl = document.createElement("div");
    modalEl.id = "quick-add-modal";
    modalEl.className = "modal fade";
    modalEl.tabIndex = -1;
    modalEl.setAttribute("aria-labelledby", "quick-add-title");
    modalEl.innerHTML =
      '<div class="modal-dialog modal-dialog-centered"><div class="modal-content">' +
      '<div class="modal-header"><h5 class="modal-title" id="quick-add-title"></h5>' +
      '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>' +
      '<div class="modal-body"></div></div></div>';

    modalEl.querySelector(".modal-title").textContent =
      remote.querySelector("#productTitle")?.textContent || "Chọn biến thể";
    const form = document.importNode(remoteForm, true);
    form.querySelector("[data-buy-now]")?.remove();
    form.querySelector('[name="return_page"]').value =
      (new URLSearchParams(location.search).get("controller") || "home") ===
      "home"
        ? "home"
        : "catalog";

    modalEl.querySelector(".modal-body").appendChild(form);
    document.body.appendChild(modalEl);
    initVariantForms(modalEl);
    modalEl.addEventListener("hidden.bs.modal", () => modalEl.remove(), {
      once: true,
    });
    bootstrap.Modal.getOrCreateInstance(modalEl).show();
  } catch (error) {
    notifyShop(
      "Không tải được lựa chọn. Hãy mở trang chi tiết sản phẩm.",
      false,
    );
  } finally {
    delete link.dataset.loading;
  }
});

// Xử lý form cả trước và sau khi kết quả bộ lọc được cập nhật.
document.addEventListener("submit", async (event) => {
  const form = event.target;
  if (!(form instanceof HTMLFormElement) || event.defaultPrevented) return;

  if (form.matches("[data-live-filter]")) {
    // Khi AJAX lỗi, cho phép nút tìm kiếm gửi GET thông thường.
    if (form.dataset.liveFailed === "1") return;
    event.preventDefault();
    scheduleFilter(form, 0);
    return;
  }

  if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
    event.preventDefault();
    return;
  }

  if (form.matches(".needs-validation") && !form.checkValidity()) {
    event.preventDefault();
    form.classList.add("was-validated");
    form.reportValidity();
    return;
  }

  // "Đặt hàng" là POST bình thường tới buyNow, không phải AJAX thêm giỏ.
  if (
    form.matches("[data-cart-add]") &&
    !event.submitter?.matches("[data-buy-now]")
  ) {
    event.preventDefault();
    if (form.dataset.sending) return;
    form.dataset.sending = "1";
    form.dispatchEvent(new Event("cart:updated"));

    try {
      const response = await fetch(form.getAttribute("action") || "index.php", {
        method: "POST",
        body: new FormData(form),
        credentials: "same-origin",
        headers: { Accept: "application/json" },
      });
      const data = await response.json();
      if (!response.ok || !data.success)
        throw new Error(data.message || "Không thể thêm vào giỏ.");
      notifyShop(data.message, true);
      const modal = form.closest(".modal");
      if (modal && typeof bootstrap !== "undefined")
        bootstrap.Modal.getInstance(modal)?.hide();
    } catch (error) {
      notifyShop(
        error instanceof SyntaxError
          ? "Không thể thêm vào giỏ. Hãy tải lại trang."
          : error.message,
        false,
      );
    } finally {
      delete form.dataset.sending;
      form.dispatchEvent(new Event("cart:updated"));
    }
  } else if (form.matches("[data-checkout-confirm]")) {
    if (form.dataset.sending) event.preventDefault();
    else {
      form.dataset.sending = "1";
      const button = form.querySelector('button[type="submit"]');
      if (button) button.disabled = true;
    }
  }
});

window.addEventListener("pageshow", () => {
  document.querySelectorAll("[data-checkout-confirm]").forEach((form) => {
    if (form.dataset.sending) {
      delete form.dataset.sending;
      const button = form.querySelector('button[type="submit"]');
      if (button) button.disabled = false;
    }
  });
});

// Tính tạm tiền giỏ hàng theo các checkbox; máy chủ sẽ kiểm tra lại.
function initCartSelection() {
  const root = document.querySelector("[data-cart-selection]");
  if (!root) return;
  const all = root.querySelector("[data-cart-all]");
  const choices = [
    ...root.querySelectorAll("[data-cart-choice]:not(:disabled)"),
  ];
  const button = root.querySelector("[data-cart-checkout]");
  const update = () => {
    const checked = choices.filter((el) => el.checked);
    root.querySelector("[data-selected-qty]").textContent = checked.reduce(
      (sum, el) => sum + Number(el.dataset.quantity),
      0,
    );
    root.querySelector("[data-selected-total]").textContent = shopMoney(
      checked.reduce((sum, el) => sum + Number(el.dataset.amount), 0),
    );
    button.disabled = checked.length === 0;
    all.checked = choices.length > 0 && checked.length === choices.length;
    all.indeterminate = checked.length > 0 && checked.length < choices.length;
    all.disabled = choices.length === 0;
  };
  all.addEventListener("change", () => {
    choices.forEach((el) => {
      el.checked = all.checked;
    });
    update();
  });
  choices.forEach((el) => el.addEventListener("change", update));
  update();
}

// Bộ lọc: gọi lại Controller qua GET, chỉ thay vùng data-live-part.
// Giữ form đang gõ và cả các biểu mẫu thêm/sửa khác trên trang.
const filterState = new WeakMap();
function initLiveFilters() {
  document.querySelectorAll("form[data-live-filter]").forEach((form) => {
    if (filterState.has(form)) return;
    const status = document.createElement("div");
    status.className = "small text-secondary col-12 live-filter-status";
    status.setAttribute("role", "status");
    form.appendChild(status);
    filterState.set(form, { status, timer: null, request: null, version: 0 });
    form.classList.add("live-ready");
  });
}

function scheduleFilter(form, delay = 300) {
  if (!filterState.has(form)) initLiveFilters();
  const state = filterState.get(form);
  if (!state) return;
  clearTimeout(state.timer);
  state.request?.abort();
  state.version++;
  if (!form.checkValidity()) {
    state.status.textContent = "Kiểm tra điều kiện lọc.";
    return;
  }
  const version = state.version;
  state.status.textContent = "Đang lọc…";
  state.timer = setTimeout(() => loadFilter(form, state, version), delay);
}

async function loadFilter(form, state, version) {
  const url = new URL(
    form.getAttribute("action") || "index.php",
    location.href,
  );

  url.search = new URLSearchParams(new FormData(form)).toString();

  state.request = new AbortController();
  try {
    const response = await fetch(url, {
      credentials: "same-origin",
      cache: "no-store",
      signal: state.request.signal,
    });
    if (version !== state.version) return;
    if (response.redirected) {
      // Phiên đăng nhập hết hạn hoặc máy chủ yêu cầu điều hướng.
      location.assign(response.url);
      return;
    }
    if (!response.ok && response.status !== 400)
      throw new Error("HTTP " + response.status);
    const remote = new DOMParser().parseFromString(
      await response.text(),
      "text/html",
    );
    if (version !== state.version) return;

    const current = [...document.querySelectorAll("[data-live-part]")];
    const parts = new Map(
      [...remote.querySelectorAll("[data-live-part]")].map((el) => [
        el.dataset.livePart,
        el,
      ]),
    );
    if (
      !current.length ||
      !current.every((el) => parts.has(el.dataset.livePart))
    ) {
      throw new Error("Không tìm thấy vùng kết quả.");
    }
    current.forEach((el) => {
      el.replaceWith(document.importNode(parts.get(el.dataset.livePart), true));
    });

    history.replaceState(null, "", url.href);
    state.status.textContent = response.ok ? "" : "Kiểm tra điều kiện lọc.";
    delete form.dataset.liveFailed;
    form.classList.add("live-ready");
    initTooltips();
    initVariantForms();
    initPos();
    autoDismissAlerts();
  } catch (error) {
    if (error.name !== "AbortError" && version === state.version) {
      console.error("Lỗi bộ lọc:", error);
      state.status.textContent =
        "Không tải được kết quả (" +
        error.message +
        "). Bạn có thể bấm nút tìm kiếm để thử lại.";
      form.dataset.liveFailed = "1";
      form.classList.remove("live-ready");
    }
  }
}

document.addEventListener("input", (event) => {
  const form = event.target.closest("form[data-live-filter]");
  if (
    form &&
    event.target.matches(
      'input[type="search"], input[type="text"], input[type="number"]',
    )
  ) {
    scheduleFilter(form, 300);
  }
});
document.addEventListener("change", (event) => {
  const form = event.target.closest("form[data-live-filter]");
  if (form) scheduleFilter(form, 0);
});
document.addEventListener("click", (event) => {
  const reset = event.target.closest("[data-live-reset]");
  if (reset) {
    const form = reset.closest("form[data-live-filter]");
    if (!form) return;
    event.preventDefault();
    const params = new URL(reset.href, location.href).searchParams;
    [...form.elements].forEach((field) => {
      if (field.name && field.type !== "hidden" && field.type !== "submit") {
        field.value = params.get(field.name) || "";
      }
    });
    scheduleFilter(form, 0);
  }
  const toggle = event.target.closest("[data-toggle-password]");
  if (toggle) {
    const input = document.getElementById(toggle.dataset.togglePassword);
    if (!input) return;
    const visible = input.type === "password";
    input.type = visible ? "text" : "password";
    toggle.textContent = visible ? "Ẩn mật khẩu" : "Hiện mật khẩu";
    toggle.setAttribute("aria-pressed", String(visible));
  }
});

// Tự động điền địa chỉ khi chọn khách hàng thành viên.
function initPosCustomers() {
  const select = document.getElementById("customer_id");
  const address = document.getElementById("address");

  // Kiểm tra các phần tử cần thiết.
  if (!select || !address || select.dataset.initialized) {
    return;
  }

  select.dataset.initialized = "1";

  // Khi chọn khách hàng, lấy địa chỉ mặc định.
  select.addEventListener("change", () => {
    const option = select.selectedOptions[0];

    address.value = option?.dataset.address || "";
  });
}

function initPos() {
  initPosCustomers();
  const button = document.getElementById("create_order");
  if (!button || button.dataset.initialized) return;
  button.dataset.initialized = "1";
  const variant = document.getElementById("variant_id");
  const quantity = document.getElementById("quantity");
  const stockHint = document.getElementById("stock_hint");
  const shipping = Number(
    document.getElementById("shipping_fee").dataset.value,
  );
  const unit = document.getElementById("unit_price");
  const subtotal = document.getElementById("subtotal");
  const total = document.getElementById("estimated_total");
  const update = () => {
    const option = variant.selectedOptions[0];
    const selected = option && option.value !== "";
    const stock = selected ? Number(option.dataset.stock) : 0;
    const price = selected ? Number(option.dataset.price) : 0;
    const count = Number(quantity.value);
    if (selected) quantity.max = stock;
    else quantity.removeAttribute("max");
    stockHint.textContent = selected
      ? "Tồn kho hiện tại: " + stock
      : "Chọn biến thể để xem tồn kho.";
    unit.textContent = selected ? shopMoney(price) : "—";
    const valid =
      selected && Number.isInteger(count) && count >= 1 && count <= stock;
    subtotal.textContent = valid ? shopMoney(price * count) : "—";
    total.textContent = valid ? shopMoney(price * count + shipping) : "—";
    button.disabled = !valid;
  };
  variant.addEventListener("change", update);
  quantity.addEventListener("input", update);
  update();
}
