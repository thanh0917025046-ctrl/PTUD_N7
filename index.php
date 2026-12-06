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
    'baocaoton' => ['title' => 'Báo cáo tồn kho', 'file' => 'baoCaoTon.php', 'roles' => ['CHUNPP'], 'icon' => '▤'],
    'phieunhap' => [
        'title' => 'Lập Phiếu Nhập Kho',
        'file' => 'phieuNhap.php',
        'roles' => ['ADMIN','THUKHO'],
        'icon' => '▣',
        'url' => '?page=phieunhap'
    ],
    'donban' => [
        'title' => 'Quản Lý Đơn Hàng',
        'file' => 'donBan.php',
        'roles' => ['ADMIN','NHANVIEN'],
<<<<<<< HEAD
        'icon' => '◫'
=======
        'icon' => '◫',
        'url' => '?page=donban'
>>>>>>> Update danh muc feature and index.php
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
        'icon' => '▤',
        'url' => '?page=danhmuc&tab=danhmuc'
    ],
    'timkiemcongno' => [
        'title' => 'Tìm Kiếm Công Nợ',
        'file' => 'danhMuc.php',
        'roles' => ['ADMIN','KETOAN'],
        'icon' => '⌕',
        'url' => '?page=timkiemcongno&tab=timkiem'
    ],
    'baocaocongno' => [
        'title' => 'Báo Cáo Công Nợ',
        'file' => 'danhMuc.php',
        'roles' => ['ADMIN','KETOAN'],
        'icon' => '◧',
        'url' => '?page=baocaocongno&tab=baocao'
    ],
    'ghinhanthanhtoan' => [
        'title' => 'Ghi Nhận Thanh Toán',
        'file' => 'danhMuc.php',
        'roles' => ['ADMIN','KETOAN'],
        'icon' => '◈',
        'url' => '?page=ghinhanthanhtoan&tab=thanhtoan'
    ],
    'dieuchuyen' => [
        'title' => 'Lập Phiếu Điều Chuyển',
        'file' => 'dieuChuyen.php',
        'roles' => ['ADMIN','THUKHO'],
        'icon' => '⇄',
        'url' => '?page=dieuchuyen'
    ],
    'donnhap' => [
        'title' => 'Lập Đơn Đặt Nhập Hàng',
        'file' => 'donNhap.php',
        'roles' => ['ADMIN','CHUNPP'],
        'icon' => '▥',
        'url' => '?page=donnhap'
    ],
    'phanquyen' => [
        'title' => 'Phân Quyền Người Dùng',
        'file' => 'phanQuyen.php',
        'roles' => ['ADMIN'],
<<<<<<< HEAD
        'icon' => '⚙'
=======
        'icon' => '⚙',
        'url' => '?page=phanquyen'
>>>>>>> Update danh muc feature and index.php
    ],
    'taikhoan' => [
        'title' => 'Quản lý tài khoản',
        'file' => 'taiKhoan.php',
        'roles' => ['ADMIN'],
        'icon' => '♙'
    ],
];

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
    'danhmuc'          => 'danhmuc',
    'timkiemcongno'    => 'timkiem',
    'baocaocongno'     => 'baocao',
    'ghinhanthanhtoan' => 'thanhtoan',
];
if (isset($tabByPage[$page]) && !isset($_GET['tab'])) {
    $_GET['tab'] = $tabByPage[$page];
}

$route = $routes[$page];
$authorized = in_array($_SESSION['role_code'], $route['roles'], true);

