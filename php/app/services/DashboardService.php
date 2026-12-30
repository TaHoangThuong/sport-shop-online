<?php

require_once __DIR__ . '/../libs/DbConnection.php';
require_once __DIR__ . '/../libs/Session.php';
require_once __DIR__ . '/../models/AuditLog.php';

// Service tổng hợp doanh thu, thống kê KPI và tra cứu AuditLog.
// Chỉ dành cho Admin và chỉ thực hiện truy vấn SELECT.
class DashboardService
{
    private PDO $db;

    public function __construct(string $role = 'ADMIN')
    {
        // Kiểm tra quyền truy cập báo cáo.
        if ($role !== 'ADMIN' || !Session::hasRole('ADMIN')) {

            throw new InvalidArgumentException(
                'Bạn không có quyền xem báo cáo và nhật ký hệ thống.'
            );
        }

        // Kết nối CSDL bằng tài khoản SQL Login của Admin.
        $this->db = DbConnection::connect($role);
    }

    // ==================================================
    // 1. TỔNG HỢP CÁC CHỈ SỐ KPI
    // ==================================================

    public function getKpis(
        ?string $fromDate = null,
        ?string $toDate = null
    ): array {

        // Tạo điều kiện lọc theo ngày đặt hàng.
        [$condition, $params] = $this->dateFilter(
            'NgayDat',
            $fromDate,
            $toDate
        );

        // View vw_DoanhThu_DonOnline chỉ chứa đơn hàng đã giao.
        $sql = "
            SELECT
                COUNT(*) AS SoDonDaGiao,

                ISNULL(
                    SUM(CAST(TongSoLuong AS BIGINT)), 0
                ) AS TongSoLuong,

                ISNULL(
                    SUM(DoanhThuSanPham), 0
                ) AS DoanhThuSanPham,

                ISNULL(
                    SUM(PhiShip), 0
                ) AS TongPhiShip,

                ISNULL(
                    SUM(TongThanhToan), 0
                ) AS TongThanhToan

            FROM dbo.vw_DoanhThu_DonOnline

            WHERE 1 = 1
        " . $condition;

        $stmt = $this->db->prepare($sql);

        $stmt->execute($params);

        // Trả về một mảng chứa các chỉ số KPI.
        return $stmt->fetch();
    }

    // ==================================================
    // 2. THỐNG KÊ DOANH THU THEO NGÀY
    // ==================================================

    public function getRevenueByDay(
        ?string $fromDate = null,
        ?string $toDate = null
    ): array {

        [$condition, $params] = $this->dateFilter(
            'NgayDat',
            $fromDate,
            $toDate
        );

        // Gom nhóm các đơn đã giao theo ngày đặt hàng.
        // Kết quả dùng để hiển thị biểu đồ doanh thu.
        $sql = "
            SELECT
                CONVERT(DATE, NgayDat) AS Ngay,

                COUNT(*) AS SoDonDaGiao,

                ISNULL(
                    SUM(CAST(TongSoLuong AS BIGINT)), 0
                ) AS TongSoLuong,

                ISNULL(
                    SUM(DoanhThuSanPham), 0
                ) AS DoanhThuSanPham,

                ISNULL(
                    SUM(PhiShip), 0
                ) AS TongPhiShip,

                ISNULL(
                    SUM(TongThanhToan), 0
                ) AS TongThanhToan

            FROM dbo.vw_DoanhThu_DonOnline

            WHERE 1 = 1
        " . $condition . "

            GROUP BY CONVERT(DATE, NgayDat)

            ORDER BY Ngay ASC
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute($params);

        // Mỗi dòng dữ liệu tương ứng với một ngày có đơn đã giao.
        return $stmt->fetchAll();
    }

    // ==================================================
    // 3. LẤY DANH SÁCH ĐƠN HÀNG ĐÃ GIAO
    // ==================================================

    public function getRevenueOrders(
        ?string $fromDate = null,
        ?string $toDate = null
    ): array {

        [$condition, $params] = $this->dateFilter(
            'NgayDat',
            $fromDate,
            $toDate
        );

        // Lấy thông tin doanh thu của từng đơn hàng đã giao.
        $sql = "
            SELECT
                MaDH,
                NgayDat,
                MaKH,
                MaNV_XuLy,
                SoMatHang,
                TongSoLuong,
                DoanhThuSanPham,
                PhiShip,
                TongThanhToan

            FROM dbo.vw_DoanhThu_DonOnline

            WHERE 1 = 1
        " . $condition . "

            ORDER BY NgayDat DESC, MaDH DESC
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute($params);

        // Trả về mảng dữ liệu báo cáo vì kết quả
        // có các thuộc tính tổng hợp riêng của View doanh thu.
        return $stmt->fetchAll();
    }

    // ==================================================
    // 4. TRA CỨU NHẬT KÝ AUDIT LOG
    // ==================================================

