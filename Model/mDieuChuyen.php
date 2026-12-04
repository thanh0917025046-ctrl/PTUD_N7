
<?php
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
            $code = $this->nextCodeWithConn($conn);
            return $code;
        } finally {
            $db->dongketnoi($conn);
        }
    }

    // ==========================================
    // 2. LẤY DANH SÁCH KHO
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

    // Lấy hàng hóa và tồn kho của một kho cụ thể.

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
    // 4. LẤY DANH SÁCH PHIẾU GẦN ĐÂY
    // ==========================================

    function getPhieuGanDay()
    {
        $db = new clsKetnoi();
        $conn = $db->moketnoi();

        try {
            $sql = "SELECT
                        p.MaPhieuDC,
                        p.NgayDieuChuyen,
                        kx.TenKho AS KhoXuat,
                        kn.TenKho AS KhoNhap,
                        p.TongGiaTri,
                        p.TrangThai
                    FROM phieudieuchuyen p
                    INNER JOIN kho kx
                        ON kx.MaKho = p.MaKhoXuat
                    INNER JOIN kho kn
                        ON kn.MaKho = p.MaKhoNhap
                    ORDER BY
                        p.NgayDieuChuyen DESC,
                        p.MaPhieuDC DESC
                    LIMIT 12";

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
    // 5. LƯU PHIẾU ĐIỀU CHUYỂN
    // ==========================================

    function savePhieu($header, $rows)
    {
        $db = new clsKetnoi();

        $conn = null;
        $locked = false;

        try {

            // ----------------------------------
            // BƯỚC 1: KIỂM TRA DỮ LIỆU ĐẦU VÀO
            // ----------------------------------

            if (
                empty($header['MaKhoXuat']) ||
                empty($header['MaKhoNhap'])
            ) {
                throw new InvalidArgumentException(
                    'Vui lòng chọn kho xuất và kho nhập.'
                );
            }

            if (
                $header['MaKhoXuat'] === $header['MaKhoNhap']
            ) {
                throw new InvalidArgumentException(
                    'Kho xuất và kho nhập không được trùng nhau.'
                );
            }

            if (
                empty($header['MaThuKho']) ||
                !ctype_digit((string)$header['MaThuKho']) ||
                (int)$header['MaThuKho'] <= 0
            ) {
                throw new InvalidArgumentException(
                    'Mã thủ kho không hợp lệ.'
                );
            }

            if (!is_array($rows) || count($rows) == 0) {
                throw new InvalidArgumentException(
                    'Phiếu điều chuyển phải có ít nhất một mặt hàng.'
                );
            }

            // ----------------------------------
            // BƯỚC 2: KIỂM TRA CHI TIẾT HÀNG HÓA
            // ----------------------------------

            $prepared = [];
            $seen = [];
            $total = 0;

            foreach ($rows as $row) {

                $maHang = trim((string)($row['MaHang'] ?? ''));
                $soLuong = trim((string)($row['SoLuong'] ?? ''));
                $donGia = trim((string)($row['DonGia'] ?? ''));

                if ($maHang === '') {
                    throw new InvalidArgumentException(
                        'Mã hàng không được để trống.'
                    );
                }

                // Không cho phép thêm một mặt hàng hai lần.

                if (isset($seen[$maHang])) {
                    throw new InvalidArgumentException(
                        'Mặt hàng ' . $maHang . ' bị trùng.'
                    );
                }

                $seen[$maHang] = true;

                // Số lượng phải lớn hơn 0, tối đa 2 chữ số thập phân.

                if (
                    !preg_match('/^[0-9]{1,15}(\.[0-9]{1,2})?$/', $soLuong) ||
                    (float)$soLuong <= 0
                ) {
                    throw new InvalidArgumentException(
                        'Số lượng của hàng ' . $maHang . ' không hợp lệ.'
                    );
                }

                // Đơn giá không được âm.

                if (
                    !preg_match('/^[0-9]{1,15}(\.[0-9]{1,2})?$/', $donGia)
                ) {
                    throw new InvalidArgumentException(
                        'Đơn giá của hàng ' . $maHang . ' không hợp lệ.'
                    );
                }

                $thanhTien = round(
                    (float)$soLuong * (float)$donGia,
                    2
                );

                $total += $thanhTien;

                $prepared[] = [
                    'MaHang' => $maHang,
                    'SoLuong' => $soLuong,
                    'DonGia' => number_format((float)$donGia, 2, '.', ''),
                    'ThanhTien' => number_format($thanhTien, 2, '.', '')
                ];
            }

            if ($total > 9999999999999999.99) {
                throw new InvalidArgumentException(
                    'Tổng giá trị phiếu vượt giới hạn cho phép.'
                );
            }

            // Sắp xếp mã hàng để hạn chế xung đột khóa khi nhiều
            // người cùng thao tác tồn kho.

            usort($prepared, function ($a, $b) {
                return strcmp($a['MaHang'], $b['MaHang']);
            });

            // ----------------------------------
            // BƯỚC 3: KẾT NỐI VÀ BẮT ĐẦU TRANSACTION
            // ----------------------------------

            $conn = $db->moketnoi();

            // Khóa tạo mã phiếu để tránh trùng mã.

            $lockResult = $conn->query(
                "SELECT GET_LOCK('qlbh7_dieuchuyen_code', 10) AS LockOK"
            );

            $lockRow = $lockResult->fetch_assoc();

            if ((int)$lockRow['LockOK'] !== 1) {
                throw new RuntimeException(
                    'Không thể khóa mã phiếu.'
                );
            }

            $locked = true;

            $conn->begin_transaction();

            // ----------------------------------
            // BƯỚC 4: KIỂM TRA KHO
            // ----------------------------------

            $sqlKho = "SELECT MaKho
                       FROM kho
                       WHERE MaKho IN (?, ?)
                         AND TrangThai = 'Hoạt động'
                       FOR UPDATE";

            $stmtKho = $conn->prepare($sqlKho);

            $stmtKho->bind_param(
                'ss',
                $header['MaKhoXuat'],
                $header['MaKhoNhap']
            );

            $stmtKho->execute();

            $resultKho = $stmtKho->get_result();

            if ($resultKho->num_rows != 2) {
                throw new InvalidArgumentException(
                    'Kho xuất hoặc kho nhập không hợp lệ.'
                );
            }

            $stmtKho->close();

            // ----------------------------------
            // BƯỚC 5: KIỂM TRA TỒN KHO XUẤT
            // ----------------------------------

            $sqlTon = "SELECT
                           tk.SoLuongTon
                       FROM tonkho tk
                       INNER JOIN hanghoa hh
                           ON hh.MaHang = tk.MaHang
                       WHERE tk.MaKho = ?
                         AND tk.MaHang = ?
                         AND hh.TrangThai = 'Hoạt động'
                       FOR UPDATE";

            $stmtTon = $conn->prepare($sqlTon);

            foreach ($prepared as $item) {

                $stmtTon->bind_param(
                    'ss',
                    $header['MaKhoXuat'],
                    $item['MaHang']
                );

                $stmtTon->execute();

                $resultTon = $stmtTon->get_result();
                $stock = $resultTon->fetch_assoc();

                if (!$stock) {
                    throw new InvalidArgumentException(
                        'Hàng hóa ' . $item['MaHang'] .
                        ' không có trong kho xuất.'
                    );
                }

                if (
                    (float)$stock['SoLuongTon'] <
                    (float)$item['SoLuong']
                ) {
                    throw new InvalidArgumentException(
                        'Số lượng hàng ' . $item['MaHang'] .
                        ' vượt quá số lượng tồn kho.'
                    );
                }
            }

            $stmtTon->close();

            // ----------------------------------
            // BƯỚC 6: TẠO MÃ PHIẾU VÀ LƯU PHIẾU
            // ----------------------------------

            $maPhieu = $this->nextCodeWithConn($conn);

            if (strlen($maPhieu) > 20) {
                throw new RuntimeException(
                    'Mã phiếu vượt quá độ dài cho phép.'
                );
            }

            $ngay = date('Y-m-d');

            $ghiChu = trim(
                (string)($header['GhiChu'] ?? '')
            );

            $tongGiaTri = number_format(
                $total,
                2,
                '.',
                ''
            );

            $trangThai = 'Đã duyệt';

            $sqlPhieu = "INSERT INTO phieudieuchuyen
                        (
                            MaPhieuDC,
                            MaKhoXuat,
                            MaKhoNhap,
                            MaThuKho,
                            NgayDieuChuyen,
                            GhiChu,
                            TongGiaTri,
                            TrangThai
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

            $stmtPhieu = $conn->prepare($sqlPhieu);

            $maThuKho = (int)$header['MaThuKho'];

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

            // ----------------------------------
            // BƯỚC 7: LƯU CHI TIẾT PHIẾU
            // ----------------------------------

            $sqlChiTiet = "INSERT INTO chitietdieuchuyen
                          (
                              MaPhieuDC,
                              MaHang,
                              SoLuong,
                              DonGia,
                              ThanhTien
                          )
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

            // ----------------------------------
            // BƯỚC 8: TRỪ TỒN KHO XUẤT
            // ----------------------------------

            $sqlTru = "UPDATE tonkho
                       SET
                           SoLuongTon = SoLuongTon - ?,
                           CapNhatLuc = CURRENT_TIMESTAMP
                       WHERE MaKho = ?
                         AND MaHang = ?
                         AND SoLuongTon >= ?";

            $stmtTru = $conn->prepare($sqlTru);

            foreach ($prepared as $item) {

                $stmtTru->bind_param(
                    'ssss',
                    $item['SoLuong'],
                    $header['MaKhoXuat'],
                    $item['MaHang'],
                    $item['SoLuong']
                );

                $stmtTru->execute();

                if ($stmtTru->affected_rows !== 1) {
                    throw new RuntimeException(
                        'Không thể cập nhật tồn kho xuất.'
                    );
                }
            }

            $stmtTru->close();

            // ----------------------------------
            // BƯỚC 9: CỘNG TỒN KHO NHẬN
            // ----------------------------------

            // Nếu mặt hàng chưa có trong kho nhận:
            // Tạo dòng tồn kho mới.
            //
            // Nếu đã có:
            // Cộng số lượng vào tồn kho hiện tại.

            $sqlCong = "INSERT INTO tonkho
                        (
                            MaKho,
                            MaHang,
                            SoLuongTon,
                            CapNhatLuc
                        )
                        VALUES (?, ?, ?, CURRENT_TIMESTAMP)
                        ON DUPLICATE KEY UPDATE
                            SoLuongTon = SoLuongTon + VALUES(SoLuongTon),
                            CapNhatLuc = CURRENT_TIMESTAMP";

            $stmtCong = $conn->prepare($sqlCong);

            foreach ($prepared as $item) {

                $stmtCong->bind_param(
                    'sss',
                    $header['MaKhoNhap'],
                    $item['MaHang'],
                    $item['SoLuong']
                );

                $stmtCong->execute();
            }

            $stmtCong->close();

            // ----------------------------------
            // BƯỚC 10: HOÀN TẤT
            // ----------------------------------

            $conn->commit();

            return [
                'ok' => true,
                'code' => $maPhieu,
                'message' => 'Lập phiếu điều chuyển thành công: ' . $maPhieu
            ];

        } catch (InvalidArgumentException $e) {

            if ($conn) {
                $conn->rollback();
            }

            return [
                'ok' => false,
                'message' => $e->getMessage()
            ];

        } catch (Throwable $e) {

            if ($conn) {
                $conn->rollback();
            }

            error_log('Loi Dieu Chuyen: ' . $e->getMessage());

            return [
                'ok' => false,
                'message' => 'Có lỗi xảy ra khi lưu phiếu điều chuyển. Vui lòng kiểm tra dữ liệu và thử lại.'
            ];

        } finally {

            if ($conn) {

                if ($locked) {
                    try {
                        $conn->query(
                            "SELECT RELEASE_LOCK('qlbh7_dieuchuyen_code')"
                        );
                    } catch (Throwable $e) {
                        // Không xử lý thêm.
                    }
                }

                $db->dongketnoi($conn);
            }
        }
    }
}
