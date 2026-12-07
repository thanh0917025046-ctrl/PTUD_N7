<?php
require_once __DIR__ . '/mChuNpp.php';

function requireStockReportAccess(mysqli $db, int $user): void
{
    $stmt = $db->prepare("SELECT 1 FROM TaiKhoan tk
        JOIN NhomQuyen nq ON nq.MaNhomQuyen=tk.MaNhomQuyen
        WHERE tk.MaTaiKhoan=? AND tk.TrangThai='Hoạt động'
          AND nq.MaQuyen IN ('CHUNPP','THUKHO')");
    $stmt->execute([$user]);
    if (!$stmt->get_result()->fetch_row()) {
        throw new DomainException('Bạn không có quyền thực hiện chức năng này');
    }
}

class BaoCaoTon
{
    const HEADERS = ['Mã hàng', 'Tên hàng', 'Tên kho', 'Ngày nhập gần nhất', 'Tồn đầu', 'Nhập', 'Xuất', 'Tồn cuối'];

    function __construct(private mysqli $db) {}

    function data(string $from, string $to, string $warehouse): array
    {
        foreach ([$from, $to] as $date) {
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if (!$parsed || $parsed->format('Y-m-d') !== $date) $this->invalid();
        }
        $start = $this->db->query('SELECT NgayKhoiTao FROM MocTonKho')->fetch_column();
        if (!$start || $from < $start || $to < $from) $this->invalid();
        if ($warehouse !== '') {
            $stmt = $this->db->prepare('SELECT 1 FROM Kho WHERE MaKho=?');
            $stmt->execute([$warehouse]);
            if (!$stmt->get_result()->fetch_row()) $this->invalid();
        }
        $stmt = $this->db->prepare("SELECT j.MaHang, h.TenHang, k.TenKho,
            DATE_FORMAT(MAX(CASE WHEN NOT j.KhoiTao AND j.BienDong > 0 AND j.NgayGhiNhan BETWEEN ? AND ? THEN j.NgayGhiNhan END), '%d/%m/%Y') NgayNhap,
            SUM(CASE WHEN j.KhoiTao OR j.NgayGhiNhan < ? THEN j.BienDong ELSE 0 END) TonDau,
            SUM(CASE WHEN NOT j.KhoiTao AND j.NgayGhiNhan >= ? THEN GREATEST(j.BienDong,0) ELSE 0 END) Nhap,
            SUM(CASE WHEN NOT j.KhoiTao AND j.NgayGhiNhan >= ? THEN GREATEST(-j.BienDong,0) ELSE 0 END) Xuat,
            SUM(j.BienDong) TonCuoi, j.MaKho MaKhoKey
            FROM NhatKyTonKho j JOIN Kho k ON k.MaKho=j.MaKho JOIN HangHoa h ON h.MaHang=j.MaHang
            WHERE j.NgayGhiNhan <= ? AND (?='' OR j.MaKho=?)
            GROUP BY j.MaKho,j.MaHang,h.TenHang,k.TenKho
            HAVING TonDau <> 0 OR Nhap <> 0 OR Xuat <> 0
            ORDER BY j.MaKho,j.MaHang");
        $stmt->execute([$from, $to, $from, $from, $from, $to, $warehouse, $warehouse]);
        return $stmt->get_result()->fetch_all(MYSQLI_NUM);
    }

    function movementDetails(string $from, string $to, string $warehouse, string $product): array
    {
        $stmt = $this->db->prepare("SELECT NgayGhiNhan,
            CASE WHEN BienDong > 0 THEN 'Nhập' ELSE 'Xuất' END AS Loai,
            SUM(ABS(BienDong)) AS SoLuong
            FROM NhatKyTonKho
            WHERE MaKho=? AND MaHang=? AND KhoiTao=FALSE AND BienDong<>0
              AND NgayGhiNhan BETWEEN ? AND ?
            GROUP BY NgayGhiNhan, Loai
            ORDER BY NgayGhiNhan, Loai");
        $stmt->execute([$warehouse, $product, $from, $to]);
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    private function invalid(): never
    {
        throw new DomainException('Điều kiện báo cáo không hợp lệ hoặc ngoài phạm vi dữ liệu được phép xem');
    }

    static function excel(array $snapshot, string $code): string
    {
        require_once __DIR__ . '/reportXlsx.php';
        $xml = static fn($value) => htmlspecialchars((string)$value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        [$from, $to, $warehouse] = $snapshot['filters'];
        $data = [
            ['Báo cáo tồn kho', $code], ['Từ ngày', $from, 'Đến ngày', $to],
            ['Kho', $warehouse ?: 'Tất cả kho'], self::HEADERS,
        ];
        $sheet = '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><cols><col min="1" max="8" width="23" customWidth="1"/></cols><sheetData>';
        $exportRows = array_map(static fn($row) => array_slice($row, 0, count(self::HEADERS)), $snapshot['rows']);
        foreach (array_merge($data, $exportRows) as $i => $row) {
            $sheet .= '<row r="' . ($i + 1) . '">';
            foreach ($row as $j => $value) {
                $sheet .= $i >= count($data) && $j >= 4
                    ? '<c><v>' . $xml($value) . '</v></c>'
                    : '<c t="inlineStr"><is><t>' . $xml($value) . '</t></is></c>';
            }
            $sheet .= '</row>';
        }
        $styles = '<?xml version="1.0" encoding="UTF-8"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="1"><xf xfId="0"/></cellXfs></styleSheet>';
        return reportXlsx($sheet . '</sheetData></worksheet>', $styles, 'Báo cáo tồn kho');
    }
}
