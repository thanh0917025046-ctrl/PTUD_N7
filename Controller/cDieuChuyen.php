
<?php
if (!defined('APP_ENTRY')) {
    http_response_code(403);
    exit;
}

include_once __DIR__ . '/../Model/mDieuChuyen.php';

class clsCDieuChuyen
{
    // ==========================================
    // 1. KHỞI TẠO MODEL
    // ==========================================

    private function model()
    {
        return new clsMDieuChuyen();
    }

    // ==========================================
    // 2. LẤY DANH SÁCH KHO
    // ==========================================

    function layKho()
    {
        return $this->model()->getKho();
    }

    // ==========================================
    // 3. LẤY DANH SÁCH HÀNG HÓA VÀ TỒN KHO
    // ==========================================

    function layHangVaTon()
    {
        return $this->model()->getHangVaTon();
    }

    // Lấy hàng hóa theo kho được chọn.

    function layHangTheoKho($maKho)
    {
        if (!is_string($maKho) || trim($maKho) === '') {
            return [];
        }

        return $this->model()->getHangTheoKho(trim($maKho));
    }

    // ==========================================
    // 4. LẤY DANH SÁCH PHIẾU GẦN ĐÂY
    // ==========================================

    function layPhieuGanDay()
    {
        return $this->model()->getPhieuGanDay();
    }

    // ==========================================
    // 5. TẠO MÃ PHIẾU XEM TRƯỚC
    // ==========================================

    function taoMaPreview()
    {
        return $this->model()->nextCode();
    }

    // ==========================================
    // 6. KIỂM TRA QUYỀN LẬP PHIẾU
    // ==========================================

