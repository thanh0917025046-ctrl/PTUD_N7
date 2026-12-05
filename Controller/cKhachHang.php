<?php
require_once __DIR__ . '/../Model/mKhachHang.php';

class clsCKhachHang {
    public const CHINH_SACH_NO = [
        'Cửa hàng' => ['HanNo' => 30, 'HanMucNo' => '50000000.00'],
        'Đại lý'   => ['HanNo' => 20, 'HanMucNo' => '40000000.00'],
        'Siêu thị' => ['HanNo' => 15, 'HanMucNo' => '30000000.00'],
    ];
    public function themKhachHang($data) {
        $fields = ['LoaiKH', 'TenKH', 'DienThoai', 'DiaChi'];
        $v = [];
        foreach ($fields as $key) {
            $v[$key] = is_string($data[$key] ?? null) ? trim($data[$key]) : '';
        }
        // Không chấp nhận khoảng trắng hay ký tự thừa trong số điện thoại.
        $v['DienThoai'] = is_string($data['DienThoai'] ?? null) ? $data['DienThoai'] : '';
        if (!isset(self::CHINH_SACH_NO[$v['LoaiKH']])) {
            return ['ok'=>false,'message'=>'Vui lòng chọn loại khách hàng hợp lệ.'];
        }
        if ($v['TenKH'] === '') {
            return ['ok'=>false,'message'=>'Vui lòng nhập tên khách hàng.'];
        }
        // Lưu tên đầy đủ theo định dạng: Cửa hàng An Phát
        $v['TenKH'] = $v['LoaiKH'] . ' ' . $v['TenKH'];
        if (mb_strlen($v['TenKH'], 'UTF-8') > 150) {
            return ['ok'=>false,'message'=>'Tên đầy đủ không được vượt quá 150 ký tự.'];
        }
        if (!preg_match('/\A0[0-9]{9}\z/', $v['DienThoai'])) {
            return ['ok'=>false,'message'=>'Số điện thoại phải bắt đầu bằng 0 và có đúng 10 chữ số.'];
        }
        if ($v['DiaChi'] === '' || mb_strlen($v['DiaChi']) > 255) {
            return ['ok'=>false,'message'=>'Địa chỉ phải từ 1 đến 255 ký tự.'];
        }
        // Chính sách lấy từ loại khách hàng, không tin giá trị POST.
        $chinhSach = self::CHINH_SACH_NO[$v['LoaiKH']];
        $v['HanNo'] = $chinhSach['HanNo'];
        $v['HanMucNo'] = $chinhSach['HanMucNo'];
        try {
            $ma = (new clsMKhachHang())->them($v);
            return ['ok'=>true,'ma'=>$ma,'message'=>'Thêm khách hàng '.$ma.' thành công.'];
        } catch (Throwable $ex) {
            error_log('themKhachHang: '.$ex->getMessage());
            return ['ok'=>false,'message'=>'Không thể lưu khách hàng. Vui lòng thử lại.'];
        }
    }
}
