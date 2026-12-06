<?php
include_once __DIR__ . '/../Model/mDanhMuc.php';

class clsCDanhMuc {
    private function isValidDate($d) {
        if ($d === '') return true;
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) return false;
        [$y, $m, $day] = array_map('intval', explode('-', $d));
        if ($y < 1900 or $y > 2100) return false;
        return checkdate($m, $day, $y);
    }

    public function layDanhMuc() {
        $m = new clsMDanhMuc();
        return $m->getDanhMuc();
    }

    public function layDanhSach() {
        return $this->layDanhMuc();
    }

    public function goiYMaMoi($rows = null) {
        if (!is_array($rows)) {
            $rows = $this->layDanhMuc();
        }
        $maxNum = 0;
        foreach ($rows as $r) {
            $code = (string)($r['MaDanhMuc'] ?? '');
            if (preg_match('/(\d+)$/', $code, $m)) {
                $num = (int)$m[1];
                if ($num > $maxNum) $maxNum = $num;
            }
        }
        return 'DM' . str_pad((string)($maxNum + 1), 3, '0', STR_PAD_LEFT);
    }

    public function themDanhMuc($data) {
        $ma = trim($data['MaDanhMuc'] ?? '');
        $ten = trim($data['ChungLoai'] ?? '');
        $mota = trim($data['MoTa'] ?? '');
        $trangthai = trim($data['TrangThai'] ?? 'Hoạt động');

        if ($ma === '' and $ten === '') {
            return ['ok' => false, 'message' => 'Vui lòng nhập đầy đủ Mã danh mục và Tên danh mục.'];
        }
        if ($ma === '') {
            return ['ok' => false, 'message' => 'Mã danh mục không được để trống.'];
        }
        if (!preg_match('/^[A-Za-z0-9_-]{2,20}$/', $ma)) {
            return ['ok' => false, 'message' => 'Mã danh mục chỉ được chứa chữ, số, gạch dưới hoặc gạch ngang (2-20 ký tự).'];
        }
        if ($ten === '') {
            return ['ok' => false, 'message' => 'Tên danh mục không được để trống.'];
        }
        if (mb_strlen($ten) > 120) {
            return ['ok' => false, 'message' => 'Tên danh mục không được vượt quá 120 ký tự.'];
        }
        if (!in_array($trangthai, ['Hoạt động', 'Ngừng hoạt động'], true)) {
            return ['ok' => false, 'message' => 'Trạng thái danh mục không hợp lệ.'];
        }

        $m = new clsMDanhMuc();
        return $m->addDanhMuc($ma, $ten, $mota, $trangthai);
    }

    public function suaDanhMuc($data) {
        $ma = trim($data['MaDanhMuc'] ?? '');
        $ten = trim($data['ChungLoai'] ?? '');
        $mota = trim($data['MoTa'] ?? '');
        $trangthai = trim($data['TrangThai'] ?? 'Hoạt động');

        if ($ma === '') {
            return ['ok' => false, 'message' => 'Thiếu mã danh mục cần cập nhật.'];
        }
        if ($ten === '') {
            return ['ok' => false, 'message' => 'Tên danh mục không được để trống.'];
        }
        if (mb_strlen($ten) > 120) {
            return ['ok' => false, 'message' => 'Tên danh mục không được vượt quá 120 ký tự.'];
        }
        if (!in_array($trangthai, ['Hoạt động', 'Ngừng hoạt động'], true)) {
            return ['ok' => false, 'message' => 'Trạng thái danh mục không hợp lệ.'];
        }

        $m = new clsMDanhMuc();
        return $m->updateDanhMuc($ma, $ten, $mota, $trangthai);
    }

    public function doiTrangThai($ma) {
        $ma = trim((string)$ma);
        if ($ma === '') {
            return ['ok' => false, 'message' => 'Thiếu mã danh mục để đổi trạng thái.'];
        }
        $m = new clsMDanhMuc();
        return $m->toggleTrangThai($ma);
    }

    public function xoaDanhMuc($ma) {
        $ma = trim((string)$ma);
        if ($ma === '') {
            return ['ok' => false, 'message' => 'Thiếu mã danh mục cần xóa.'];
        }
        $m = new clsMDanhMuc();
        return $m->deleteDanhMuc($ma);
    }

    public function layKhachHang() {
        $m = new clsMDanhMuc();
        return $m->layKhachHang();
    }

    public function traCuuCongNo($q) {
        $maKH = trim($q['ma_kh'] ?? '');
        $tuNgay = trim($q['tu_ngay'] ?? '');
        $denNgay = trim($q['den_ngay'] ?? '');

        $isSearching = array_key_exists('ma_kh', $q) or array_key_exists('tu_ngay', $q) or array_key_exists('den_ngay', $q);
        if ($isSearching and $maKH === '' and $tuNgay === '' and $denNgay === '') {
            return [
                'ok' => false,
                'message' => 'Vui lòng nhập ít nhất một điều kiện tìm kiếm (Mã đơn / Mã hoặc Tên KH, Từ ngày hoặc Đến ngày).',
                'rows' => []
            ];
        }
        if ($maKH !== '') {
            if (mb_strlen($maKH) > 50) {
                return ['ok' => false, 'message' => 'Từ khóa tìm kiếm không được vượt quá 50 ký tự.', 'rows' => []];
            }
            if (!preg_match('/^[\p{L}\p{N}\s._-]+$/u', $maKH)) {
                return ['ok' => false, 'message' => 'Từ khóa tìm kiếm chứa ký tự không hợp lệ.', 'rows' => []];
            }
        }
        if (!$this->isValidDate($tuNgay)) {
            return ['ok' => false, 'message' => 'Từ ngày không hợp lệ (định dạng YYYY-MM-DD, năm 1900 - 2100).', 'rows' => []];
        }
        if (!$this->isValidDate($denNgay)) {
            return ['ok' => false, 'message' => 'Đến ngày không hợp lệ (định dạng YYYY-MM-DD, năm 1900 - 2100).', 'rows' => []];
        }
        if ($tuNgay !== '' and $denNgay !== '' and $tuNgay > $denNgay) {
            return ['ok' => false, 'message' => 'Từ ngày không được lớn hơn Đến ngày.', 'rows' => []];
        }

        $m = new clsMDanhMuc();
        $rows = $m->timCongNo($maKH, $tuNgay, $denNgay);

        $msg = '';
        if (empty($rows)) {
            $msg = ($maKH !== '' or $tuNgay !== '' or $denNgay !== '')
                ? 'Không tìm thấy đơn hàng / công nợ phù hợp với điều kiện đã nhập.'
                : 'Hiện chưa có dữ liệu công nợ đơn hàng nào.';
        }

        return [
            'ok' => true,
            'message' => $msg,
            'rows' => $rows
        ];
    }

    public function xemBaoCao($q) {
        $tuNgay = trim($q['tu_ngay'] ?? '');
        $denNgay = trim($q['den_ngay'] ?? '');
        $maKH = trim($q['ma_kh'] ?? 'Tất cả');
        $trangThai = trim($q['trang_thai'] ?? 'Tất cả');

        if (!$this->isValidDate($tuNgay)) {
            return ['ok' => false, 'message' => 'Từ ngày báo cáo không hợp lệ (năm 1900 - 2100).', 'report' => []];
        }
        if (!$this->isValidDate($denNgay)) {
            return ['ok' => false, 'message' => 'Đến ngày báo cáo không hợp lệ (năm 1900 - 2100).', 'report' => []];
        }
        if ($tuNgay !== '' and $denNgay !== '' and $tuNgay > $denNgay) {
            return ['ok' => false, 'message' => 'Khoảng thời gian báo cáo không hợp lệ: Từ ngày không được lớn hơn Đến ngày.', 'report' => []];
        }
        if ($maKH === '') {
            return ['ok' => false, 'message' => 'Vui lòng chọn khách hàng hoặc chọn "Tất cả khách hàng".', 'report' => []];
        }
        if ($maKH !== 'Tất cả' and !preg_match('/^[A-Za-z0-9_-]{1,30}$/', $maKH)) {
            return ['ok' => false, 'message' => 'Mã khách hàng lọc báo cáo không hợp lệ.', 'report' => []];
        }
        if (!in_array($trangThai, ['Tất cả', 'Còn nợ', 'Đã thanh toán'], true)) {
            return ['ok' => false, 'message' => 'Trạng thái thanh toán không hợp lệ.', 'report' => []];
        }

        $m = new clsMDanhMuc();
        $report = $m->lapBaoCaoCongNo($tuNgay, $denNgay, $maKH, $trangThai);
        $msg = empty($report['rows']) ? 'Không có dữ liệu công nợ trong khoảng lọc đã chọn.' : '';

        return [
            'ok' => true,
            'message' => $msg,
            'report' => $report
        ];
    }

    public function layHoaDon() {
        $m = new clsMDanhMuc();
        return $m->layHoaDonConNo();
    }

    public function layLichSuThanhToan($limit = 15) {
        $m = new clsMDanhMuc();
        return $m->layLichSuThanhToan($limit);
    }

    public function thanhToan($data) {
        $soDonHang = trim($data['SoDonHang'] ?? '');
        $rawTien = trim((string)($data['SoTienThu'] ?? ''));
        $ngayTT = trim($data['NgayThanhToan'] ?? '');
        $phuongThuc = trim($data['PhuongThuc'] ?? '');
        $noiDung = trim($data['NoiDung'] ?? '');

        if ($soDonHang === '') {
            return ['ok' => false, 'message' => 'Vui lòng chọn hóa đơn cần thanh toán.'];
        }
        if ($rawTien === '' or !is_numeric($rawTien)) {
            return ['ok' => false, 'message' => 'Vui lòng nhập số tiền thanh toán hợp lệ.'];
        }
        $soTienThu = (float)$rawTien;
        if ($soTienThu <= 0) {
            return ['ok' => false, 'message' => 'Số tiền thanh toán phải lớn hơn 0 ₫.'];
        }
        if ($ngayTT === '' or !$this->isValidDate($ngayTT)) {
            return ['ok' => false, 'message' => 'Ngày thanh toán không hợp lệ hoặc đang để trống.'];
        }
        if (!in_array($phuongThuc, ['Tiền mặt', 'Chuyển khoản'], true)) {
            return ['ok' => false, 'message' => 'Phương thức thanh toán không hợp lệ.'];
        }

        $m = new clsMDanhMuc();
        return $m->ghiNhanThanhToan($soDonHang, $soTienThu, $ngayTT, $phuongThuc, $noiDung);
    }
}