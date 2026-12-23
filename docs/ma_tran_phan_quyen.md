# Ma trận phân quyền — Hệ thống Quản lý bán đồ thể thao Online (SportStock RBAC)

- **Cơ sở dữ liệu:** `QL_SportShop_Online`
- **Các vai trò:** `role_admin`, `role_sales`, `role_warehouse`
- **Nguyên tắc bảo mật:** Không dùng tài khoản `sa` trên web; chặn `SELECT/INSERT/UPDATE/DELETE` trực tiếp trên bảng gốc cho `role_sales` và `role_warehouse`; ẩn cột nhạy cảm (`GiaVon`, `LuongCoBan`) bằng View / `DENY`.

## Bảng ma trận phân quyền

| Đối tượng / Cột                   | `role_admin` |  `role_sales` (Bán hàng)  |   `role_warehouse` (Thủ kho)   | Ghi chú vấn đáp                            |
| :-------------------------------- | :----------: | :-----------------------: | :----------------------------: | :----------------------------------------- |
| `VaiTro`, `DanhMuc`, `KhachHang`  |     Full     |         `SELECT`          | `SELECT` (`VaiTro`, `DanhMuc`) | Tránh sửa danh mục/vai trò tùy tiện        |
| `NguoiDung` (bảng gốc)            |     Full     |          `DENY`           |             `DENY`             | Chặn lộ mật khẩu & thông tin nhân sự       |
| `NguoiDung.LuongCoBan`            |   Có quyền   |          `DENY`           |             `DENY`             | Cột nhạy cảm test lỗi `DENY`               |
| `SanPham` (bảng gốc)              |     Full     |          `DENY`           |             `DENY`             | Bắt buộc đi qua View/SP                    |
| `SanPham.GiaVon`                  |   Có quyền   |          `DENY`           |        Qua SP nhập kho         | Ẩn giá vốn khỏi nhân viên bán hàng         |
| `BienTheSanPham`                  |     Full     |       Qua View / SP       |         Qua View / SP          | Quản lý tồn kho theo Size/Màu              |
| `DonHangOnline`, `ChiTietDonHang` |     Full     | Qua `sp_TaoDonHangOnline` |             `DENY`             | Không tự ý sửa/xóa đơn trực tiếp           |
| `PhieuNhap`, `ChiTietPhieuNhap`   |     Full     |          `DENY`           |    Qua `sp_NhapKho_BienThe`    | Chỉ thủ kho mới nhập hàng                  |
| `AuditLog`                        |   `SELECT`   |          `DENY`           |             `DENY`             | Nhật ký kiểm toán chỉ Admin xem            |
| `vw_SanPham_CongKhai`             |   `SELECT`   |         `SELECT`          |            `SELECT`            | Ẩn `GiaVon`, hiện thông tin bán + size/màu |
| `vw_DoanhThu_DonOnline`           |   `SELECT`   |          `DENY`           |             `DENY`             | Báo cáo doanh thu cho quản trị             |
| `fn_KiemTraTonBienThe`            |  `EXECUTE`   |         `EXECUTE`         |           `EXECUTE`            | Kiểm tra tồn theo biến thể                 |
| `fn_TinhTongTienDon`              |  `EXECUTE`   |         `EXECUTE`         |               —                | Tính tổng tiền đơn                         |
| `sp_TaoDonHangOnline`             |  `EXECUTE`   |         `EXECUTE`         |             `DENY`             | Lập đơn + trừ kho có rollback              |
| `sp_HuyDonHang_HoanKho`           |  `EXECUTE`   |         `EXECUTE`         |             `DENY`             | Hủy đơn + hoàn tồn kho                     |
| `sp_NhapKho_BienThe`              |  `EXECUTE`   |          `DENY`           |           `EXECUTE`            | Nhập kho theo biến thể + cộng tồn          |
| `trg_GhiLog_GiaSanPham`           | Tự kích hoạt |       Tự kích hoạt        |          Tự kích hoạt          | Ghi log khi đổi giá sản phẩm               |
| `trg_ChanAmKho_BienThe`           | Tự kích hoạt |       Tự kích hoạt        |          Tự kích hoạt          | Chặn âm tồn kho theo size/màu              |
