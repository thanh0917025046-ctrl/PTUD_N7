<?php
require_once __DIR__ . '/bootstrap.php';
define('APP_ENTRY', true);
include_once __DIR__ . '/Controller/cAuth.php';

function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function money($value) { return number_format((float)$value, 0, ',', '.') . ' ₫'; }
function setFlash($type, $message) { $_SESSION['flash'] = ['type' => $type, 'message' => $message]; }
function getFlash() { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }

$auth = new clsCAuth();

if (isset($_GET['page']) && $_GET['page'] === 'logout') {
    $auth->DangXuat();
    header('Location: index.php');
    exit;
}

if (!isset($_SESSION['user_id'])) {
    include __DIR__ . '/View/frmLogin.php';
    exit;
}

$routes = [
    'nhanvien' => ['title' => 'Quản lý nhân viên', 'file' => 'nhanVien.php', 'roles' => ['CHUNPP'], 'icon' => '◉'],
    'baocaoton' => ['title' => 'Báo cáo tồn kho', 'file' => 'baoCaoTon.php', 'roles' => ['CHUNPP','THUKHO'], 'icon' => '▤'],
    'phieunhap' => [
        'title' => 'Lập Phiếu Nhập Kho',
        'file' => 'phieuNhap.php',
        'roles' => ['ADMIN','THUKHO'],
        'icon' => '▣'
    ],
    'baocaonhap' => [
        'title' => 'Báo Cáo Danh Sách Nhập Kho',
        'file' => 'baoCaoNhap.php',
        'roles' => ['ADMIN','THUKHO','KETOAN'],
        'icon' => '▤'
    ],
    'donban' => [
        'title' => 'Quản Lý Đơn Hàng',
        'file' => 'donBan.php',
        'roles' => ['ADMIN','NHANVIEN'],
        'icon' => '◫'
    ],
    'chitietdonban' => [
        'title' => 'Quản Lý Đơn Hàng',
        'file' => 'chiTietDonBan.php',
        'roles' => ['ADMIN','NHANVIEN'],
        'icon' => '◫',
        'hidden' => true
    ],
    'themkhachhang' => [
        'title' => 'Thêm Khách Hàng',
        'file' => 'themKhachHang.php',
        'roles' => ['ADMIN','NHANVIEN'],
        'icon' => '+',
        'hidden' => true
    ],
    'danhmuc' => [
        'title' => 'Danh Mục Hàng Hóa',
        'file' => 'danhMuc.php',
        'roles' => ['ADMIN','KETOAN'],
        'icon' => '▤'
    ],
    'timkiemcongno' => [
        'title' => 'Tìm Kiếm Công Nợ',
        'file' => 'danhMuc.php',
        'roles' => ['ADMIN','KETOAN'],
        'icon' => '⌕'
    ],
    'baocaocongno' => [
        'title' => 'Báo Cáo Công Nợ',
        'file' => 'danhMuc.php',
        'roles' => ['ADMIN','KETOAN'],
        'icon' => '◧'
    ],
    'ghinhanthanhtoan' => [
        'title' => 'Ghi Nhận Thanh Toán',
        'file' => 'danhMuc.php',
        'roles' => ['ADMIN','KETOAN'],
        'icon' => '◈'
    ],
    'dieuchuyen' => [
        'title' => 'Quản Lý Xuất & Điều Chuyển Kho',
        'file' => 'dieuChuyen.php',
        'roles' => ['ADMIN','THUKHO'],
        'icon' => '⇄'
    ],
    'baocaoxuat' => [
        'title' => 'Báo Cáo Danh Sách Xuất Kho',
        'file' => 'baoCaoXuat.php',
        'roles' => ['ADMIN','THUKHO','KETOAN','CHUNPP'],
        'icon' => '▥'
    ],
    'donnhap' => [
        'title' => 'Lập Đơn Đặt Nhập Hàng',
        'file' => 'donNhap.php',
        'roles' => ['ADMIN','CHUNPP'],
        'icon' => '▥'
    ],
    'phanquyen' => [
        'title' => 'Phân Quyền Người Dùng',
        'file' => 'phanQuyen.php',
        'roles' => ['ADMIN'],
        'icon' => '⚙'
    ],
    'taikhoan' => [
        'title' => 'Quản lý tài khoản',
        'file' => 'taiKhoan.php',
        'roles' => ['ADMIN'],
        'icon' => '♙'
    ],
];

