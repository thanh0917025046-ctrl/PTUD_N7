<?php
include_once __DIR__ . '/mKetnoi.php';

class clsMDanhMuc {
    private function ensurePaymentTable($c) {
        $c->query("CREATE TABLE IF NOT EXISTS thanhtoan_donhang (
            MaThanhToan INT AUTO_INCREMENT PRIMARY KEY,
            SoDonHang VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
            MaKH VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
            SoTienThu DECIMAL(18,2) NOT NULL,
            NgayThanhToan DATE NOT NULL,
            PhuongThuc VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'Tiền mặt',
            NoiDung VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT '',
            CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_sodonhang (SoDonHang),
            INDEX idx_makh (MaKH),
            INDEX idx_ngay (NgayThanhToan)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $c->query("ALTER TABLE thanhtoan_donhang CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    }

    function getDanhMuc() {
        $p = new clsKetnoi();
        $c = $p->moketnoi();
        $sql = "SELECT dm.*, COUNT(hh.MaHang) AS SoMatHang
                FROM danhmuchang dm
                LEFT JOIN hanghoa hh ON hh.MaDanhMuc COLLATE utf8mb4_general_ci = dm.MaDanhMuc COLLATE utf8mb4_general_ci
                GROUP BY dm.MaDanhMuc
                ORDER BY dm.MaDanhMuc";
        $rows = $c->query($sql)->fetch_all(MYSQLI_ASSOC);
        $p->dongketnoi($c);
        return $rows;
    }

    function layDanhMuc() {
        return $this->getDanhMuc();
    }

    function addDanhMuc($ma, $ten, $mota, $trangthai) {
        $ma = trim($ma);
        $ten = trim($ten);
        $mota = trim($mota);
        if ($ma === '' || $ten === '') {
            return ['ok' => false, 'message' => 'Mã danh mục và tên danh mục không được để trống.'];
        }
        if (!in_array($trangthai, ['Hoạt động', 'Ngừng hoạt động'], true)) {
            $trangthai = 'Hoạt động';
        }

        $p = new clsKetnoi();
        $c = null;
        try {
            $c = $p->moketnoi();
            $stmt = $c->prepare("SELECT COUNT(*) AS c FROM danhmuchang WHERE MaDanhMuc = ? OR LOWER(ChungLoai) = LOWER(?)");
            $stmt->bind_param('ss', $ma, $ten);
            $stmt->execute();
            $exists = (int)$stmt->get_result()->fetch_assoc()['c'];
            $stmt->close();

            if ($exists > 0) {
                throw new Exception('Mã hoặc tên danh mục đã tồn tại.');
            }

            $stmt = $c->prepare("INSERT INTO danhmuchang(MaDanhMuc, ChungLoai, MoTa, TrangThai) VALUES(?, ?, ?, ?)");
            $stmt->bind_param('ssss', $ma, $ten, $mota, $trangthai);
            $stmt->execute();
            $stmt->close();

            $p->dongketnoi($c);
            return ['ok' => true, 'message' => 'Thêm danh mục thành công.'];
        } catch (Throwable $e) {
            if ($c) $p->dongketnoi($c);
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    function updateDanhMuc($ma, $ten, $mota, $trangthai) {
        $ma = trim($ma);
        $ten = trim($ten);
        $mota = trim($mota);
        if ($ma === '' || $ten === '') {
            return ['ok' => false, 'message' => 'Mã và tên danh mục không được để trống.'];
        }
        if (!in_array($trangthai, ['Hoạt động', 'Ngừng hoạt động'], true)) {
            $trangthai = 'Hoạt động';
        }

        $p = new clsKetnoi();
        $c = null;
        try {
            $c = $p->moketnoi();
            $stmt = $c->prepare("SELECT COUNT(*) AS c FROM danhmuchang WHERE LOWER(ChungLoai) = LOWER(?) AND MaDanhMuc <> ?");
            $stmt->bind_param('ss', $ten, $ma);
            $stmt->execute();
            $dup = (int)$stmt->get_result()->fetch_assoc()['c'];
            $stmt->close();

            if ($dup > 0) {
                throw new Exception('Tên danh mục đã được sử dụng bởi danh mục khác.');
            }

            $stmt = $c->prepare("UPDATE danhmuchang SET ChungLoai = ?, MoTa = ?, TrangThai = ? WHERE MaDanhMuc = ?");
            $stmt->bind_param('ssss', $ten, $mota, $trangthai, $ma);
            $stmt->execute();
            $stmt->close();

            $p->dongketnoi($c);
            return ['ok' => true, 'message' => 'Cập nhật thành công.'];
        } catch (Throwable $e) {
            if ($c) $p->dongketnoi($c);
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    function toggleTrangThai($ma) {
        $ma = trim($ma);
        if ($ma === '') return ['ok' => false, 'message' => 'Thiếu mã danh mục.'];

        $p = new clsKetnoi();
        $c = null;
        try {
            $c = $p->moketnoi();
            $stmt = $c->prepare("SELECT TrangThai FROM danhmuchang WHERE MaDanhMuc = ?");
            $stmt->bind_param('s', $ma);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$row) throw new Exception('Không tìm thấy danh mục.');
            $moi = ($row['TrangThai'] === 'Hoạt động') ? 'Ngừng hoạt động' : 'Hoạt động';

            $stmt = $c->prepare("UPDATE danhmuchang SET TrangThai = ? WHERE MaDanhMuc = ?");
            $stmt->bind_param('ss', $moi, $ma);
            $stmt->execute();
            $stmt->close();

            $p->dongketnoi($c);
            return ['ok' => true, 'message' => "Cập nhật trạng thái thành công (\"$moi\")."];
        } catch (Throwable $e) {
            if ($c) $p->dongketnoi($c);
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    function deleteDanhMuc($ma) {
        $ma = trim($ma);
        if ($ma === '') return ['ok' => false, 'message' => 'Thiếu mã danh mục.'];

        $p = new clsKetnoi();
        $c = null;
        try {
            $c = $p->moketnoi();
            $stmt = $c->prepare("SELECT COUNT(*) AS c FROM hanghoa WHERE MaDanhMuc = ?");
            $stmt->bind_param('s', $ma);
            $stmt->execute();
            $countHH = (int)$stmt->get_result()->fetch_assoc()['c'];
            $stmt->close();

            if ($countHH > 0) {
                throw new Exception("Danh mục đang chứa $countHH mặt hàng. Hãy chuyển sang \"Ngừng hoạt động\".");
            }

            $stmt = $c->prepare("DELETE FROM danhmuchang WHERE MaDanhMuc = ?");
            $stmt->bind_param('s', $ma);
            $stmt->execute();
            $stmt->close();

            $p->dongketnoi($c);
            return ['ok' => true, 'message' => 'Xóa danh mục thành công.'];
        } catch (Throwable $e) {
            if ($c) $p->dongketnoi($c);
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    function layKhachHang() {
        $p = new clsKetnoi();
        $c = $p->moketnoi();
        $rows = $c->query("SELECT MaKH, TenKH FROM khachhang ORDER BY TenKH")->fetch_all(MYSQLI_ASSOC);
        $p->dongketnoi($c);
        return $rows;
    }

    private function baseInvoiceDebtSelect($c) {
        $this->ensurePaymentTable($c);
        return "SELECT dh.SoDonHang, dh.MaKH, COALESCE(kh.TenKH, dh.MaKH) AS TenKH,
                       dh.NgayLap, dh.NgayQuaHan, dh.TrangThai,
                       COALESCE(dh.TongTien, 0) AS TongTien,
                       CASE
                           WHEN COALESCE(tt.TongDaThu, 0) > 0 THEN LEAST(COALESCE(dh.TongTien, 0), COALESCE(tt.TongDaThu, 0))
                           WHEN dh.TrangThai LIKE '%Đã thanh toán%' THEN COALESCE(dh.TongTien, 0)
                           ELSE 0
                       END AS DaThanhToan,
                       GREATEST(
                           COALESCE(dh.TongTien, 0) - CASE
                               WHEN COALESCE(tt.TongDaThu, 0) > 0 THEN LEAST(COALESCE(dh.TongTien, 0), COALESCE(tt.TongDaThu, 0))
                               WHEN dh.TrangThai LIKE '%Đã thanh toán%' THEN COALESCE(dh.TongTien, 0)
                               ELSE 0
                           END,
                           0
                       ) AS ConNo
                FROM donbanhang dh
                LEFT JOIN khachhang kh ON kh.MaKH COLLATE utf8mb4_general_ci = dh.MaKH COLLATE utf8mb4_general_ci
                LEFT JOIN (
                    SELECT SoDonHang COLLATE utf8mb4_general_ci AS SoDonHang, SUM(SoTienThu) AS TongDaThu
                    FROM thanhtoan_donhang
                    GROUP BY SoDonHang COLLATE utf8mb4_general_ci
                ) tt ON tt.SoDonHang = dh.SoDonHang COLLATE utf8mb4_general_ci";
    }

    function timCongNo($maKH = '', $tuNgay = '', $denNgay = '') {
        $p = new clsKetnoi();
        $c = $p->moketnoi();
        $sql = $this->baseInvoiceDebtSelect($c) . " WHERE 1=1";
        $types = '';
        $params = [];

        if (trim($maKH) !== '') {
            $mk = '%' . trim($maKH) . '%';
            $sql .= " AND (dh.MaKH LIKE ? OR kh.TenKH LIKE ? OR dh.SoDonHang LIKE ?)";
            $types .= 'sss';
            $params[] = $mk; $params[] = $mk; $params[] = $mk;
        }
        if ($tuNgay !== '') {
            $sql .= " AND DATE(dh.NgayLap) >= ?";
            $types .= 's';
            $params[] = $tuNgay;
        }
        if ($denNgay !== '') {
            $sql .= " AND DATE(dh.NgayLap) <= ?";
            $types .= 's';
            $params[] = $denNgay;
        }
        $sql .= " ORDER BY dh.NgayLap DESC, dh.SoDonHang DESC";

        $stmt = $c->prepare($sql);
        if ($types !== '') $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        $p->dongketnoi($c);
        return $rows;
    }

    function lapBaoCaoCongNo($tuNgay = '', $denNgay = '', $maKH = 'Tất cả', $trangThai = 'Tất cả') {
        $p = new clsKetnoi();
        $c = $p->moketnoi();
        $sql = $this->baseInvoiceDebtSelect($c) . " WHERE 1=1";
        $types = '';
        $params = [];

        if ($tuNgay !== '') {
            $sql .= " AND DATE(dh.NgayLap) >= ?";
            $types .= 's';
            $params[] = $tuNgay;
        }
        if ($denNgay !== '') {
            $sql .= " AND DATE(dh.NgayLap) <= ?";
            $types .= 's';
            $params[] = $denNgay;
        }
        if ($maKH !== '' && $maKH !== 'Tất cả') {
            $sql .= " AND dh.MaKH = ?";
            $types .= 's';
            $params[] = $maKH;
        }
        if ($trangThai === 'Còn nợ') {
            $sql .= " AND dh.TrangThai NOT LIKE '%Đã thanh toán%'";
        } elseif ($trangThai === 'Đã thanh toán') {
            $sql .= " AND dh.TrangThai LIKE '%Đã thanh toán%'";
        }
        $sql .= " ORDER BY dh.NgayLap ASC, dh.SoDonHang ASC";

        $stmt = $c->prepare($sql);
        if ($types !== '') $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        $p->dongketnoi($c);

        $tongPhatSinh = 0; $daThanhToan = 0; $conNo = 0; $khConNo = []; $theoThang = [];
        foreach ($rows as $r) {
            $tt = (float)$r['TongTien'];
            $dt = (float)$r['DaThanhToan'];
            $cn = (float)$r['ConNo'];
            $tongPhatSinh += $tt;
            $daThanhToan += $dt;
            $conNo += $cn;
            if ($cn > 0.001) $khConNo[$r['MaKH']] = true;
            $mKey = substr((string)$r['NgayLap'], 0, 7) ?: 'Khác';
            $theoThang[$mKey] = ($theoThang[$mKey] ?? 0) + $cn;
        }

        return [
            'rows' => $rows,
            'tongPhatSinh' => $tongPhatSinh,
            'daThanhToan' => $daThanhToan,
            'conNo' => $conNo,
            'soKhachConNo' => count($khConNo),
            'theoThang' => $theoThang
        ];
    }

    function layHoaDonConNo() {
        $p = new clsKetnoi();
        $c = $p->moketnoi();
        $sql = $this->baseInvoiceDebtSelect($c) . "
                WHERE dh.TrangThai NOT LIKE '%Đã thanh toán%'
                  AND COALESCE(dh.TongTien, 0) > 0
                ORDER BY dh.SoDonHang DESC";
        $rows = $c->query($sql)->fetch_all(MYSQLI_ASSOC);
        foreach ($rows as $k => $r) {
            if ((float)$r['ConNo'] <= 0.001) {
                unset($rows[$k]);
            }
        }
        $p->dongketnoi($c);
        return array_values($rows);
    }

    function layLichSuThanhToan($limit = 15) {
        $p = new clsKetnoi();
        $c = $p->moketnoi();
        $this->ensurePaymentTable($c);
        $limit = max(1, min(100, (int)$limit));
        $sql = "SELECT pt.MaThanhToan, pt.SoDonHang, pt.MaKH,
                       COALESCE(kh.TenKH, pt.MaKH) AS TenKH,
                       pt.SoTienThu, pt.NgayThanhToan, pt.PhuongThuc, pt.NoiDung
                FROM thanhtoan_donhang pt
                LEFT JOIN khachhang kh ON kh.MaKH COLLATE utf8mb4_general_ci = pt.MaKH COLLATE utf8mb4_general_ci
                ORDER BY pt.NgayThanhToan DESC, pt.MaThanhToan DESC
                LIMIT $limit";
        $rows = $c->query($sql)->fetch_all(MYSQLI_ASSOC);
        $p->dongketnoi($c);
        return $rows;
    }

    function ghiNhanThanhToan($soDonHang, $soTienThu, $ngayThanhToan, $phuongThuc, $noiDung) {
        $soDonHang = trim($soDonHang);
        $soTienThu = (float)$soTienThu;
        $ngayThanhToan = trim($ngayThanhToan) ?: date('Y-m-d');
        $phuongThuc = trim($phuongThuc) ?: 'Tiền mặt';
        $noiDung = trim($noiDung);

        if ($soDonHang === '') return ['ok' => false, 'message' => 'Vui lòng chọn hóa đơn cần thanh toán.'];
        if ($soTienThu <= 0) return ['ok' => false, 'message' => 'Số tiền thanh toán không hợp lệ.'];

        $p = new clsKetnoi();
        $c = $p->moketnoi();
        $this->ensurePaymentTable($c);
        $c->begin_transaction();
        try {
            $stmt = $c->prepare("SELECT MaKH, COALESCE(TongTien, 0) AS TongTien, TrangThai FROM donbanhang WHERE SoDonHang = ? FOR UPDATE");
            $stmt->bind_param('s', $soDonHang);
            $stmt->execute();
            $hd = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$hd) throw new Exception('Không tìm thấy hóa đơn.');
            $tongTien = (float)$hd['TongTien'];

            $stmt = $c->prepare("SELECT COALESCE(SUM(SoTienThu), 0) AS DaThu FROM thanhtoan_donhang WHERE SoDonHang = ?");
            $stmt->bind_param('s', $soDonHang);
            $stmt->execute();
            $daThuTruoc = (float)$stmt->get_result()->fetch_assoc()['DaThu'];
            $stmt->close();

            if ($daThuTruoc <= 0 && stripos((string)$hd['TrangThai'], 'Đã thanh toán') !== false) {
                $daThuTruoc = $tongTien;
            }

            $conNoHienTai = max(0, $tongTien - $daThuTruoc);
            if ($conNoHienTai <= 0.001) {
                throw new Exception('Hóa đơn này đã được thanh toán đủ.');
            }
            if ($soTienThu > $conNoHienTai + 0.001) {
                throw new Exception('Số tiền thanh toán vượt quá số tiền còn nợ (' . number_format($conNoHienTai, 0, ',', '.') . ' ₫).');
            }

            $stmt = $c->prepare("INSERT INTO thanhtoan_donhang(SoDonHang, MaKH, SoTienThu, NgayThanhToan, PhuongThuc, NoiDung) VALUES(?, ?, ?, ?, ?, ?)");
            $maKH = $hd['MaKH'];
            $stmt->bind_param('ssdsss', $soDonHang, $maKH, $soTienThu, $ngayThanhToan, $phuongThuc, $noiDung);
            $stmt->execute();
            $stmt->close();

            $daThuMoi = $daThuTruoc + $soTienThu;
            $trangThaiMoi = ($daThuMoi >= $tongTien - 0.001) ? 'Đã thanh toán' : 'Thanh toán một phần';

            $stmt = $c->prepare("UPDATE donbanhang SET TrangThai = ? WHERE SoDonHang = ?");
            $stmt->bind_param('ss', $trangThaiMoi, $soDonHang);
            $stmt->execute();
            $stmt->close();

            if (!empty($maKH)) {
                $stmt = $c->prepare("UPDATE khachhang SET NoTrongHan = GREATEST(COALESCE(NoTrongHan, 0) - ?, 0) WHERE MaKH = ?");
                $stmt->bind_param('ds', $soTienThu, $maKH);
                $stmt->execute();
                $stmt->close();
            }

            $c->commit();
            $p->dongketnoi($c);
            return ['ok' => true, 'message' => 'Ghi nhận thanh toán thành công (' . $trangThaiMoi . ').'];
        } catch (Throwable $e) {
            $c->rollback();
            $p->dongketnoi($c);
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }
}