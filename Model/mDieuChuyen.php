<?php
<<<<<<< HEAD
if (!defined('APP_ENTRY')) { http_response_code(403); exit; }
include_once __DIR__ . '/mKetnoi.php';

class clsMDieuChuyen {
    private function nextCodeWithConn($conn){$rs=$conn->query("SELECT COALESCE(MAX(CAST(SUBSTRING(MaPhieuDC,3) AS UNSIGNED)),0)+1 n FROM PhieuDieuChuyen WHERE MaPhieuDC REGEXP '^DC[0-9]+$'");return 'DC'.str_pad((string)((int)$rs->fetch_assoc()['n']),6,'0',STR_PAD_LEFT);}
    function nextCode(){$p=new clsKetnoi();$c=$p->moketnoi();$x=$this->nextCodeWithConn($c);$p->dongketnoi($c);return $x;}
    function getKho(){$p=new clsKetnoi();$c=$p->moketnoi();$r=$c->query("SELECT * FROM Kho WHERE TrangThai='Hoạt động' ORDER BY TenKho")->fetch_all(MYSQLI_ASSOC);$p->dongketnoi($c);return $r;}
    function getHangVaTon(){
        $p=new clsKetnoi();$c=$p->moketnoi();
        $r=$c->query("SELECT hh.MaHang,hh.TenHang,hh.GiaNhapMacDinh,hh.DonViTinh,tk.MaKho,tk.SoLuongTon FROM HangHoa hh LEFT JOIN TonKho tk ON tk.MaHang=hh.MaHang WHERE hh.TrangThai='Hoạt động' ORDER BY hh.MaHang,tk.MaKho")->fetch_all(MYSQLI_ASSOC);
        $p->dongketnoi($c);return $r;
    }
    function getPhieuGanDay(){
        $p=new clsKetnoi();$c=$p->moketnoi();
        $r=$c->query("SELECT p.MaPhieuDC,p.NgayDieuChuyen,kx.TenKho KhoXuat,kn.TenKho KhoNhap,p.TongGiaTri,p.TrangThai
                      FROM PhieuDieuChuyen p JOIN Kho kx ON kx.MaKho=p.MaKhoXuat JOIN Kho kn ON kn.MaKho=p.MaKhoNhap
                      ORDER BY p.NgayDieuChuyen DESC,p.MaPhieuDC DESC LIMIT 12")->fetch_all(MYSQLI_ASSOC);
        $p->dongketnoi($c);return $r;
    }
    private function decimalMoney($cents) {
        return intdiv($cents, 100) . '.' . str_pad((string)($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    function savePhieu($h, $rows) {
        $p = new clsKetnoi(); $conn = null; $locked = false;
        try {
            if (!$rows) throw new InvalidArgumentException('Phiếu chuyển phải có ít nhất một mặt hàng.');
            if ($h['MaKhoXuat'] === $h['MaKhoNhap']) throw new InvalidArgumentException('Kho xuất và kho nhập không được trùng nhau.');
            $seen = []; $prepared = []; $totalCents = 0;
            foreach ($rows as $r) {
                if (!preg_match('/^[0-9]{1,9}$/D', (string)$r['SoLuong']) || (int)$r['SoLuong'] <= 0) {
                    throw new InvalidArgumentException('Số lượng chuyển phải là số nguyên dương, tối đa 9 chữ số.');
                }
                if (!preg_match('/^[0-9]{1,12}(\.[0-9]{1,2})?$/D', (string)$r['DonGia'])) {
                    throw new InvalidArgumentException('Đơn giá phải không âm, tối đa 12 chữ số phần nguyên và 2 chữ số thập phân.');
                }
                if (isset($seen[$r['MaHang']])) throw new InvalidArgumentException('Mặt hàng '.$r['MaHang'].' bị thêm trùng.');
                $seen[$r['MaHang']] = true;
                $parts = explode('.', (string)$r['DonGia']);
                $priceCents = (int)$parts[0] * 100 + (int)str_pad($parts[1] ?? '', 2, '0');
                $quantity = (int)$r['SoLuong'];
                // Tổng tiền trong giới hạn số nguyên chính xác của trình duyệt và DECIMAL(18,2).
                if ($priceCents > 0 && $quantity > intdiv(9000000000000000 - $totalCents, $priceCents)) {
                    throw new InvalidArgumentException('Tổng giá trị phiếu vượt giới hạn cho phép.');
                }
                $lineCents = $quantity * $priceCents; $totalCents += $lineCents;
                $prepared[] = ['MaHang'=>$r['MaHang'], 'SoLuong'=>$quantity,
                    'DonGia'=>$this->decimalMoney($priceCents), 'ThanhTien'=>$this->decimalMoney($lineCents)];
            }
            usort($prepared, fn($a, $b) => strcmp($a['MaHang'], $b['MaHang']));
            $conn = $p->moketnoi();
            // Serialize code generation across connections; MAX+1 alone can produce duplicate codes.
            $locked = (int)$conn->query("SELECT GET_LOCK('qlbh7_dieuchuyen_code', 5)")->fetch_row()[0] === 1;
            if (!$locked) throw new RuntimeException('Không lấy được khóa mã phiếu.');
            $conn->begin_transaction();
            $stmt = $conn->prepare("SELECT MaKho FROM Kho WHERE MaKho IN (?,?) AND TrangThai='Hoạt động' LOCK IN SHARE MODE");
            $stmt->bind_param('ss', $h['MaKhoXuat'], $h['MaKhoNhap']); $stmt->execute();
            if ($stmt->get_result()->num_rows !== 2) throw new InvalidArgumentException('Kho xuất hoặc kho nhập không còn hợp lệ.');
            $stmt->close();
            $stockStmt = $conn->prepare("SELECT tk.SoLuongTon FROM TonKho tk JOIN HangHoa hh ON hh.MaHang=tk.MaHang WHERE tk.MaKho=? AND tk.MaHang=? AND hh.TrangThai='Hoạt động' FOR UPDATE");
            foreach ($prepared as $r) {
                $stockStmt->bind_param('ss', $h['MaKhoXuat'], $r['MaHang']); $stockStmt->execute();
                $stock = $stockStmt->get_result()->fetch_assoc();
                if (!$stock || (float)$stock['SoLuongTon'] < $r['SoLuong']) {
                    throw new InvalidArgumentException('Số lượng xuất vượt quá tồn kho thực tế hiện tại: '.$r['MaHang']);
                }
            }
            $stockStmt->close();
            // Generate on server inside the lock; submitted preview code is never trusted.
            $code = $this->nextCodeWithConn($conn);
            if (strlen($code) > 20) throw new RuntimeException('Mã phiếu vượt độ dài cột.');
            $ngay = (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
            $status = 'Đã duyệt'; $total = $this->decimalMoney($totalCents);
            $stmt = $conn->prepare("INSERT INTO PhieuDieuChuyen(MaPhieuDC,MaKhoXuat,MaKhoNhap,MaThuKho,NgayDieuChuyen,GhiChu,TongGiaTri,TrangThai) VALUES(?,?,?,?,?,?,?,?)");
            $stmt->bind_param('sssissss', $code, $h['MaKhoXuat'], $h['MaKhoNhap'], $h['MaThuKho'], $ngay, $h['GhiChu'], $total, $status);
            $stmt->execute(); $stmt->close();
            $ins = $conn->prepare("INSERT INTO ChiTietDieuChuyen(MaPhieuDC,MaHang,SoLuong,DonGia,ThanhTien) VALUES(?,?,?,?,?)");
            $upd = $conn->prepare("UPDATE TonKho SET SoLuongTon=SoLuongTon-?,CapNhatLuc=CURRENT_TIMESTAMP WHERE MaKho=? AND MaHang=? AND SoLuongTon>=?");
            foreach ($prepared as $r) {
                $ins->bind_param('ssiss', $code, $r['MaHang'], $r['SoLuong'], $r['DonGia'], $r['ThanhTien']); $ins->execute();
                $upd->bind_param('issi', $r['SoLuong'], $h['MaKhoXuat'], $r['MaHang'], $r['SoLuong']); $upd->execute();
                if ($upd->affected_rows !== 1) throw new RuntimeException('Tồn kho đã thay đổi.');
            }
            $ins->close(); $upd->close(); $conn->commit();
            return ['ok'=>true, 'message'=>'Lập phiếu chuyển kho thành công: '.$code, 'code'=>$code];
        } catch (Throwable $e) {
            if ($conn) { try { $conn->rollback(); } catch (Throwable $ignore) {} }
            if ($e instanceof InvalidArgumentException) return ['ok'=>false, 'message'=>$e->getMessage()];
            error_log('DieuChuyen: '.$e->getMessage());
            return ['ok'=>false, 'message'=>'Không thể ghi dữ liệu do lỗi kết nối CSDL hoặc tồn kho vừa bị thay đổi bởi phiên khác. Vui lòng thử lại.'];
        } finally {
            if ($conn) {
                if ($locked) { try { $conn->query("SELECT RELEASE_LOCK('qlbh7_dieuchuyen_code')"); } catch (Throwable $ignore) {} }
                $p->dongketnoi($conn);
            }
        }
    }
=======
if (!defined('APP_ENTRY')) {
    http_response_code(403);
    exit;
}

include_once __DIR__ . '/mKetnoi.php';

class clsMDieuChuyen
{
    // ==========================================
    // 1. TẠO MÃ PHIẾU TỰ ĐỘNG
    // ==========================================

    private function nextCodeWithConn($conn)
    {
        $sql = "SELECT COALESCE(
                    MAX(CAST(SUBSTRING(MaPhieuDC, 3) AS UNSIGNED)), 0
                ) + 1 AS SoMoi
                FROM phieudieuchuyen
                WHERE MaPhieuDC REGEXP '^DC[0-9]+$'";

        $result = $conn->query($sql);

        if (!$result) {
            throw new Exception('Không thể tạo mã phiếu.');
        }

        $row = $result->fetch_assoc();

        return 'DC' . str_pad(
            (string)$row['SoMoi'],
            6,
            '0',
            STR_PAD_LEFT
        );
    }

    function nextCode()
    {
        $db = new clsKetnoi();
        $conn = $db->moketnoi();

        try {
            return $this->nextCodeWithConn($conn);
        } finally {
            $db->dongketnoi($conn);
        }
    }

    // ==========================================
    // 2. LẤY DANH SÁCH KHO & DANH MỤC
    // ==========================================

    function getKho()
    {
        $db = new clsKetnoi();
        $conn = $db->moketnoi();

        try {
            $sql = "SELECT *
                    FROM kho
                    WHERE TrangThai = 'Hoạt động'
                    ORDER BY TenKho ASC";

            $result = $conn->query($sql);

            if (!$result) {
                throw new Exception($conn->error);
            }

            return $result->fetch_all(MYSQLI_ASSOC);
        } finally {
            $db->dongketnoi($conn);
        }
    }

    function getDanhMuc()
    {
        $db = new clsKetnoi();
        $conn = $db->moketnoi();

        try {
            $sql = "SELECT MaDanhMuc, ChungLoai
                    FROM danhmuchang
                    WHERE TrangThai = 'Hoạt động'
                    ORDER BY ChungLoai ASC";

            $result = $conn->query($sql);

            if (!$result) {
                throw new Exception($conn->error);
            }

            return $result->fetch_all(MYSQLI_ASSOC);
        } finally {
            $db->dongketnoi($conn);
        }
    }

    // ==========================================
    // 3. LẤY HÀNG HÓA VÀ TỒN KHO
    // ==========================================

    function getHangVaTon()
    {
        $db = new clsKetnoi();
        $conn = $db->moketnoi();

        try {
            $sql = "SELECT
                        hh.MaHang,
                        hh.TenHang,
                        hh.MaDanhMuc,
                        hh.GiaNhapMacDinh,
                        hh.DonViTinh,
                        tk.MaKho,
                        COALESCE(tk.SoLuongTon, 0) AS SoLuongTon
                    FROM hanghoa hh
                    LEFT JOIN tonkho tk
                        ON tk.MaHang = hh.MaHang
                    WHERE hh.TrangThai = 'Hoạt động'
                    ORDER BY hh.TenHang ASC";

            $result = $conn->query($sql);

            if (!$result) {
                throw new Exception($conn->error);
            }

            return $result->fetch_all(MYSQLI_ASSOC);
        } finally {
            $db->dongketnoi($conn);
        }
    }

    function getHangTheoKho($maKho)
    {
        $db = new clsKetnoi();
        $conn = $db->moketnoi();

        try {
            $sql = "SELECT
                        hh.MaHang,
                        hh.TenHang,
                        hh.GiaNhapMacDinh,
                        hh.DonViTinh,
                        COALESCE(tk.SoLuongTon, 0) AS SoLuongTon
                    FROM hanghoa hh
                    LEFT JOIN tonkho tk
                        ON tk.MaHang = hh.MaHang
                        AND tk.MaKho = ?
                    WHERE hh.TrangThai = 'Hoạt động'
                    ORDER BY hh.TenHang ASC";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param('s', $maKho);
            $stmt->execute();

            $result = $stmt->get_result();
            return $result->fetch_all(MYSQLI_ASSOC);
        } finally {
            $db->dongketnoi($conn);
        }
    }

    // ==========================================
    // 4. LẤY DANH SÁCH PHIẾU GẦN ĐÂY & TRA CỨU (UC4)
    // ==========================================

    function getPhieuGanDay($limit = 20)
    {
        return $this->timKiemPhieu([], $limit);
    }

    function timKiemPhieu($filters = [], $limit = 200)
    {
        $db = new clsKetnoi();
        $conn = $db->moketnoi();

        try {
            $where = ['1=1'];
            $types = '';
            $params = [];

            $keyword = trim((string)($filters['TuKhoa'] ?? ''));
            if ($keyword !== '') {
                $like = '%' . $keyword . '%';
                $where[] = "(p.MaPhieuDC LIKE ? OR kn.TenKho LIKE ? OR kx.TenKho LIKE ? OR EXISTS (
                    SELECT 1 FROM chitietdieuchuyen ct2
                    INNER JOIN hanghoa hh2 ON hh2.MaHang = ct2.MaHang
                    WHERE ct2.MaPhieuDC = p.MaPhieuDC
                      AND (hh2.TenHang LIKE ? OR hh2.MaHang LIKE ?)
                ))";
                $types .= 'sssss';
                array_push($params, $like, $like, $like, $like, $like);
            }

            $maKhoXuat = trim((string)($filters['MaKhoXuat'] ?? ''));
            if ($maKhoXuat !== '') {
                $where[] = 'p.MaKhoXuat = ?';
                $types .= 's';
                $params[] = $maKhoXuat;
            }

            $maKhoNhap = trim((string)($filters['MaKhoNhap'] ?? ''));
            if ($maKhoNhap !== '') {
                $where[] = 'p.MaKhoNhap = ?';
                $types .= 's';
                $params[] = $maKhoNhap;
            }

            $trangThai = trim((string)($filters['TrangThai'] ?? ''));
            if ($trangThai !== '') {
                $where[] = 'p.TrangThai = ?';
                $types .= 's';
                $params[] = $trangThai;
            }

            $tuNgay = trim((string)($filters['TuNgay'] ?? ''));
            if ($tuNgay !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tuNgay)) {
                $where[] = 'p.NgayDieuChuyen >= ?';
                $types .= 's';
                $params[] = $tuNgay;
            }

            $denNgay = trim((string)($filters['DenNgay'] ?? ''));
            if ($denNgay !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $denNgay)) {
                $where[] = 'p.NgayDieuChuyen <= ?';
                $types .= 's';
                $params[] = $denNgay;
            }

            $maDanhMuc = trim((string)($filters['MaDanhMuc'] ?? ''));
            if ($maDanhMuc !== '') {
                $where[] = "EXISTS (
                    SELECT 1 FROM chitietdieuchuyen ct3
                    INNER JOIN hanghoa hh3 ON hh3.MaHang = ct3.MaHang
                    WHERE ct3.MaPhieuDC = p.MaPhieuDC
                      AND hh3.MaDanhMuc = ?
                )";
                $types .= 's';
                $params[] = $maDanhMuc;
            }

            $sql = "SELECT
                        p.MaPhieuDC,
                        p.MaKhoXuat,
                        p.MaKhoNhap,
                        p.MaThuKho,
                        p.NgayDieuChuyen,
                        p.GhiChu,
                        p.TongGiaTri,
                        p.TrangThai,
                        kx.TenKho AS KhoXuat,
                        kn.TenKho AS KhoNhap,
                        tk.HoTen AS TenThuKho
                    FROM phieudieuchuyen p
                    INNER JOIN kho kx ON kx.MaKho = p.MaKhoXuat
                    INNER JOIN kho kn ON kn.MaKho = p.MaKhoNhap
                    LEFT JOIN taikhoan tk ON tk.MaTaiKhoan = p.MaThuKho
                    WHERE " . implode(' AND ', $where) . "
                    ORDER BY p.NgayDieuChuyen DESC, p.MaPhieuDC DESC
                    LIMIT " . (int)$limit;

            $stmt = $conn->prepare($sql);
            if ($types !== '') {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            if (!$rows) {
                return [];
            }

            // Nạp chi tiết hàng hóa cho từng phiếu
            $codes = array_column($rows, 'MaPhieuDC');
            $placeholders = implode(',', array_fill(0, count($codes), '?'));
            $detailTypes = str_repeat('s', count($codes));

            $sqlDetail = "SELECT
                              ct.MaPhieuDC,
                              ct.MaHang,
                              hh.TenHang,
                              hh.DonViTinh,
                              hh.MaDanhMuc,
                              dm.ChungLoai AS TenDanhMuc,
                              ct.SoLuong,
                              ct.DonGia,
                              ct.ThanhTien
                          FROM chitietdieuchuyen ct
                          INNER JOIN hanghoa hh ON hh.MaHang = ct.MaHang
                          LEFT JOIN danhmuchang dm ON dm.MaDanhMuc = hh.MaDanhMuc
                          WHERE ct.MaPhieuDC IN ($placeholders)
                          ORDER BY ct.MaPhieuDC ASC, ct.MaHang ASC";

            $stmtDetail = $conn->prepare($sqlDetail);
            $stmtDetail->bind_param($detailTypes, ...$codes);
            $stmtDetail->execute();
            $details = $stmtDetail->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmtDetail->close();

            $byCode = [];
            foreach ($details as $d) {
                $byCode[$d['MaPhieuDC']][] = $d;
            }

            foreach ($rows as &$r) {
                $r['chiTiet'] = $byCode[$r['MaPhieuDC']] ?? [];
                $sumQty = 0.0;
                foreach ($r['chiTiet'] as $d) {
                    $sumQty += (float)$d['SoLuong'];
                }
                $r['TongSoLuong'] = $sumQty;
            }
            unset($r);

            return $rows;
        } finally {
            $db->dongketnoi($conn);
        }
    }

    function getPhieuByCode($maPhieuDC)
    {
        $list = $this->timKiemPhieu(['TuKhoa' => $maPhieuDC], 50);
        foreach ($list as $item) {
            if ($item['MaPhieuDC'] === $maPhieuDC) {
                return $item;
            }
        }
        return null;
    }

    // ==========================================
    // 5. LƯU PHIẾU XUẤT / ĐIỀU CHUYỂN (UC1 & UC6)
    // ==========================================

    private function chuanBiChiTiet($rows)
    {
        if (!is_array($rows) || count($rows) === 0) {
            throw new InvalidArgumentException(
                'Phiếu xuất/điều chuyển phải có ít nhất một mặt hàng.'
            );
        }

        $prepared = [];
        $seen = [];
        $total = 0.0;

        foreach ($rows as $row) {
            $maHang = trim((string)($row['MaHang'] ?? ''));
            $soLuong = trim((string)($row['SoLuong'] ?? ''));
            $donGia = trim((string)($row['DonGia'] ?? ''));

            if ($maHang === '') {
                throw new InvalidArgumentException('Mã hàng không được để trống.');
            }

            if (isset($seen[$maHang])) {
                throw new InvalidArgumentException('Mặt hàng ' . $maHang . ' bị trùng.');
            }
            $seen[$maHang] = true;

            if (
                !preg_match('/^[0-9]{1,15}(\.[0-9]{1,2})?$/', $soLuong) ||
                (float)$soLuong <= 0
            ) {
                throw new InvalidArgumentException(
                    'Số lượng của hàng ' . $maHang . ' phải là số dương hợp lệ.'
                );
            }

            if (!preg_match('/^[0-9]{1,15}(\.[0-9]{1,2})?$/', $donGia)) {
                throw new InvalidArgumentException(
                    'Đơn giá của hàng ' . $maHang . ' không hợp lệ.'
                );
            }

            $thanhTien = round((float)$soLuong * (float)$donGia, 2);
            $total += $thanhTien;

            $prepared[] = [
                'MaHang' => $maHang,
                'SoLuong' => number_format((float)$soLuong, 2, '.', ''),
                'DonGia' => number_format((float)$donGia, 2, '.', ''),
                'ThanhTien' => number_format($thanhTien, 2, '.', '')
            ];
        }

        if ($total > 9999999999999999.99) {
            throw new InvalidArgumentException('Tổng giá trị phiếu vượt giới hạn cho phép.');
        }

        usort($prepared, function ($a, $b) {
            return strcmp($a['MaHang'], $b['MaHang']);
        });

        return [$prepared, $total];
    }

    // Cộng số lượng vào tồn kho của $maKho cho danh sách dòng hàng (MaHang, SoLuong)
    private function congTonKho($conn, $maKho, $items)
    {
        $stmt = $conn->prepare(
            "INSERT INTO tonkho (MaKho, MaHang, SoLuongTon, CapNhatLuc)
             VALUES (?, ?, ?, CURRENT_TIMESTAMP)
             ON DUPLICATE KEY UPDATE
                 SoLuongTon = SoLuongTon + VALUES(SoLuongTon),
                 CapNhatLuc = CURRENT_TIMESTAMP"
        );
        foreach ($items as $item) {
            $qtyStr = number_format((float)$item['SoLuong'], 2, '.', '');
            $stmt->bind_param('sss', $maKho, $item['MaHang'], $qtyStr);
            $stmt->execute();
        }
        $stmt->close();
    }

    // Trừ số lượng khỏi tồn kho của $maKho; ném lỗi nếu không đủ tồn
    private function truTonKho($conn, $maKho, $items, $thongBaoLoi)
    {
        $stmt = $conn->prepare(
            "UPDATE tonkho
             SET SoLuongTon = SoLuongTon - ?, CapNhatLuc = CURRENT_TIMESTAMP
             WHERE MaKho = ? AND MaHang = ? AND SoLuongTon >= ?"
        );
        foreach ($items as $item) {
            $qtyStr = number_format((float)$item['SoLuong'], 2, '.', '');
            $stmt->bind_param('ssss', $qtyStr, $maKho, $item['MaHang'], $qtyStr);
            $stmt->execute();
            if ($stmt->affected_rows !== 1) {
                throw new InvalidArgumentException($thongBaoLoi . ' (mặt hàng ' . $item['MaHang'] . ').');
            }
        }
        $stmt->close();
    }

    function savePhieu($header, $rows)
    {
        $db = new clsKetnoi();
        $conn = null;
        $locked = false;

        try {
            if (empty($header['MaKhoXuat']) || empty($header['MaKhoNhap'])) {
                throw new InvalidArgumentException('Vui lòng chọn kho xuất và kho nhập.');
            }

            if ($header['MaKhoXuat'] === $header['MaKhoNhap']) {
                throw new InvalidArgumentException('Kho xuất và kho nhập không được trùng nhau.');
            }

            if (
                empty($header['MaThuKho']) ||
                !ctype_digit((string)$header['MaThuKho']) ||
                (int)$header['MaThuKho'] <= 0
            ) {
                throw new InvalidArgumentException('Mã thủ kho không hợp lệ.');
            }

            [$prepared, $total] = $this->chuanBiChiTiet($rows);

            $trangThai = trim((string)($header['TrangThai'] ?? 'Đã duyệt'));
            if (!in_array($trangThai, ['Đã duyệt', 'Chờ nhập kho'], true)) {
                $trangThai = 'Đã duyệt';
            }

            $conn = $db->moketnoi();

            $lockResult = $conn->query("SELECT GET_LOCK('qlbh7_dieuchuyen_code', 10) AS LockOK");
            $lockRow = $lockResult->fetch_assoc();
            if ((int)$lockRow['LockOK'] !== 1) {
                throw new RuntimeException('Không thể khóa mã phiếu.');
            }
            $locked = true;

            $conn->begin_transaction();

            // Kiểm tra kho hoạt động
            $sqlKho = "SELECT MaKho FROM kho WHERE MaKho IN (?, ?) AND TrangThai = 'Hoạt động' FOR UPDATE";
            $stmtKho = $conn->prepare($sqlKho);
            $stmtKho->bind_param('ss', $header['MaKhoXuat'], $header['MaKhoNhap']);
            $stmtKho->execute();
            if ($stmtKho->get_result()->num_rows !== 2) {
                throw new InvalidArgumentException('Kho xuất hoặc kho nhập không hợp lệ.');
            }
            $stmtKho->close();

            // Kiểm tra tồn kho xuất
            $sqlTon = "SELECT tk.SoLuongTon
                       FROM tonkho tk
                       INNER JOIN hanghoa hh ON hh.MaHang = tk.MaHang
                       WHERE tk.MaKho = ? AND tk.MaHang = ? AND hh.TrangThai = 'Hoạt động'
                       FOR UPDATE";
            $stmtTon = $conn->prepare($sqlTon);

            foreach ($prepared as $item) {
                $stmtTon->bind_param('ss', $header['MaKhoXuat'], $item['MaHang']);
                $stmtTon->execute();
                $stock = $stmtTon->get_result()->fetch_assoc();

                if (!$stock) {
                    throw new InvalidArgumentException(
                        'Hàng hóa ' . $item['MaHang'] . ' không có trong kho xuất.'
                    );
                }

                if ((float)$stock['SoLuongTon'] < (float)$item['SoLuong']) {
                    throw new InvalidArgumentException(
                        'Số lượng xuất vượt quá tồn kho thực tế hiện tại cho mặt hàng ' . $item['MaHang'] .
                        ' (tồn: ' . (float)$stock['SoLuongTon'] . ').'
                    );
                }
            }
            $stmtTon->close();

            // Tạo mã phiếu và lưu header
            $maPhieu = $this->nextCodeWithConn($conn);
            if (strlen($maPhieu) > 20) {
                throw new RuntimeException('Mã phiếu vượt quá độ dài cho phép.');
            }

            $ngay = (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
            $ghiChu = trim((string)($header['GhiChu'] ?? ''));
            $tongGiaTri = number_format($total, 2, '.', '');
            $maThuKho = (int)$header['MaThuKho'];

            $sqlPhieu = "INSERT INTO phieudieuchuyen
                        (MaPhieuDC, MaKhoXuat, MaKhoNhap, MaThuKho, NgayDieuChuyen, GhiChu, TongGiaTri, TrangThai)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmtPhieu = $conn->prepare($sqlPhieu);
            $stmtPhieu->bind_param(
                'sssissss',
                $maPhieu,
                $header['MaKhoXuat'],
                $header['MaKhoNhap'],
                $maThuKho,
                $ngay,
                $ghiChu,
                $tongGiaTri,
                $trangThai
            );
            $stmtPhieu->execute();
            $stmtPhieu->close();

            // Lưu chi tiết
            $sqlChiTiet = "INSERT INTO chitietdieuchuyen (MaPhieuDC, MaHang, SoLuong, DonGia, ThanhTien)
                           VALUES (?, ?, ?, ?, ?)";
            $stmtChiTiet = $conn->prepare($sqlChiTiet);
            foreach ($prepared as $item) {
                $stmtChiTiet->bind_param(
                    'sssss',
                    $maPhieu,
                    $item['MaHang'],
                    $item['SoLuong'],
                    $item['DonGia'],
                    $item['ThanhTien']
                );
                $stmtChiTiet->execute();
            }
            $stmtChiTiet->close();

            // Trừ tồn kho xuất (UC1 & UC6). Kho nhập: cộng ngay nếu 'Đã duyệt', cộng khi xác nhận nhập nếu 'Chờ nhập kho'
            $sqlTru = "UPDATE tonkho
                       SET SoLuongTon = SoLuongTon - ?, CapNhatLuc = CURRENT_TIMESTAMP
                       WHERE MaKho = ? AND MaHang = ? AND SoLuongTon >= ?";
            $stmtTru = $conn->prepare($sqlTru);
            foreach ($prepared as $item) {
                $stmtTru->bind_param('ssss', $item['SoLuong'], $header['MaKhoXuat'], $item['MaHang'], $item['SoLuong']);
                $stmtTru->execute();
                if ($stmtTru->affected_rows !== 1) {
                    throw new RuntimeException('Không thể cập nhật tồn kho xuất.');
                }
            }
            $stmtTru->close();

            // Phiếu ở trạng thái 'Đã duyệt': cộng thẳng số lượng vào tồn kho nhập, không cần bấm "Xác nhận nhập".
            // Phiếu 'Chờ nhập kho' vẫn chờ xác nhận để cộng tồn kho nhập.
            if ($trangThai === 'Đã duyệt') {
                $this->congTonKho($conn, $header['MaKhoNhap'], $prepared);
            }

            $conn->commit();

            return [
                'ok' => true,
                'code' => $maPhieu,
                'message' => 'Lập phiếu xuất/chuyển kho thành công: ' . $maPhieu . ' (' . $trangThai . ').'
                    . ($trangThai === 'Đã duyệt' ? ' Tồn kho nhập đã được cộng tự động.' : '')
            ];
        } catch (InvalidArgumentException $e) {
            if ($conn) {
                $conn->rollback();
            }
            return ['ok' => false, 'message' => $e->getMessage()];
        } catch (Throwable $e) {
            if ($conn) {
                $conn->rollback();
            }
            error_log('Loi Dieu Chuyen (save): ' . $e->getMessage());
            return [
                'ok' => false,
                'message' => 'Không thể ghi dữ liệu do lỗi kết nối CSDL hoặc tồn kho vừa bị thay đổi bởi phiên khác.'
            ];
        } finally {
            if ($conn) {
                if ($locked) {
                    try {
                        $conn->query("SELECT RELEASE_LOCK('qlbh7_dieuchuyen_code')");
                    } catch (Throwable $e) {
                    }
                }
                $db->dongketnoi($conn);
            }
        }
    }

    // ==========================================
    // 6. SỬA PHIẾU XUẤT / CHUYỂN KHO (UC2)
    // ==========================================

    function updatePhieu($maPhieuDC, $header, $rows)
    {
        $db = new clsKetnoi();
        $conn = null;

        try {
            $maPhieuDC = trim((string)$maPhieuDC);
            if ($maPhieuDC === '') {
                throw new InvalidArgumentException('Thiếu mã phiếu cần sửa.');
            }

            $maKhoNhapMoi = trim((string)($header['MaKhoNhap'] ?? ''));
            $ghiChuMoi = trim((string)($header['GhiChu'] ?? ''));

            if ($maKhoNhapMoi === '') {
                throw new InvalidArgumentException('Vui lòng chọn kho nhận.');
            }

            [$prepared, $total] = $this->chuanBiChiTiet($rows);

            $conn = $db->moketnoi();
            $conn->begin_transaction();

            // Khóa và đọc phiếu hiện tại
            $stmtGet = $conn->prepare(
                "SELECT MaPhieuDC, MaKhoXuat, MaKhoNhap, TrangThai
                 FROM phieudieuchuyen
                 WHERE MaPhieuDC = ?
                 FOR UPDATE"
            );
            $stmtGet->bind_param('s', $maPhieuDC);
            $stmtGet->execute();
            $phieu = $stmtGet->get_result()->fetch_assoc();
            $stmtGet->close();

            if (!$phieu) {
                throw new InvalidArgumentException('Không tìm thấy phiếu xuất kho ' . $maPhieuDC . '.');
            }

            $trangThai = (string)$phieu['TrangThai'];
            if (in_array($trangThai, ['Đã nhập kho', 'Đã khóa sổ'], true)) {
                throw new InvalidArgumentException(
                    'Phiếu đã được khóa sổ kế toán hoặc kho đích đã nhận hàng, không được phép chỉnh sửa.'
                );
            }
            if ($trangThai === 'Đã hủy') {
                throw new InvalidArgumentException('Phiếu đã bị hủy, không thể chỉnh sửa.');
            }

            $maKhoXuat = $phieu['MaKhoXuat'];
            if ($maKhoNhapMoi === $maKhoXuat) {
                throw new InvalidArgumentException('Kho xuất và kho nhận không được trùng nhau.');
            }

            // Kiểm tra kho nhận mới hợp lệ
            $stmtKho = $conn->prepare("SELECT MaKho FROM kho WHERE MaKho = ? AND TrangThai = 'Hoạt động'");
            $stmtKho->bind_param('s', $maKhoNhapMoi);
            $stmtKho->execute();
            if ($stmtKho->get_result()->num_rows !== 1) {
                throw new InvalidArgumentException('Kho nhận không hợp lệ hoặc đã ngừng hoạt động.');
            }
            $stmtKho->close();

            // Lấy chi tiết cũ
            $stmtOld = $conn->prepare(
                "SELECT MaHang, SoLuong FROM chitietdieuchuyen WHERE MaPhieuDC = ? FOR UPDATE"
            );
            $stmtOld->bind_param('s', $maPhieuDC);
            $stmtOld->execute();
            $oldRows = $stmtOld->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmtOld->close();

            $oldMap = [];
            foreach ($oldRows as $or) {
                $oldMap[$or['MaHang']] = (float)$or['SoLuong'];
            }

            $newMap = [];
            foreach ($prepared as $item) {
                $newMap[$item['MaHang']] = (float)$item['SoLuong'];
            }

            // Tập tất cả mã hàng liên quan (sắp xếp để tránh deadlock)
            $allItems = array_unique(array_merge(array_keys($oldMap), array_keys($newMap)));
            sort($allItems);

            // Kiểm tra tồn kho cho từng mặt hàng theo chênh lệch (delta = mới - cũ)
            $stmtTon = $conn->prepare(
                "SELECT tk.SoLuongTon
                 FROM tonkho tk
                 INNER JOIN hanghoa hh ON hh.MaHang = tk.MaHang
                 WHERE tk.MaKho = ? AND tk.MaHang = ? AND hh.TrangThai = 'Hoạt động'
                 FOR UPDATE"
            );

            $deltas = [];
            foreach ($allItems as $mh) {
                $oldQty = $oldMap[$mh] ?? 0.0;
                $newQty = $newMap[$mh] ?? 0.0;
                $delta = round($newQty - $oldQty, 2); // > 0 nghĩa là xuất thêm -> cần trừ thêm tồn

                $stmtTon->bind_param('ss', $maKhoXuat, $mh);
                $stmtTon->execute();
                $stock = $stmtTon->get_result()->fetch_assoc();

                if ($delta > 0) {
                    $avail = $stock ? (float)$stock['SoLuongTon'] : 0.0;
                    if ($avail < $delta) {
                        throw new InvalidArgumentException(
                            'Số lượng xuất mới vượt quá lượng hàng tồn kho khả dụng hiện tại, không thể cập nhật (' .
                            $mh . ': tối đa ' . ($avail + $oldQty) . ').'
                        );
                    }
                }
                $deltas[$mh] = $delta;
            }
            $stmtTon->close();

            // Cập nhật tồn kho tại kho xuất theo chênh lệch
            $stmtAdj = $conn->prepare(
                "UPDATE tonkho
                 SET SoLuongTon = SoLuongTon - ?, CapNhatLuc = CURRENT_TIMESTAMP
                 WHERE MaKho = ? AND MaHang = ? AND SoLuongTon >= ?"
            );
            $stmtAddBack = $conn->prepare(
                "INSERT INTO tonkho (MaKho, MaHang, SoLuongTon, CapNhatLuc)
                 VALUES (?, ?, ?, CURRENT_TIMESTAMP)
                 ON DUPLICATE KEY UPDATE
                     SoLuongTon = SoLuongTon + VALUES(SoLuongTon),
                     CapNhatLuc = CURRENT_TIMESTAMP"
            );

            foreach ($deltas as $mh => $delta) {
                if ($delta > 0) {
                    $dStr = number_format($delta, 2, '.', '');
                    $stmtAdj->bind_param('ssss', $dStr, $maKhoXuat, $mh, $dStr);
                    $stmtAdj->execute();
                    if ($stmtAdj->affected_rows !== 1) {
                        throw new RuntimeException('Không thể điều chỉnh giảm tồn kho xuất.');
                    }
                } elseif ($delta < 0) {
                    $addStr = number_format(abs($delta), 2, '.', '');
                    $stmtAddBack->bind_param('sss', $maKhoXuat, $mh, $addStr);
                    $stmtAddBack->execute();
                }
            }
            $stmtAdj->close();
            $stmtAddBack->close();

            // Phiếu 'Đã duyệt' đã được cộng tồn vào kho nhập ngay khi lập -> phải điều chỉnh lại kho nhập
            if ($trangThai === 'Đã duyệt') {
                $maKhoNhapCu = (string)$phieu['MaKhoNhap'];
                $dsCu = [];
                foreach ($oldMap as $mh => $q) {
                    $dsCu[] = ['MaHang' => $mh, 'SoLuong' => $q];
                }
                $dsMoi = [];
                foreach ($newMap as $mh => $q) {
                    $dsMoi[] = ['MaHang' => $mh, 'SoLuong' => $q];
                }

                $loiKhoNhap = 'Kho nhận không đủ tồn để điều chỉnh phiếu (hàng đã được xuất đi khỏi kho nhận)';

                if ($maKhoNhapCu === $maKhoNhapMoi) {
                    // Cùng kho nhận: chỉ áp dụng chênh lệch
                    $tang = [];
                    $giam = [];
                    foreach ($allItems as $mh) {
                        $d = round(($newMap[$mh] ?? 0.0) - ($oldMap[$mh] ?? 0.0), 2);
                        if ($d > 0) {
                            $tang[] = ['MaHang' => $mh, 'SoLuong' => $d];
                        } elseif ($d < 0) {
                            $giam[] = ['MaHang' => $mh, 'SoLuong' => abs($d)];
                        }
                    }
                    $this->truTonKho($conn, $maKhoNhapMoi, $giam, $loiKhoNhap);
                    $this->congTonKho($conn, $maKhoNhapMoi, $tang);
                } else {
                    // Đổi kho nhận: thu hồi hàng ở kho nhận cũ, cộng vào kho nhận mới
                    $this->truTonKho($conn, $maKhoNhapCu, $dsCu, $loiKhoNhap);
                    $this->congTonKho($conn, $maKhoNhapMoi, $dsMoi);
                }
            }

            // Cập nhật header phiếu
            $tongGiaTri = number_format($total, 2, '.', '');
            $stmtUpd = $conn->prepare(
                "UPDATE phieudieuchuyen
                 SET MaKhoNhap = ?, GhiChu = ?, TongGiaTri = ?
                 WHERE MaPhieuDC = ?"
            );
            $stmtUpd->bind_param('ssss', $maKhoNhapMoi, $ghiChuMoi, $tongGiaTri, $maPhieuDC);
            $stmtUpd->execute();
            $stmtUpd->close();

            // Thay thế chi tiết phiếu
            $stmtDel = $conn->prepare("DELETE FROM chitietdieuchuyen WHERE MaPhieuDC = ?");
            $stmtDel->bind_param('s', $maPhieuDC);
            $stmtDel->execute();
            $stmtDel->close();

            $stmtIns = $conn->prepare(
                "INSERT INTO chitietdieuchuyen (MaPhieuDC, MaHang, SoLuong, DonGia, ThanhTien)
                 VALUES (?, ?, ?, ?, ?)"
            );
            foreach ($prepared as $item) {
                $stmtIns->bind_param(
                    'sssss',
                    $maPhieuDC,
                    $item['MaHang'],
                    $item['SoLuong'],
                    $item['DonGia'],
                    $item['ThanhTien']
                );
                $stmtIns->execute();
            }
            $stmtIns->close();

            $conn->commit();

            return [
                'ok' => true,
                'message' => 'Cập nhật phiếu xuất kho ' . $maPhieuDC . ' thành công.'
            ];
        } catch (InvalidArgumentException $e) {
            if ($conn) {
                $conn->rollback();
            }
            return ['ok' => false, 'message' => $e->getMessage()];
        } catch (Throwable $e) {
            if ($conn) {
                $conn->rollback();
            }
            error_log('Loi Dieu Chuyen (update): ' . $e->getMessage());
            return [
                'ok' => false,
                'message' => 'Không thể cập nhật phiếu do lỗi kết nối CSDL. Dữ liệu chưa bị thay đổi.'
            ];
        } finally {
            if ($conn) {
                $db->dongketnoi($conn);
            }
        }
    }

    // ==========================================
    // 7. HỦY PHIẾU XUẤT KHO (UC3)
    // ==========================================

    function cancelPhieu($maPhieuDC, $lyDoHuy = '')
    {
        $db = new clsKetnoi();
        $conn = null;

        try {
            $maPhieuDC = trim((string)$maPhieuDC);
            $lyDoHuy = trim((string)$lyDoHuy);

            if ($maPhieuDC === '') {
                throw new InvalidArgumentException('Thiếu mã phiếu cần hủy.');
            }

            $conn = $db->moketnoi();
            $conn->begin_transaction();

            $stmtGet = $conn->prepare(
                "SELECT MaPhieuDC, MaKhoXuat, MaKhoNhap, GhiChu, TrangThai
                 FROM phieudieuchuyen
                 WHERE MaPhieuDC = ?
                 FOR UPDATE"
            );
            $stmtGet->bind_param('s', $maPhieuDC);
            $stmtGet->execute();
            $phieu = $stmtGet->get_result()->fetch_assoc();
            $stmtGet->close();

            if (!$phieu) {
                throw new InvalidArgumentException('Không tìm thấy phiếu xuất kho ' . $maPhieuDC . '.');
            }

            $trangThai = (string)$phieu['TrangThai'];

            // Alternative Flow 4.1
            if ($trangThai === 'Đã nhập kho') {
                throw new InvalidArgumentException(
                    'Phiếu xuất đã được kho nhận hoàn tất tiếp nhận, không thể hủy phiếu trực tiếp.'
                );
            }

            // Alternative Flow 4.2
            if ($trangThai === 'Đã khóa sổ') {
                throw new InvalidArgumentException(
                    'Phiếu xuất kho đã được khóa sổ kỳ kế toán, không được phép hủy.'
                );
            }

            if ($trangThai === 'Đã hủy') {
                throw new InvalidArgumentException('Phiếu xuất kho này đã được hủy trước đó.');
            }

            // Lấy danh sách hàng trong phiếu để hoàn tồn kho xuất
            $stmtCT = $conn->prepare(
                "SELECT MaHang, SoLuong FROM chitietdieuchuyen WHERE MaPhieuDC = ? ORDER BY MaHang ASC"
            );
            $stmtCT->bind_param('s', $maPhieuDC);
            $stmtCT->execute();
            $items = $stmtCT->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmtCT->close();

            // Cập nhật trạng thái thành 'Đã hủy' và lưu lý do hủy vào GhiChu nếu có
            $ghiChuMoi = trim((string)($phieu['GhiChu'] ?? ''));
            if ($lyDoHuy !== '') {
                $prefix = $ghiChuMoi !== '' ? $ghiChuMoi . ' | ' : '';
                $ghiChuMoi = mb_substr($prefix . '[Lý do hủy: ' . $lyDoHuy . ']', 0, 500, 'UTF-8');
            }

            $stmtUpd = $conn->prepare(
                "UPDATE phieudieuchuyen SET TrangThai = 'Đã hủy', GhiChu = ? WHERE MaPhieuDC = ?"
            );
            $stmtUpd->bind_param('ss', $ghiChuMoi, $maPhieuDC);
            $stmtUpd->execute();
            $stmtUpd->close();

            // Cộng hoàn trả tồn kho vào kho xuất
            $stmtHoan = $conn->prepare(
                "INSERT INTO tonkho (MaKho, MaHang, SoLuongTon, CapNhatLuc)
                 VALUES (?, ?, ?, CURRENT_TIMESTAMP)
                 ON DUPLICATE KEY UPDATE
                     SoLuongTon = SoLuongTon + VALUES(SoLuongTon),
                     CapNhatLuc = CURRENT_TIMESTAMP"
            );
            foreach ($items as $item) {
                $qtyStr = number_format((float)$item['SoLuong'], 2, '.', '');
                $stmtHoan->bind_param('sss', $phieu['MaKhoXuat'], $item['MaHang'], $qtyStr);
                $stmtHoan->execute();
            }
            $stmtHoan->close();

            // Phiếu 'Đã duyệt' đã cộng tồn vào kho nhập -> thu hồi lại khi hủy
            $daThuHoiKhoNhap = false;
            if ($trangThai === 'Đã duyệt') {
                $this->truTonKho(
                    $conn,
                    (string)$phieu['MaKhoNhap'],
                    $items,
                    'Kho nhận không đủ tồn để thu hồi hàng, không thể hủy phiếu'
                );
                $daThuHoiKhoNhap = true;
            }

            $conn->commit();

            return [
                'ok' => true,
                'message' => 'Hủy phiếu xuất kho thành công: ' . $maPhieuDC . '. Đã hoàn trả tồn kho về kho xuất'
                    . ($daThuHoiKhoNhap ? ' và thu hồi số lượng đã cộng ở kho nhận.' : '.')
            ];
        } catch (InvalidArgumentException $e) {
            if ($conn) {
                $conn->rollback();
            }
            return ['ok' => false, 'message' => $e->getMessage()];
        } catch (Throwable $e) {
            if ($conn) {
                $conn->rollback();
            }
            error_log('Loi Dieu Chuyen (cancel): ' . $e->getMessage());
            return [
                'ok' => false,
                'message' => 'Không thể hủy phiếu do lỗi kết nối CSDL, dữ liệu tồn kho chưa bị thay đổi.'
            ];
        } finally {
            if ($conn) {
                $db->dongketnoi($conn);
            }
        }
    }

    // ==========================================
    // 8. XÁC NHẬN KHO ĐÍCH ĐÃ NHẬP HÀNG (HOÀN TẤT CHUYỂN KHO)
    // ==========================================

    function confirmReceive($maPhieuDC)
    {
        $db = new clsKetnoi();
        $conn = null;

        try {
            $maPhieuDC = trim((string)$maPhieuDC);
            if ($maPhieuDC === '') {
                throw new InvalidArgumentException('Thiếu mã phiếu cần xác nhận.');
            }

            $conn = $db->moketnoi();
            $conn->begin_transaction();

            $stmtGet = $conn->prepare(
                "SELECT MaPhieuDC, MaKhoNhap, TrangThai
                 FROM phieudieuchuyen
                 WHERE MaPhieuDC = ?
                 FOR UPDATE"
            );
            $stmtGet->bind_param('s', $maPhieuDC);
            $stmtGet->execute();
            $phieu = $stmtGet->get_result()->fetch_assoc();
            $stmtGet->close();

            if (!$phieu) {
                throw new InvalidArgumentException('Không tìm thấy phiếu ' . $maPhieuDC . '.');
            }

            if ((string)$phieu['TrangThai'] === 'Đã duyệt') {
                throw new InvalidArgumentException(
                    'Phiếu đã duyệt đã được cộng tồn kho nhận tự động, không cần xác nhận nhập.'
                );
            }
            if ((string)$phieu['TrangThai'] !== 'Chờ nhập kho') {
                throw new InvalidArgumentException(
                    'Chỉ có thể xác nhận nhập kho cho phiếu đang ở trạng thái Chờ nhập kho.'
                );
            }

            $stmtCT = $conn->prepare(
                "SELECT MaHang, SoLuong FROM chitietdieuchuyen WHERE MaPhieuDC = ? ORDER BY MaHang ASC"
            );
            $stmtCT->bind_param('s', $maPhieuDC);
            $stmtCT->execute();
            $items = $stmtCT->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmtCT->close();

            $stmtUpd = $conn->prepare(
                "UPDATE phieudieuchuyen SET TrangThai = 'Đã nhập kho' WHERE MaPhieuDC = ?"
            );
            $stmtUpd->bind_param('s', $maPhieuDC);
            $stmtUpd->execute();
            $stmtUpd->close();

            $stmtCong = $conn->prepare(
                "INSERT INTO tonkho (MaKho, MaHang, SoLuongTon, CapNhatLuc)
                 VALUES (?, ?, ?, CURRENT_TIMESTAMP)
                 ON DUPLICATE KEY UPDATE
                     SoLuongTon = SoLuongTon + VALUES(SoLuongTon),
                     CapNhatLuc = CURRENT_TIMESTAMP"
            );
            foreach ($items as $item) {
                $qtyStr = number_format((float)$item['SoLuong'], 2, '.', '');
                $stmtCong->bind_param('sss', $phieu['MaKhoNhap'], $item['MaHang'], $qtyStr);
                $stmtCong->execute();
            }
            $stmtCong->close();

            $conn->commit();

            return [
                'ok' => true,
                'message' => 'Đã xác nhận kho đích tiếp nhận hàng cho phiếu ' . $maPhieuDC . '.'
            ];
        } catch (InvalidArgumentException $e) {
            if ($conn) {
                $conn->rollback();
            }
            return ['ok' => false, 'message' => $e->getMessage()];
        } catch (Throwable $e) {
            if ($conn) {
                $conn->rollback();
            }
            error_log('Loi Dieu Chuyen (confirmReceive): ' . $e->getMessage());
            return [
                'ok' => false,
                'message' => 'Có lỗi xảy ra khi xác nhận kho đích nhận hàng.'
            ];
        } finally {
            if ($conn) {
                $db->dongketnoi($conn);
            }
        }
    }

    // ==========================================
    // 9. DỮ LIỆU BÁO CÁO DANH SÁCH XUẤT KHO (UC5)
    // ==========================================

    function getBaoCaoXuat($filters = [])
    {
        // Chuyển đổi kỳ thống kê (Tháng / Quý / Năm / Khoảng ngày) thành TuNgay - DenNgay
        $kieuKy = trim((string)($filters['KieuKy'] ?? 'range'));
        $tuNgay = trim((string)($filters['TuNgay'] ?? ''));
        $denNgay = trim((string)($filters['DenNgay'] ?? ''));

        if ($kieuKy === 'month' && !empty($filters['Thang']) && preg_match('/^\d{4}-\d{2}$/', (string)$filters['Thang'])) {
            $tuNgay = $filters['Thang'] . '-01';
            $denNgay = date('Y-m-t', strtotime($tuNgay));
        } elseif ($kieuKy === 'quarter' && !empty($filters['Quy']) && !empty($filters['Nam'])) {
            $q = (int)$filters['Quy'];
            $y = (int)$filters['Nam'];
            if ($q >= 1 && $q <= 4 && $y >= 2000 && $y <= 2100) {
                $startMonth = ($q - 1) * 3 + 1;
                $endMonth = $startMonth + 2;
                $tuNgay = sprintf('%04d-%02d-01', $y, $startMonth);
                $denNgay = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $y, $endMonth)));
            }
        } elseif ($kieuKy === 'year' && !empty($filters['Nam'])) {
            $y = (int)$filters['Nam'];
            if ($y >= 2000 && $y <= 2100) {
                $tuNgay = sprintf('%04d-01-01', $y);
                $denNgay = sprintf('%04d-12-31', $y);
            }
        }