if ($page === 'phieunhap' && $authorized && ($_GET['export'] ?? '') === 'csv') {
    require_once __DIR__ . '/Model/mPhieuNhap.php';
    $receipts = (new clsMPhieuNhap())->timKiemPhieuNhap($_GET);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="chi-tiet-phieu-nhap.csv"');
    $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ["M\u{00E3} phi\u{1EBF}u", "S\u{1ED1} \u{0111}\u{01A1}n nh\u{1EAD}p", "Ng\u{00E0}y l\u{1EAD}p", "Nh\u{00E0} cung c\u{1EA5}p", "M\u{00E3} kho", "Tr\u{1EA1}ng th\u{00E1}i", "M\u{00E3} h\u{00E0}ng", "T\u{00EA}n h\u{00E0}ng", "S\u{1ED1} l\u{01B0}\u{1EE3}ng", "Gi\u{00E1} nh\u{1EAD}p", "Th\u{00E0}nh ti\u{1EC1}n"]);
    foreach ($receipts as $receipt) {
        foreach ($receipt['chiTiet'] as $detail) {
            fputcsv($out, [$receipt['MaPhieuNhap'],$receipt['SoDonNhap'],$receipt['NgayLap'],$receipt['TenNCC'],$receipt['MaKho'],$receipt['TrangThai'],$detail['MaHang'],$detail['TenHang'],$detail['SoLuongNhap'],$detail['GiaNhap'],$detail['ThanhTien']]);
        }
    }
    fclose($out); exit;
}