    public function getAuditLogs(
        ?string $fromDate = null,
        ?string $toDate = null,
        string $keyword = '',
        string $action = ''
    ): array {

        // Lọc theo thời gian phát sinh nhật ký.
        [$condition, $params] = $this->dateFilter(
            'ThoiGian',
            $fromDate,
            $toDate
        );

        // Giới hạn 200 bản ghi mới nhất thỏa điều kiện lọc.
        $sql = "
            SELECT TOP (200)
                MaLog,
                ThoiGian,
                SqlUser,
                DoiTuong,
                HanhDong,
                GiaTriCu,
                GiaTriMoi

            FROM dbo.AuditLog

            WHERE 1 = 1
        " . $condition;

        $keyword = trim($keyword);

        $action = strtoupper(trim($action));

        // Tìm kiếm theo tài khoản SQL Login hoặc đối tượng thay đổi.
        if ($keyword !== '') {

            // Xử lý các ký tự đặc biệt trong LIKE.
            $search = '%' . strtr($keyword, [
                '[' => '[[]',
                '%' => '[%]',
                '_' => '[_]'
            ]) . '%';

            $sql .= "
                AND (
                    SqlUser LIKE ?
                    OR DoiTuong LIKE ?
                )
            ";

            $params[] = $search;
            $params[] = $search;
        }

        // Lọc theo hành động INSERT hoặc UPDATE.
        if ($action !== '') {

            if (!in_array($action, ['INSERT', 'UPDATE'], true)) {

                throw new InvalidArgumentException(
                    'Hành động nhật ký không hợp lệ.'
                );
            }

            $sql .= " AND HanhDong = ?";

            $params[] = $action;
        }

        // Hiển thị nhật ký mới nhất trước.
        $sql .= "
            ORDER BY ThoiGian DESC, MaLog DESC
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute($params);

        $logs = [];

        // Chuyển từng dòng dữ liệu thành đối tượng AuditLog.
        foreach ($stmt->fetchAll() as $row) {

            $logs[] = new AuditLog($row);
        }

        return $logs;
    }

    // ==================================================
    // 5. TẠO ĐIỀU KIỆN LỌC THEO KHOẢNG THỜI GIAN
    // ==================================================

    private function dateFilter(
        string $column,
        ?string $fromDate,
        ?string $toDate
    ): array {

        // Chỉ sử dụng hai tên cột được xác định trong Service.
        // Không nhận trực tiếp tên cột từ URL hoặc biểu mẫu.
        if (!in_array($column, ['NgayDat', 'ThoiGian'], true)) {

            throw new InvalidArgumentException(
                'Cột thời gian không hợp lệ.'
            );
        }

        // Chuẩn hóa dữ liệu ngày.
        $fromDate = trim($fromDate ?? '');
        $toDate = trim($toDate ?? '');

        // Kiểm tra ngày hợp lệ.
        $this->checkDate($fromDate);
        $this->checkDate($toDate);

        // Kiểm tra khoảng thời gian.
        if ($fromDate !== ''
            && $toDate !== ''
            && $fromDate > $toDate) {

            throw new InvalidArgumentException(
                'Từ ngày không được lớn hơn đến ngày.'
            );
        }

        $condition = '';
        $params = [];

        // Lọc từ ngày bắt đầu.
        if ($fromDate !== '') {

            $condition .= "
                AND CONVERT(DATE, $column) >= CONVERT(DATE, ?, 23)
            ";

            $params[] = $fromDate;
        }

        // Lọc đến hết ngày kết thúc.
        if ($toDate !== '') {

            $condition .= "
                AND CONVERT(DATE, $column) <= CONVERT(DATE, ?, 23)
            ";

            $params[] = $toDate;
        }

        // Trả về điều kiện SQL và các tham số tương ứng.
        return [$condition, $params];
    }

    // ==================================================
    // 6. KIỂM TRA ĐỊNH DẠNG NGÀY
    // ==================================================

    private function checkDate(string $date): void
    {
        // Bỏ trống nghĩa là không giới hạn thời gian.
        if ($date === '') {
            return;
        }

        // Ngày phải có định dạng YYYY-MM-DD.
        if (!preg_match(
            '/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D',
            $date
        )) {

            throw new InvalidArgumentException(
                'Ngày phải có định dạng YYYY-MM-DD.'
            );
        }

        // Tách năm, tháng và ngày.
        [$year, $month, $day] = explode('-', $date);

        // Kiểm tra ngày có tồn tại trong lịch hay không.
        // Kiểu DATETIME của SQL Server bắt đầu từ 1753-01-01.
        if (!checkdate(
            (int)$month,
            (int)$day,
            (int)$year
        ) || $date < '1753-01-01') {

            throw new InvalidArgumentException(
                'Ngày không hợp lệ.'
            );
        }
    }
}