        $queryFilters = [
            'MaKhoNhap' => $filters['MaKhoNhap'] ?? '',
            'MaDanhMuc' => $filters['MaDanhMuc'] ?? '',
            'TrangThai' => $filters['TrangThai'] ?? '',
            'TuNgay' => $tuNgay,
            'DenNgay' => $denNgay,
        ];

        $receipts = $this->timKiemPhieu($queryFilters, 1000);

        $maDanhMuc = trim((string)($filters['MaDanhMuc'] ?? ''));
        $summaryByItem = [];
        $summaryByWarehouse = [];
        $totalReceipts = count($receipts);
        $cancelledCount = 0;
        $totalQuantity = 0.0;
        $totalValue = 0.0;

        foreach ($receipts as $r) {
            $isCancelled = ($r['TrangThai'] === 'Đã hủy');
            if ($isCancelled) {
                $cancelledCount++;
                continue;
            }

            $whName = $r['KhoNhap'];
            if (!isset($summaryByWarehouse[$whName])) {
                $summaryByWarehouse[$whName] = ['TenKho' => $whName, 'SoPhieu' => 0, 'TongSoLuong' => 0.0, 'TongGiaTri' => 0.0];
            }
            $summaryByWarehouse[$whName]['SoPhieu']++;

            foreach ($r['chiTiet'] as $ct) {
                if ($maDanhMuc !== '' && ($ct['MaDanhMuc'] ?? '') !== $maDanhMuc) {
                    continue;
                }
                $qty = (float)$ct['SoLuong'];
                $val = (float)$ct['ThanhTien'];
                $totalQuantity += $qty;
                $totalValue += $val;
                $summaryByWarehouse[$whName]['TongSoLuong'] += $qty;
                $summaryByWarehouse[$whName]['TongGiaTri'] += $val;

                $mh = $ct['MaHang'];
                if (!isset($summaryByItem[$mh])) {
                    $summaryByItem[$mh] = [
                        'MaHang' => $mh,
                        'TenHang' => $ct['TenHang'],
                        'TenDanhMuc' => $ct['TenDanhMuc'] ?? '',
                        'DonViTinh' => $ct['DonViTinh'],
                        'TongSoLuong' => 0.0,
                        'TongGiaTri' => 0.0,
                        'DonGiaTB' => 0.0,
                    ];
                }
                $summaryByItem[$mh]['TongSoLuong'] += $qty;
                $summaryByItem[$mh]['TongGiaTri'] += $val;
            }
        }