    private function kiemTraQuyen()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new InvalidArgumentException(
                'Phiên đăng nhập không hợp lệ. Vui lòng đăng nhập lại.'
            );
        }

        if (!isset($_SESSION['user_id'])) {
            throw new InvalidArgumentException(
                'Bạn cần đăng nhập để lập phiếu điều chuyển.'
            );
        }

        $role = $_SESSION['role_code'] ?? '';

        if (!in_array($role, ['ADMIN', 'THUKHO'], true)) {
            throw new InvalidArgumentException(
                'Bạn không có quyền lập phiếu điều chuyển.'
            );
        }

        $maThuKho = filter_var(
            $_SESSION['user_id'],
            FILTER_VALIDATE_INT
        );

        if ($maThuKho === false || $maThuKho <= 0) {
            throw new InvalidArgumentException(
                'Thông tin tài khoản không hợp lệ.'
            );
        }

        return (int)$maThuKho;
    }

    // ==========================================
    // 7. KIỂM TRA TOKEN PHIÊN LẬP PHIẾU
    // ==========================================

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

    // ==========================================
    // 8. KIỂM TRA DỮ LIỆU PHIẾU
    // ==========================================

    private function kiemTraDuLieuPhieu($data)
    {
        if (!is_array($data)) {
            throw new InvalidArgumentException(
                'Dữ liệu gửi lên không hợp lệ.'
            );
        }

        // Kiểm tra kiểu dữ liệu.

        foreach (['MaKhoXuat', 'MaKhoNhap', 'GhiChu'] as $key) {
            if (
                isset($data[$key]) &&
                !is_string($data[$key])
            ) {
                throw new InvalidArgumentException(
                    'Dữ liệu phiếu không hợp lệ.'
                );
            }
        }

        $khoXuat = trim($data['MaKhoXuat'] ?? '');
        $khoNhap = trim($data['MaKhoNhap'] ?? '');
        $ghiChu = trim($data['GhiChu'] ?? '');

        if ($khoXuat === '' || $khoNhap === '') {
            throw new InvalidArgumentException(
                'Vui lòng chọn kho xuất và kho nhập.'
            );
        }

        if ($khoXuat === $khoNhap) {
            throw new InvalidArgumentException(
                'Kho xuất và kho nhập không được trùng nhau.'
            );
        }

        if (mb_strlen($ghiChu, 'UTF-8') > 500) {
            throw new InvalidArgumentException(
                'Ghi chú không được vượt quá 500 ký tự.'
            );
        }

        return [
            'MaKhoXuat' => $khoXuat,
            'MaKhoNhap' => $khoNhap,
            'GhiChu' => $ghiChu
        ];
    }

    // ==========================================
    // 9. KIỂM TRA DANH SÁCH HÀNG HÓA
    // ==========================================

    private function kiemTraChiTiet($data)
    {
        $maHang = $data['MaHang'] ?? [];
        $soLuong = $data['SoLuong'] ?? [];
        $donGia = $data['DonGia'] ?? [];

        if (
            !is_array($maHang) ||
            !is_array($soLuong) ||
            !is_array($donGia)
        ) {
            throw new InvalidArgumentException(
                'Chi tiết hàng hóa không hợp lệ.'
            );
        }

        // Các mảng phải có cùng chỉ số.

        if (
            array_keys($maHang) !== array_keys($soLuong) ||
            array_keys($maHang) !== array_keys($donGia)
        ) {
            throw new InvalidArgumentException(
                'Dữ liệu hàng hóa không đồng nhất.'
            );
        }

        $soDong = count($maHang);

        if ($soDong < 1 || $soDong > 200) {
            throw new InvalidArgumentException(
                'Phiếu phải có từ 1 đến 200 dòng hàng.'
            );
        }

        $rows = [];

        foreach ($maHang as $i => $mh) {

            if (
                !is_string($mh) ||
                !is_string($soLuong[$i]) ||
                !is_string($donGia[$i])
            ) {
                throw new InvalidArgumentException(
                    'Dữ liệu mặt hàng không hợp lệ.'
                );
            }

            $mh = trim($mh);
            $sl = trim($soLuong[$i]);
            $dg = trim($donGia[$i]);

            if ($mh === '' || $sl === '' || $dg === '') {
                throw new InvalidArgumentException(
                    'Vui lòng nhập đầy đủ mặt hàng, số lượng và đơn giá.'
                );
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
    // 10. LƯU PHIẾU ĐIỀU CHUYỂN
    // ==========================================

    function luuPhieu($data, $maThuKho = null)
    {
        try {

            // Bước 1: Kiểm tra quyền bằng session.
            // Không sử dụng mã thủ kho do trình duyệt gửi lên.

            $maThuKhoSession = $this->kiemTraQuyen();

            // Bước 2: Kiểm tra dữ liệu đầu vào.

            if (!is_array($data)) {
                throw new InvalidArgumentException(
                    'Dữ liệu gửi lên không hợp lệ.'
                );
            }

            // Bước 3: Kiểm tra token lập phiếu.

            $token = $this->kiemTraToken($data);

            // Bước 4: Kiểm tra thông tin phiếu.

            $header = $this->kiemTraDuLieuPhieu($data);

            // Bước 5: Kiểm tra chi tiết hàng hóa.

            $rows = $this->kiemTraChiTiet($data);

            // Bước 6: Gọi Model lưu phiếu.

            $result = $this->model()->savePhieu(
                [
                    'MaKhoXuat' => $header['MaKhoXuat'],
                    'MaKhoNhap' => $header['MaKhoNhap'],
                    'MaThuKho' => $maThuKhoSession,
                    'GhiChu' => $header['GhiChu']
                ],
                $rows
            );

            // Bước 7: Chỉ xóa token khi lưu thành công.

            if (!empty($result['ok'])) {
                unset($_SESSION['dc_drafts'][$token]);
            }

            return $result;

        } catch (InvalidArgumentException $e) {

            return [
                'ok' => false,
                'message' => $e->getMessage()
            ];

        } catch (Throwable $e) {

            error_log(
                'Controller Dieu Chuyen: ' . $e->getMessage()
            );

            return [
                'ok' => false,
                'message' => 'Có lỗi xảy ra khi xử lý phiếu điều chuyển.'
            ];
        }
    }
}