// Admin chỉ quản lý quyền người dùng và tài khoản.
if ($_SESSION['role_code'] === 'ADMIN') {
    $routes = array_intersect_key($routes, array_flip(['phanquyen', 'taikhoan']));
}

function defaultPageForRole($role) {
    return match ($role) {
        'THUKHO' => 'phieunhap',
        'NHANVIEN' => 'donban',
        'KETOAN' => 'danhmuc',
        'CHUNPP' => 'donnhap',
        default => 'phanquyen',
    };
}

$page = $_GET['page'] ?? defaultPageForRole($_SESSION['role_code']);

if (!isset($routes[$page])) {
    $page = defaultPageForRole($_SESSION['role_code']);
}

$tabByPage = [
    'danhmuc' => 'danhmuc',
    'timkiemcongno' => 'timkiem',
    'baocaocongno' => 'baocao',
    'ghinhanthanhtoan' => 'thanhtoan',
];
if (isset($tabByPage[$page]) && !isset($_GET['tab'])) {
    $_GET['tab'] = $tabByPage[$page];
}

$route = $routes[$page];
$authorized = in_array($_SESSION['role_code'], $route['roles'], true);
$crudPermissions = [];
if ($authorized) {
    include_once __DIR__ . '/Model/mPhanQuyen.php';
    $crudPermissions = (new clsMPhanQuyen())->getCrudPermissions((int)$_SESSION['user_id']);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = strtolower((string)($_POST['uc_action'] ?? $_POST['action'] ?? ''));
        $requiredPermission = null;
        if ($page === 'chitietdonban') {
            $mode = strtolower((string)($_GET['mode'] ?? ''));
            $requiredPermission = in_array($mode, ['cancel', 'delete'], true) ? 'DELETE' : ($mode === 'edit' ? 'UPDATE' : null);
        } elseif ($page === 'themkhachhang') {
            $requiredPermission = 'INSERT';
        } elseif (in_array($action, ['delete', 'delete_account', 'delete_category'], true) || preg_match('/^(remove|cancel|huy)/', $action)) {
            $requiredPermission = 'DELETE';
        } elseif (in_array($action, ['add', 'add_category', 'create_account', 'save_don_ban', 'save_phieu_nhap', 'save_purchase', 'save_transfer'], true)) {
            $requiredPermission = 'INSERT';
        } elseif (in_array($action, ['edit', 'edit_account', 'edit_category', 'edit_phieu_nhap', 'edit_transfer', 'update_permissions', 'toggle_account', 'toggle_status', 'pay_invoice', 'confirm_receive'], true)) {
            $requiredPermission = 'UPDATE';
        }
        if ($requiredPermission === null || !in_array($requiredPermission, $crudPermissions, true)) $authorized = false;
    } elseif (!in_array('SELECT', $crudPermissions, true)) {
        $authorized = false;
    }
}

