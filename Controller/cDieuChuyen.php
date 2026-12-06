<?php
<<<<<<< HEAD
if (!defined('APP_ENTRY')) { http_response_code(403); exit; }
include_once __DIR__ . '/../Model/mDieuChuyen.php';

class clsCDieuChuyen {
    function layKho() { return (new clsMDieuChuyen())->getKho(); }
    function layHangVaTon() { return (new clsMDieuChuyen())->getHangVaTon(); }
    function layPhieuGanDay() { return (new clsMDieuChuyen())->getPhieuGanDay(); }
    function taoMaPreview() { return (new clsMDieuChuyen())->nextCode(); }

    function luuPhieu($data, $maThuKho) {
        try {
            if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role_code'] ?? '', ['ADMIN','THUKHO'], true)
                || (int)$_SESSION['user_id'] !== (int)$maThuKho) {
                throw new InvalidArgumentException('Bạn không có quyền lập phiếu điều chuyển.');
            }
            $token = $data['dc_token'] ?? null;
            if (!is_string($token) || !isset($_SESSION['dc_drafts'][$token])) {
                throw new InvalidArgumentException('Phiên lập phiếu không hợp lệ hoặc phiếu đã được lưu. Vui lòng mở phiếu mới.');
            }
            foreach (['MaKhoXuat','MaKhoNhap','GhiChu'] as $key) {
                if (isset($data[$key]) && !is_string($data[$key])) throw new InvalidArgumentException('Dữ liệu phiếu không hợp lệ.');
            }
            $khoXuat = trim($data['MaKhoXuat'] ?? '');
            $khoNhap = trim($data['MaKhoNhap'] ?? '');
            $note = trim($data['GhiChu'] ?? '');
            if ($khoXuat === '' || $khoNhap === '') throw new InvalidArgumentException('Vui lòng chọn kho xuất và kho nhập.');
            if ($khoXuat === $khoNhap) throw new InvalidArgumentException('Kho xuất và kho nhập không được trùng nhau.');
            if (mb_strlen($note, 'UTF-8') > 500) throw new InvalidArgumentException('Ghi chú không được vượt quá 500 ký tự.');
            $maHang = $data['MaHang'] ?? [];
            $soLuong = $data['SoLuong'] ?? [];
            $donGia = $data['DonGia'] ?? [];
            if (!is_array($maHang) || !is_array($soLuong) || !is_array($donGia)
                || array_keys($maHang) !== array_keys($soLuong) || array_keys($maHang) !== array_keys($donGia)) {
                throw new InvalidArgumentException('Chi tiết hàng hóa không hợp lệ.');
            }
            if (!$maHang || count($maHang) > 200) throw new InvalidArgumentException('Phiếu phải có từ 1 đến 200 dòng hàng.');
            $rows = [];
            foreach ($maHang as $i => $mh) {
                if (!is_string($mh) || trim($mh) === '' || !is_string($soLuong[$i]) || !is_string($donGia[$i])) {
                    throw new InvalidArgumentException('Vui lòng nhập đầy đủ mặt hàng, số lượng và đơn giá.');
                }
                // Giữ chuỗi gốc để Model kiểm tra trước khi chuyển sang số.
                $rows[] = ['MaHang'=>trim($mh), 'SoLuong'=>trim($soLuong[$i]), 'DonGia'=>trim($donGia[$i])];
            }
            $result = (new clsMDieuChuyen())->savePhieu([
                'MaKhoXuat'=>$khoXuat, 'MaKhoNhap'=>$khoNhap,
                'MaThuKho'=>(int)$maThuKho, 'GhiChu'=>$note,
            ], $rows);
            if ($result['ok']) unset($_SESSION['dc_drafts'][$token]);
            return $result;
        } catch (InvalidArgumentException $e) {
            return ['ok'=>false, 'message'=>$e->getMessage()];
=======
if (!defined('APP_ENTRY')) {
    http_response_code(403);
    exit;
}

include_once __DIR__ . '/../Model/mDieuChuyen.php';

class clsCDieuChuyen
{
    private function model()
    {
        return new clsMDieuChuyen();
    }

    // ==========================================
    // 1. DANH MỤC & DỮ LIỆU KHỞI TẠO
    // ==========================================

    function layKho()
    {
        return $this->model()->getKho();
    }

    function layDanhMuc()
    {
        return $this->model()->getDanhMuc();
    }

    function layHangVaTon()
    {
        return $this->model()->getHangVaTon();
    }

    function layHangTheoKho($maKho)
    {
        if (!is_string($maKho) || trim($maKho) === '') {
            return [];
        }
        return $this->model()->getHangTheoKho(trim($maKho));
    }

    function layPhieuGanDay()
    {
        return $this->model()->getPhieuGanDay();
    }

    function taoMaPreview()
    {
        return $this->model()->nextCode();
    }

    function layDanhSachThang()
    {
        return $this->model()->getDanhSachNamThang();
    }

    // ==========================================
    // 2. TRA CỨU PHIẾU XUẤT / CHUYỂN KHO (UC4)
    // ==========================================

    function timKiemPhieu($filters = [])
    {
        return $this->model()->timKiemPhieu(is_array($filters) ? $filters : []);
    }

    function layChiTietPhieu($maPhieuDC)
    {
        if (!is_string($maPhieuDC) || trim($maPhieuDC) === '') {
            return null;
        }
        return $this->model()->getPhieuByCode(trim($maPhieuDC));
    }

    // ==========================================
    // 3. BÁO CÁO DANH SÁCH XUẤT KHO (UC5)
    // ==========================================

    function layBaoCaoXuat($filters = [])
    {
        return $this->model()->getBaoCaoXuat(is_array($filters) ? $filters : []);
    }

    // ==========================================
    // 4. KIỂM TRA QUYỀN & TOKEN
    // ==========================================

    private function kiemTraQuyen($allowedRoles = ['ADMIN', 'THUKHO'])
    {
        if (session_status() !== PHP_SESSION_ACTIVE || !isset($_SESSION['user_id'])) {
            throw new InvalidArgumentException(
                'Phiên làm việc đã hết hạn, vui lòng đăng nhập lại.'
            );
        }

        $role = $_SESSION['role_code'] ?? '';
        if (!in_array($role, $allowedRoles, true)) {
            throw new InvalidArgumentException(
                'Bạn không có quyền thực hiện thao tác trên phiếu xuất/điều chuyển.'
            );
        }

        $maThuKho = filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT);
        if ($maThuKho === false || $maThuKho <= 0) {
            throw new InvalidArgumentException('Thông tin tài khoản không hợp lệ.');
        }

        return (int)$maThuKho;
    }

    private function kiemTraToken($data)
    {
        $token = $data['dc_token'] ?? '';

        if (
            !is_string($token) ||
            $token === '' ||
            !isset($_SESSION['dc_drafts']) ||
            !is_array($_SESSION['dc_drafts']) ||
            !isset($_SESSION['dc_drafts'][$token])
        ) {
            throw new InvalidArgumentException(
                'Phiên lập phiếu không hợp lệ hoặc phiếu đã được lưu. Vui lòng mở phiếu mới.'
            );
        }

        return $token;
    }

    private function kiemTraDuLieuPhieu($data)
    {
        if (!is_array($data)) {
            throw new InvalidArgumentException('Dữ liệu gửi lên không hợp lệ.');
        }

        foreach (['MaKhoXuat', 'MaKhoNhap', 'GhiChu', 'TrangThai'] as $key) {
            if (isset($data[$key]) && !is_string($data[$key])) {
                throw new InvalidArgumentException('Dữ liệu phiếu không hợp lệ.');
            }
        }

        $khoXuat = trim($data['MaKhoXuat'] ?? '');
        $khoNhap = trim($data['MaKhoNhap'] ?? '');
        $ghiChu = trim($data['GhiChu'] ?? '');
        $trangThai = trim($data['TrangThai'] ?? 'Đã duyệt');

        if ($khoXuat === '' || $khoNhap === '') {
            throw new InvalidArgumentException('Vui lòng chọn kho xuất và kho nhập.');
        }

        if ($khoXuat === $khoNhap) {
            throw new InvalidArgumentException('Kho xuất và kho nhập không được trùng nhau.');
        }

        if (mb_strlen($ghiChu, 'UTF-8') > 500) {
            throw new InvalidArgumentException('Ghi chú không được vượt quá 500 ký tự.');
        }

        if (!in_array($trangThai, ['Đã duyệt', 'Chờ nhập kho'], true)) {
            $trangThai = 'Đã duyệt';
        }

        return [
            'MaKhoXuat' => $khoXuat,
            'MaKhoNhap' => $khoNhap,
            'GhiChu' => $ghiChu,
            'TrangThai' => $trangThai,
        ];
    }

    private function kiemTraChiTiet($data)
    {
        $maHang = $data['MaHang'] ?? [];
        $soLuong = $data['SoLuong'] ?? [];
        $donGia = $data['DonGia'] ?? [];

        if (!is_array($maHang) || !is_array($soLuong) || !is_array($donGia)) {
            throw new InvalidArgumentException('Chi tiết hàng hóa không hợp lệ.');
        }

        if (
            array_keys($maHang) !== array_keys($soLuong) ||
            array_keys($maHang) !== array_keys($donGia)
        ) {
            throw new InvalidArgumentException('Dữ liệu hàng hóa không đồng nhất.');
        }

        $soDong = count($maHang);
        if ($soDong < 1 || $soDong > 200) {
            throw new InvalidArgumentException('Phiếu phải có từ 1 đến 200 dòng hàng.');
        }

        $rows = [];
        foreach ($maHang as $i => $mh) {
            if (!is_string($mh) || !is_string($soLuong[$i]) || !is_string($donGia[$i])) {
                throw new InvalidArgumentException('Dữ liệu mặt hàng không hợp lệ.');
            }

            $mh = trim($mh);
            $sl = trim($soLuong[$i]);
            $dg = trim($donGia[$i]);

            if ($mh === '' || $sl === '' || $dg === '') {
                throw new InvalidArgumentException('Vui lòng nhập đầy đủ mặt hàng, số lượng và đơn giá.');
            }

            $rows[] = [
                'MaHang' => $mh,
                'SoLuong' => $sl,
                'DonGia' => $dg
            ];
        }

        return $rows;
    }

    // ==========================================
    // 5. LƯU PHIẾU XUẤT / CHUYỂN KHO (UC1 & UC6)
    // ==========================================

    function luuPhieu($data, $maThuKho = null)
    {
        try {
            $maThuKhoSession = $this->kiemTraQuyen();

            if (!is_array($data)) {
                throw new InvalidArgumentException('Dữ liệu gửi lên không hợp lệ.');
            }

            $token = $this->kiemTraToken($data);
            $header = $this->kiemTraDuLieuPhieu($data);
            $rows = $this->kiemTraChiTiet($data);

            $result = $this->model()->savePhieu(
                [
                    'MaKhoXuat' => $header['MaKhoXuat'],
                    'MaKhoNhap' => $header['MaKhoNhap'],
                    'MaThuKho' => $maThuKhoSession,
                    'GhiChu' => $header['GhiChu'],
                    'TrangThai' => $header['TrangThai'],
                ],
                $rows
            );

            if (!empty($result['ok'])) {
                unset($_SESSION['dc_drafts'][$token]);
            }

            return $result;
        } catch (InvalidArgumentException $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        } catch (Throwable $e) {
            error_log('Controller Dieu Chuyen (save): ' . $e->getMessage());
            return [
                'ok' => false,
                'message' => 'Có lỗi xảy ra khi xử lý phiếu điều chuyển.'
            ];
        }
    }

    // ==========================================
    // 6. SỬA PHIẾU XUẤT KHO (UC2)
    // ==========================================

    function suaPhieu($data)
    {
        try {
            $this->kiemTraQuyen();

            if (!is_array($data)) {
                throw new InvalidArgumentException('Dữ liệu cập nhật không hợp lệ.');
            }

            $maPhieuDC = trim((string)($data['MaPhieuDC'] ?? ''));
            $maKhoNhap = trim((string)($data['MaKhoNhap'] ?? ''));
            $ghiChu = trim((string)($data['GhiChu'] ?? ''));

            if ($maPhieuDC === '') {
                throw new InvalidArgumentException('Thiếu mã phiếu xuất kho cần sửa.');
            }
            if ($maKhoNhap === '') {
                throw new InvalidArgumentException('Vui lòng chọn kho nhận.');
            }
            if (mb_strlen($ghiChu, 'UTF-8') > 500) {
                throw new InvalidArgumentException('Ghi chú không được vượt quá 500 ký tự.');
            }

            $rows = $this->kiemTraChiTiet($data);

            return $this->model()->updatePhieu(
                $maPhieuDC,
                [
                    'MaKhoNhap' => $maKhoNhap,
                    'GhiChu' => $ghiChu,
                ],
                $rows
            );
        } catch (InvalidArgumentException $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        } catch (Throwable $e) {
            error_log('Controller Dieu Chuyen (edit): ' . $e->getMessage());
            return [
                'ok' => false,
                'message' => 'Có lỗi xảy ra khi cập nhật phiếu xuất kho.'
            ];
        }
    }

    // ==========================================
    // 7. HỦY PHIẾU XUẤT KHO (UC3)
    // ==========================================

    function huyPhieu($data)
    {
        try {
            $this->kiemTraQuyen();

            $maPhieuDC = trim((string)($data['MaPhieuDC'] ?? ''));
            $lyDoHuy = trim((string)($data['LyDoHuy'] ?? ''));

            if ($maPhieuDC === '') {
                throw new InvalidArgumentException('Thiếu mã phiếu xuất kho cần hủy.');
            }
            if (mb_strlen($lyDoHuy, 'UTF-8') > 300) {
                throw new InvalidArgumentException('Lý do hủy không được vượt quá 300 ký tự.');
            }

            return $this->model()->cancelPhieu($maPhieuDC, $lyDoHuy);
        } catch (InvalidArgumentException $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        } catch (Throwable $e) {
            error_log('Controller Dieu Chuyen (cancel): ' . $e->getMessage());
            return [
                'ok' => false,
                'message' => 'Không thể hủy phiếu do lỗi kết nối CSDL, dữ liệu tồn kho chưa bị thay đổi.'
            ];
        }
    }

    // ==========================================
    // 8. XÁC NHẬN KHO ĐÍCH ĐÃ NHẬP HÀNG
    // ==========================================

    function xacNhanNhapKho($data)
    {
        try {
            $this->kiemTraQuyen();

            $maPhieuDC = trim((string)($data['MaPhieuDC'] ?? ''));
            if ($maPhieuDC === '') {
                throw new InvalidArgumentException('Thiếu mã phiếu cần xác nhận.');
            }

            return $this->model()->confirmReceive($maPhieuDC);
        } catch (InvalidArgumentException $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        } catch (Throwable $e) {
            error_log('Controller Dieu Chuyen (confirmReceive): ' . $e->getMessage());
            return [
                'ok' => false,
                'message' => 'Có lỗi xảy ra khi xác nhận kho đích tiếp nhận hàng.'
            ];
>>>>>>> 3eae421 (update thu kho (xuat))
        }
    }
}
