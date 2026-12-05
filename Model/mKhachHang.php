<?php
require_once __DIR__ . '/mKetnoi.php';

class clsMKhachHang {
    public function them($data) {
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        try {
            for ($i = 0; $i < 5; $i++) {
                $r = $conn->query("SELECT COALESCE(MAX(CAST(SUBSTRING(MaKH,3) AS UNSIGNED)),0)+1 AS n FROM khachhang WHERE MaKH REGEXP '^KH[0-9]+$'");
                $ma = 'KH' . str_pad((string)$r->fetch_assoc()['n'], 3, '0', STR_PAD_LEFT);
                $stmt = $conn->prepare("INSERT INTO khachhang (MaKH,TenKH,DienThoai,DiaChi,HanNo,HanMucNo,NoTrongHan,NoQuaHan,TrangThai) VALUES (?,?,?,?,?,?,0,0,'Hoạt động')");
                try {
                    $stmt->bind_param('ssssis', $ma, $data['TenKH'], $data['DienThoai'], $data['DiaChi'], $data['HanNo'], $data['HanMucNo']);
                    $stmt->execute();
                    return $ma;
                } catch (mysqli_sql_exception $ex) {
                    if ((int)$ex->getCode() !== 1062) throw $ex;
                } finally {
                    $stmt->close();
                }
            }
            throw new RuntimeException('Không tạo được mã khách hàng duy nhất.');
        } finally {
            $p->dongketnoi($conn);
        }
    }
}