if ($page === 'baocaonhap' && $authorized && ($_GET['export'] ?? '') === 'xlsx') {
    require_once __DIR__ . '/Model/mPhieuNhap.php';
    $receipts = (new clsMPhieuNhap())->timKiemPhieuNhap($_GET);
    $cancelledCount = 0; $totalValue = 0;
    foreach ($receipts as $receipt) {
        if (bin2hex((string)$receipt['TrangThai']) === 'c490c3a32068e1bbb779') $cancelledCount++;
        else $totalValue += (float)$receipt['TotalAmt'];
    }
    $xml = static function ($value) { return htmlspecialchars((string)$value, ENT_XML1 | ENT_QUOTES, 'UTF-8'); };
    $col = static function ($n) { $s = ''; while ($n > 0) { $n--; $s = chr(65 + $n % 26) . $s; $n = intdiv($n, 26); } return $s; };
    $rows = [];
    $addRow = static function ($cells, $rowStyle = 0) use (&$rows, $xml, $col) {
        $r = count($rows) + 1; $items = [];
        foreach ($cells as $i => $cell) {
            [$value, $type, $style] = array_pad($cell, 3, 0); $style = $style ?: $rowStyle;
            $ref = $col($i + 1) . $r;
            if ($type === 'n') $items[] = '<c r="'.$ref.'" s="'.$style.'"><v>'.(float)$value.'</v></c>';
            else $items[] = '<c r="'.$ref.'" s="'.$style.'" t="inlineStr"><is><t xml:space="preserve">'.$xml($value).'</t></is></c>';
        }
        $rows[] = '<row r="'.$r.'">'.implode('', $items).'</row>';
    };
    $addRow([['Báo cáo danh sách nhập kho']], 1);
    $addRow([['Tổng số phiếu nhập'], [count($receipts), 'n', 2]]);
    $addRow([['Tổng giá trị nhập kho'], [$totalValue, 'n', 3]]);
    $addRow([['Số phiếu bị hủy'], [$cancelledCount, 'n', 2]]);
    $addRow([['']]);
    $addRow([['Số đơn hàng (OrderNo)'], ['Loại đơn'], ['Ngày lập'], ['Nhà cung cấp'], ['Tổng thanh toán'], ['Trạng thái']], 4);
    foreach ($receipts as $receipt) {
        $date = strtotime((string)$receipt['NgayLap']);
        $excelDate = $date ? (int)floor($date / 86400) + 25569 : null;
        $addRow([
            [$receipt['SoDonNhap']], [$receipt['LoaiDon']], [$excelDate ?? $receipt['NgayLap'], $excelDate ? 'n' : 's', $excelDate ? 5 : 0],
            [$receipt['TenNCC']], [(float)$receipt['TotalAmt'], 'n', 3], [$receipt['TrangThai']]
        ]);
    }
    $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><cols><col min="1" max="1" width="28" customWidth="1"/><col min="2" max="2" width="15" customWidth="1"/><col min="3" max="3" width="16" customWidth="1"/><col min="4" max="4" width="52" customWidth="1"/><col min="5" max="5" width="24" customWidth="1"/><col min="6" max="6" width="20" customWidth="1"/></cols><sheetData>'.implode('', $rows).'</sheetData><autoFilter ref="A6:F'.max(6, count($rows)).'"/></worksheet>';
    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="2"><numFmt numFmtId="164" formatCode="#,##0 &quot;₫&quot;"/><numFmt numFmtId="165" formatCode="yyyy-mm-dd"/></numFmts><fonts count="3"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="16"/><color rgb="FF17365D"/><name val="Calibri"/></font><font><b/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF2563EB"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="6"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0"/><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/><xf numFmtId="164" fontId="0" fillId="0" borderId="0" applyNumberFormat="1"/><xf numFmtId="0" fontId="2" fillId="2" borderId="0" applyFill="1"/><xf numFmtId="165" fontId="0" fillId="0" borderId="0" applyNumberFormat="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    $files = [
        '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
        '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
        'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Báo cáo nhập kho" sheetId="1" r:id="rId1"/></sheets></workbook>',
        'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
        'xl/styles.xml' => $styles, 'xl/worksheets/sheet1.xml' => $sheet,
    ];
    $zip = ''; $central = ''; $offset = 0; $dosDate = 0x5A21; $dosTime = 0;
    foreach ($files as $name => $data) {
        $compressed = gzdeflate($data); $crc = crc32($data); $nameLen = strlen($name);
        $local = pack('VvvvvvVVVvv', 0x04034b50, 20, 0, 8, $dosTime, $dosDate, $crc, strlen($compressed), strlen($data), $nameLen, 0).$name.$compressed;
        $zip .= $local;
        $central .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, 8, $dosTime, $dosDate, $crc, strlen($compressed), strlen($data), $nameLen, 0, 0, 0, 0, 0, $offset).$name;
        $offset += strlen($local);
    }
    $zip .= $central.pack('VvvvvVVv', 0x06054b50, 0, 0, count($files), count($files), strlen($central), strlen($zip), 0);
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="bao-cao-danh-sach-nhap-kho.xlsx"');
    header('Content-Length: '.strlen($zip)); echo $zip; exit;
}