<<<<<<< HEAD
if ($page === 'taikhoan' && $authorized && ($_GET['export'] ?? '') === 'csv') {
    require_once __DIR__ . '/Controller/cPhanQuyen.php';
    $rows=(new clsCPhanQuyen())->danhSachTaiKhoan($_GET);
    header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="bao-cao-danh-sach-tai-khoan.csv"');
    $out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");
    fputcsv($out,['Báo cáo danh sách tài khoản',count($rows)]);fputcsv($out,['ID','Tên đăng nhập','Họ tên','Nhóm quyền','Mã quyền','Trạng thái','Mô tả']);
    foreach($rows as $a)fputcsv($out,[$a['MaTaiKhoan'],$a['TenDangNhap'],$a['HoTen'],$a['TenNhomQuyen'],$a['MaQuyen'],$a['TrangThai'],$a['Mota']]);fclose($out);exit;
=======
<<<<<<< HEAD
if ($page === 'baocaoxuat' && $authorized && in_array($_GET['export'] ?? '', ['xlsx', 'csv'], true)) {
    require_once __DIR__ . '/Model/mDieuChuyen.php';
    $report = (new clsMDieuChuyen())->getBaoCaoXuat($_GET);
    $receipts = $report['receipts'];
    $stats = $report['stats'];

    if (($_GET['export'] ?? '') === 'csv') {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="bao-cao-danh-sach-xuat-kho.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Báo cáo danh sách xuất kho']);
        fputcsv($out, ['Tổng số phiếu xuất', $stats['totalReceipts']]);
        fputcsv($out, ['Tổng số lượng xuất', $stats['totalQuantity']]);
        fputcsv($out, ['Tổng giá trị xuất kho', $stats['totalValue']]);
        fputcsv($out, ['Số phiếu bị hủy', $stats['cancelledCount']]);
        fputcsv($out, ['']);
        fputcsv($out, ['Mã phiếu', 'Ngày xuất', 'Kho xuất', 'Kho nhận', 'Thủ kho', 'Tổng SL', 'Tổng giá trị', 'Trạng thái', 'Ghi chú']);
        foreach ($receipts as $r) {
            fputcsv($out, [
                $r['MaPhieuDC'],
                $r['NgayDieuChuyen'],
                $r['KhoXuat'],
                $r['KhoNhap'],
                $r['TenThuKho'] ?? '',
                $r['TongSoLuong'],
                $r['TongGiaTri'],
                $r['TrangThai'],
                $r['GhiChu'] ?? ''
            ]);
        }
        fclose($out);
        exit;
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
    $addRow([['Báo cáo danh sách xuất kho / điều chuyển']], 1);
    $addRow([['Tổng số phiếu xuất'], [$stats['totalReceipts'], 'n', 2]]);
    $addRow([['Tổng số lượng xuất'], [$stats['totalQuantity'], 'n', 2]]);
    $addRow([['Tổng giá trị xuất kho'], [$stats['totalValue'], 'n', 3]]);
    $addRow([['Số phiếu bị hủy'], [$stats['cancelledCount'], 'n', 2]]);
    $addRow([['']]);
    $addRow([['Mã phiếu'], ['Ngày xuất'], ['Kho xuất'], ['Kho nhận'], ['Thủ kho'], ['Tổng SL'], ['Tổng giá trị'], ['Trạng thái']], 4);
    foreach ($receipts as $r) {
        $date = strtotime((string)$r['NgayDieuChuyen']);
        $excelDate = $date ? (int)floor($date / 86400) + 25569 : null;
        $addRow([
            [$r['MaPhieuDC']],
            [$excelDate ?? $r['NgayDieuChuyen'], $excelDate ? 'n' : 's', $excelDate ? 5 : 0],
            [$r['KhoXuat']],
            [$r['KhoNhap']],
            [$r['TenThuKho'] ?? ''],
            [(float)$r['TongSoLuong'], 'n', 2],
            [(float)$r['TongGiaTri'], 'n', 3],
            [$r['TrangThai']]
        ]);
    }
    $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><cols><col min="1" max="1" width="16" customWidth="1"/><col min="2" max="2" width="14" customWidth="1"/><col min="3" max="3" width="22" customWidth="1"/><col min="4" max="4" width="22" customWidth="1"/><col min="5" max="5" width="22" customWidth="1"/><col min="6" max="6" width="14" customWidth="1"/><col min="7" max="7" width="22" customWidth="1"/><col min="8" max="8" width="18" customWidth="1"/></cols><sheetData>'.implode('', $rows).'</sheetData><autoFilter ref="A7:H'.max(7, count($rows)).'"/></worksheet>';
    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="2"><numFmt numFmtId="164" formatCode="#,##0 &quot;₫&quot;"/><numFmt numFmtId="165" formatCode="yyyy-mm-dd"/></numFmts><fonts count="3"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="16"/><color rgb="FF17365D"/><name val="Calibri"/></font><font><b/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF2563EB"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="6"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0"/><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/><xf numFmtId="164" fontId="0" fillId="0" borderId="0" applyNumberFormat="1"/><xf numFmtId="0" fontId="2" fillId="2" borderId="0" applyFill="1"/><xf numFmtId="165" fontId="0" fillId="0" borderId="0" applyNumberFormat="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    $files = [
        '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
        '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
        'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Báo cáo xuất kho" sheetId="1" r:id="rId1"/></sheets></workbook>',
        'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
        'xl/styles.xml' => $styles,
        'xl/worksheets/sheet1.xml' => $sheet,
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
    header('Content-Disposition: attachment; filename="bao-cao-danh-sach-xuat-kho.xlsx"');
    header('Content-Length: '.strlen($zip));
    echo $zip;
    exit;
>>>>>>> Update danh muc feature and index.php
}
=======
>>>>>>> Update danh muc feature and index.php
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
<<<<<<< HEAD
                <?php if (empty($item['hidden']) && in_array($_SESSION['role_code'], $item['roles'], true)): ?>
                    <a class="nav-link <?= ($page === $key || ($key === 'donban' && in_array($page,['chitietdonban','themkhachhang'],true))) ? 'active' : '' ?>" href="?page=<?= e($key) ?>">
=======
                <?php if (in_array($_SESSION['role_code'], $item['roles'], true)): ?>
<<<<<<< HEAD
                    <a class="nav-link <?= $page === $key ? 'active' : '' ?>" href="?page=<?= e($key) ?>">
=======
                    <a class="nav-link <?= $page === $key ? 'active' : '' ?>" href="<?= e($item['url']) ?>">
>>>>>>> Update danh muc feature and index.php
>>>>>>> Update danh muc feature and index.php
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