        foreach ($summaryByItem as &$it) {
            $it['DonGiaTB'] = $it['TongSoLuong'] > 0 ? round($it['TongGiaTri'] / $it['TongSoLuong'], 2) : 0.0;
        }
        unset($it);

        usort($summaryByItem, function ($a, $b) {
            return $b['TongGiaTri'] <=> $a['TongGiaTri'];
        });
        $summaryByWarehouse = array_values($summaryByWarehouse);
        usort($summaryByWarehouse, function ($a, $b) {
            return $b['TongGiaTri'] <=> $a['TongGiaTri'];
        });

        return [
            'receipts' => $receipts,
            'byItem' => $summaryByItem,
            'byWarehouse' => $summaryByWarehouse,
            'stats' => [
                'totalReceipts' => $totalReceipts,
                'cancelledCount' => $cancelledCount,
                'activeCount' => $totalReceipts - $cancelledCount,
                'totalQuantity' => $totalQuantity,
                'totalValue' => $totalValue,
            ],
            'range' => [
                'TuNgay' => $tuNgay,
                'DenNgay' => $denNgay,
            ],
        ];
    }

    function getDanhSachNamThang()
    {
        $db = new clsKetnoi();
        $conn = $db->moketnoi();

        try {
            $sql = "SELECT DISTINCT DATE_FORMAT(NgayDieuChuyen, '%Y-%m') AS Thang
                    FROM phieudieuchuyen
                    ORDER BY Thang DESC";
            $res = $conn->query($sql);
            $months = [];
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    if (!empty($row['Thang'])) {
                        $months[] = $row['Thang'];
                    }
                }
            }
            $currentMonth = (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m');
            if (!in_array($currentMonth, $months, true)) {
                array_unshift($months, $currentMonth);
            }
            return $months;
        } finally {
            $db->dongketnoi($conn);
        }
    }
>>>>>>> 3eae421 (update thu kho (xuat))
}