if (in_array($page, ['phieunhap','baocaonhap'], true) && $authorized && ($_GET['export'] ?? '') === 'csv') {
    require_once __DIR__ . '/Model/mPhieuNhap.php';
    $receipts = (new clsMPhieuNhap())->timKiemPhieuNhap($_GET);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . ($page === 'baocaonhap' ? 'bao-cao-danh-sach-nhap-kho.csv' : 'chi-tiet-phieu-nhap.csv') . '"');
    $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF");
    if ($page === 'baocaonhap') {
        $cancelledCount = 0; $totalValue = 0;
        foreach ($receipts as $receipt) {
            if (bin2hex((string)$receipt['TrangThai']) === 'c490c3a32068e1bbb779') $cancelledCount++;
            else $totalValue += (float)$receipt['TotalAmt'];
        }
        fputcsv($out, ["B\u{00E1}o c\u{00E1}o danh s\u{00E1}ch nh\u{1EAD}p kho"]);
        fputcsv($out, ["T\u{1ED5}ng s\u{1ED1} phi\u{1EBF}u nh\u{1EAD}p", count($receipts)]);
        fputcsv($out, ["T\u{1ED5}ng gi\u{00E1} tr\u{1ECB} nh\u{1EAD}p kho", $totalValue]);
        fputcsv($out, ["S\u{1ED1} phi\u{1EBF}u b\u{1ECB} h\u{1EE7}y", $cancelledCount]);
        fputcsv($out, ['']);
        fputcsv($out, ["S\u{1ED1} \u{0111}\u{01A1}n h\u{00E0}ng (OrderNo)", "Lo\u{1EA1}i \u{0111}\u{01A1}n", "Ng\u{00E0}y l\u{1EAD}p", "Nh\u{00E0} cung c\u{1EA5}p", "T\u{1ED5}ng thanh to\u{00E1}n", "Tr\u{1EA1}ng th\u{00E1}i"]);
        foreach ($receipts as $receipt) fputcsv($out, [$receipt['SoDonNhap'],$receipt['LoaiDon'],$receipt['NgayLap'],$receipt['TenNCC'],$receipt['TotalAmt'],$receipt['TrangThai']]);
    } else {
        fputcsv($out, ["M\u{00E3} phi\u{1EBF}u", "S\u{1ED1} \u{0111}\u{01A1}n nh\u{1EAD}p", "Ng\u{00E0}y l\u{1EAD}p", "Nh\u{00E0} cung c\u{1EA5}p", "M\u{00E3} kho", "Tr\u{1EA1}ng th\u{00E1}i", "M\u{00E3} h\u{00E0}ng", "T\u{00EA}n h\u{00E0}ng", "S\u{1ED1} l\u{01B0}\u{1EE3}ng", "Gi\u{00E1} nh\u{1EAD}p", "Th\u{00E0}nh ti\u{1EC1}n"]);
        foreach ($receipts as $receipt) foreach ($receipt['chiTiet'] as $detail) fputcsv($out, [$receipt['MaPhieuNhap'],$receipt['SoDonNhap'],$receipt['NgayLap'],$receipt['TenNCC'],$receipt['MaKho'],$receipt['TrangThai'],$detail['MaHang'],$detail['TenHang'],$detail['SoLuongNhap'],$detail['GiaNhap'],$detail['ThanhTien']]);
    }
    fclose($out); exit;
}

if ($page === 'baocaoxuat' && $authorized && in_array($_GET['export'] ?? '', ['xlsx', 'csv'], true)) {
    require_once __DIR__ . '/Model/mDieuChuyen.php';
    $report = (new clsMDieuChuyen())->getBaoCaoXuat($_GET);
    $receipts = $report['receipts'];
    $stats = $report['stats'];

    if ($_GET['export'] === 'csv') {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="bao-cao-danh-sach-xuat-kho.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Báo cáo danh sách xuất kho']);
        fputcsv($out, ['Tổng số phiếu xuất', $stats['totalReceipts']]);
        fputcsv($out, ['Tổng số lượng xuất', $stats['totalQuantity']]);
        fputcsv($out, ['Tổng giá trị xuất kho', $stats['totalValue']]);
        fputcsv($out, ['Số phiếu bị hủy', $stats['cancelledCount']]);
        fputcsv($out, []);
        fputcsv($out, ['Mã phiếu', 'Ngày xuất', 'Kho xuất', 'Kho nhận', 'Thủ kho', 'Tổng SL', 'Tổng giá trị', 'Trạng thái', 'Ghi chú']);
        foreach ($receipts as $receipt) {
            fputcsv($out, [
                $receipt['MaPhieuDC'], $receipt['NgayDieuChuyen'], $receipt['KhoXuat'],
                $receipt['KhoNhap'], $receipt['TenThuKho'] ?? '', $receipt['TongSoLuong'],
                $receipt['TongGiaTri'], $receipt['TrangThai'], $receipt['GhiChu'] ?? '',
            ]);
        }
        fclose($out);
        exit;
    }

    require_once __DIR__ . '/Model/reportXlsx.php';
    $xml = static fn($value) => htmlspecialchars((string)$value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $column = static function (int $number): string {
        $name = '';
        while ($number > 0) {
            $number--;
            $name = chr(65 + ($number % 26)) . $name;
            $number = intdiv($number, 26);
        }
        return $name;
    };
    $rows = [];
    $addRow = static function (array $cells, int $rowStyle = 0) use (&$rows, $xml, $column): void {
        $rowNumber = count($rows) + 1;
        $xmlCells = [];
        foreach ($cells as $index => $cell) {
            [$value, $type, $style] = array_pad($cell, 3, 0);
            $style = $style ?: $rowStyle;
            $ref = $column($index + 1) . $rowNumber;
            if ($type === 'n') {
                $xmlCells[] = '<c r="' . $ref . '" s="' . $style . '"><v>' . (float)$value . '</v></c>';
            } else {
                $xmlCells[] = '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">' . $xml($value) . '</t></is></c>';
            }
        }
        $rows[] = '<row r="' . $rowNumber . '">' . implode('', $xmlCells) . '</row>';
    };
    $addRow([['Báo cáo danh sách xuất kho / điều chuyển']], 1);
    $addRow([['Tổng số phiếu xuất'], [$stats['totalReceipts'], 'n', 2]]);
    $addRow([['Tổng số lượng xuất'], [$stats['totalQuantity'], 'n', 2]]);
    $addRow([['Tổng giá trị xuất kho'], [$stats['totalValue'], 'n', 3]]);
    $addRow([['Số phiếu bị hủy'], [$stats['cancelledCount'], 'n', 2]]);
    $addRow([['']]);
    $addRow([['Mã phiếu'], ['Ngày xuất'], ['Kho xuất'], ['Kho nhận'], ['Thủ kho'], ['Tổng SL'], ['Tổng giá trị'], ['Trạng thái']], 4);
    foreach ($receipts as $receipt) {
        $timestamp = strtotime((string)$receipt['NgayDieuChuyen']);
        $excelDate = $timestamp ? (int)floor($timestamp / 86400) + 25569 : null;
        $addRow([
            [$receipt['MaPhieuDC']], [$excelDate ?? $receipt['NgayDieuChuyen'], $excelDate ? 'n' : 's', $excelDate ? 5 : 0],
            [$receipt['KhoXuat']], [$receipt['KhoNhap']], [$receipt['TenThuKho'] ?? ''],
            [(float)$receipt['TongSoLuong'], 'n', 2], [(float)$receipt['TongGiaTri'], 'n', 3], [$receipt['TrangThai']],
        ]);
    }
    $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><cols><col min="1" max="1" width="16" customWidth="1"/><col min="2" max="2" width="14" customWidth="1"/><col min="3" max="5" width="22" customWidth="1"/><col min="6" max="6" width="14" customWidth="1"/><col min="7" max="7" width="22" customWidth="1"/><col min="8" max="8" width="18" customWidth="1"/></cols><sheetData>' . implode('', $rows) . '</sheetData><autoFilter ref="A7:H' . max(7, count($rows)) . '"/></worksheet>';
    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="2"><numFmt numFmtId="164" formatCode="#,##0 &quot;₫&quot;"/><numFmt numFmtId="165" formatCode="yyyy-mm-dd"/></numFmts><fonts count="3"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="16"/><color rgb="FF17365D"/><name val="Calibri"/></font><font><b/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF2563EB"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="6"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0"/><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/><xf numFmtId="164" fontId="0" fillId="0" borderId="0" applyNumberFormat="1"/><xf numFmtId="0" fontId="2" fillId="2" borderId="0" applyFill="1"/><xf numFmtId="165" fontId="0" fillId="0" borderId="0" applyNumberFormat="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    $xlsx = reportXlsx($sheet, $styles, 'Báo cáo xuất kho');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="bao-cao-danh-sach-xuat-kho.xlsx"');
    header('Content-Length: ' . strlen($xlsx));
    echo $xlsx;
    exit;
}

if ($page === 'taikhoan' && $authorized && ($_GET['export'] ?? '') === 'csv') {
    require_once __DIR__ . '/Controller/cPhanQuyen.php';
    $rows=(new clsCPhanQuyen())->danhSachTaiKhoan($_GET);
    header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="bao-cao-danh-sach-tai-khoan.csv"');
    $out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");
    fputcsv($out,['ID','Tên đăng nhập','Họ tên','Nhóm quyền','Mã quyền','Quyền thao tác','Trạng thái','Mô tả']);
    foreach($rows as $a) fputcsv($out,[$a['MaTaiKhoan'],$a['TenDangNhap'],$a['HoTen'],$a['TenNhomQuyen'],$a['MaQuyen'],$a['QuyenThaoTac']??'',$a['TrangThai'],$a['Mota']]);
    fclose($out); exit;
}
ob_start();

if ($authorized) {
    include __DIR__ . '/View/' . $route['file'];
} else {
    include __DIR__ . '/View/forbidden.php';
}

$content = ob_get_clean();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($route['title']) ?> - THÀNHSHOP</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= (int)@filemtime(__DIR__ . '/assets/css/style.css') ?>">
    <script src="assets/js/app.js"></script>
</head>
<body>
<div class="app">

    <aside class="sidebar">
        <div class="brand">THÀNH<span>SHOP</span></div>

        <div class="role-chip">
            <?= e($_SESSION['role_name']) ?>
        </div>

        <div class="menu-title">
            Chức năng nghiệp vụ
        </div>

        <nav class="nav">
            <?php foreach ($routes as $key => $item): ?>
                <?php if (empty($item['hidden']) && in_array($_SESSION['role_code'], $item['roles'], true) && in_array('SELECT', $crudPermissions, true)): ?>
                    <a class="nav-link <?= ($page === $key || ($key === 'donban' && in_array($page,['chitietdonban','themkhachhang'],true))) ? 'active' : '' ?>" href="?page=<?= e($key) ?>">
                        <span><?= e($item['icon']) ?></span>
                        <?= e($item['title']) ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
    </aside>

    <main class="main">

        <header class="topbar">
            <div>
                <div class="page-title">
                    <?= e($route['title']) ?>
                </div>

                <div class="page-subtitle">
                    Hệ thống quản lý bán hàng
                </div>
            </div>

            <div class="user-box">

                <div class="avatar">
                    <?= e(mb_strtoupper(mb_substr($_SESSION['full_name'], 0, 1))) ?>
                </div>

                <div class="user-info">
                    <b><?= e($_SESSION['full_name']) ?></b>
                    <small><?= e($_SESSION['role_name']) ?></small>
                </div>

                <a href="?page=logout" class="top-logout">
                    Đăng xuất
                </a>

            </div>
        </header>

        <section class="content">

            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>">
                    <?= e($flash['message']) ?>
                </div>
            <?php endif; ?>

            <?= $content ?>

        </section>

    </main>

</div>
</body>
</html>
