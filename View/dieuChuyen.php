<?php
<<<<<<< HEAD
if (!defined('APP_ENTRY')) { http_response_code(403); exit; }
include_once __DIR__ . '/../Controller/cDieuChuyen.php';
$c = new clsCDieuChuyen(); $error = '';
$posted = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($posted && ($_POST['uc_action'] ?? '') === 'save_transfer') {
    $res = $c->luuPhieu($_POST, (int)$_SESSION['user_id']);
    if ($res['ok']) { setFlash('success', $res['message']); header('Location: index.php?page=dieuchuyen'); exit; }
    $error = $res['message'];
}
// Recover only scalar fields; malformed request arrays must not crash the View.
$values = [];
foreach (['MaPhieuDC','MaKhoXuat','MaKhoNhap','GhiChu'] as $key) $values[$key] = is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
$dcPost = [];
if (is_array($_POST['MaHang'] ?? null)) {
    foreach (array_slice($_POST['MaHang'], 0, 200, true) as $i => $id) {
        $q = is_array($_POST['SoLuong'] ?? null) ? ($_POST['SoLuong'][$i] ?? '') : '';
        $price = is_array($_POST['DonGia'] ?? null) ? ($_POST['DonGia'][$i] ?? '') : '';
        if (is_string($id)) $dcPost[] = ['MaHang'=>$id, 'SoLuong'=>is_string($q) ? $q : '', 'DonGia'=>is_string($price) ? $price : ''];
    }
}
$warehouses = []; $raw = []; $recent = []; $preview = '';
try {
    $warehouses = $c->layKho(); $raw = $c->layHangVaTon(); $recent = $c->layPhieuGanDay(); $preview = $c->taoMaPreview();
} catch (Throwable $e) {
    error_log('DieuChuyen catalog: '.$e->getMessage());
    $error = $error ?: 'Không tải được danh mục kho/hàng. Vui lòng kiểm tra kết nối và thử lại.';
}
$token = is_string($_POST['dc_token'] ?? null) ? $_POST['dc_token'] : '';
if (!isset($_SESSION['dc_drafts'][$token])) {
=======
if (!defined('APP_ENTRY')) {
    http_response_code(403);
    exit;
}

include_once __DIR__ . '/../Controller/cDieuChuyen.php';

$c = new clsCDieuChuyen();

$error = '';
$searchError = '';
$posted = $_SERVER['REQUEST_METHOD'] === 'POST';
$hasSearch = isset($_GET['tim_kiem']) || (($_GET['tab'] ?? '') === 'danhsach');

// ==========================================
// 1. XỬ LÝ CÁC THAO TÁC POST (UC1, UC2, UC3, UC6, XÁC NHẬN NHẬP)
// ==========================================

if ($posted) {
    $action = $_POST['uc_action'] ?? '';

    if ($action === 'save_transfer') {
        $res = $c->luuPhieu($_POST);
        if (!empty($res['ok'])) {
            setFlash('success', $res['message']);
            header('Location: index.php?page=dieuchuyen&tab=danhsach');
            exit;
        }
        $error = $res['message'];
        $hasSearch = false;
    } elseif ($action === 'edit_transfer') {
        $res = $c->suaPhieu($_POST);
        setFlash(!empty($res['ok']) ? 'success' : 'error', $res['message']);
        $code = trim((string)($_POST['MaPhieuDC'] ?? ''));
        header('Location: index.php?page=dieuchuyen&tab=danhsach&tim_kiem=1&TuKhoa=' . rawurlencode($code));
        exit;
    } elseif ($action === 'cancel_transfer') {
        $res = $c->huyPhieu($_POST);
        setFlash(!empty($res['ok']) ? 'success' : 'error', $res['message']);
        $code = trim((string)($_POST['MaPhieuDC'] ?? ''));
        header('Location: index.php?page=dieuchuyen&tab=danhsach&tim_kiem=1&TuKhoa=' . rawurlencode($code));
        exit;
    } elseif ($action === 'confirm_receive') {
        $res = $c->xacNhanNhapKho($_POST);
        setFlash(!empty($res['ok']) ? 'success' : 'error', $res['message']);
        $code = trim((string)($_POST['MaPhieuDC'] ?? ''));
        header('Location: index.php?page=dieuchuyen&tab=danhsach&tim_kiem=1&TuKhoa=' . rawurlencode($code));
        exit;
    }
}

// ==========================================
// 2. KHÔI PHỤC DỮ LIỆU ĐÃ NHẬP KHI LỖI TẠO PHIẾU
// ==========================================

$values = [];
foreach (['MaPhieuDC', 'MaKhoXuat', 'MaKhoNhap', 'GhiChu', 'TrangThai'] as $key) {
    $values[$key] = is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
}

$dcPost = [];
if ($posted && ($_POST['uc_action'] ?? '') === 'save_transfer' && is_array($_POST['MaHang'] ?? null)) {
    foreach (array_slice($_POST['MaHang'], 0, 200, true) as $i => $id) {
        $q = is_array($_POST['SoLuong'] ?? null) ? ($_POST['SoLuong'][$i] ?? '') : '';
        $price = is_array($_POST['DonGia'] ?? null) ? ($_POST['DonGia'][$i] ?? '') : '';
        if (is_string($id)) {
            $dcPost[] = [
                'MaHang' => $id,
                'SoLuong' => is_string($q) ? $q : '',
                'DonGia' => is_string($price) ? $price : ''
            ];
        }
    }
}

// ==========================================
// 3. LẤY DỮ LIỆU TỪ DATABASE
// ==========================================

$warehouses = [];
$raw = [];
$transfers = [];
$preview = '';

$searchFilters = [
    'TuKhoa' => trim((string)($_GET['TuKhoa'] ?? '')),
    'MaKhoNhap' => trim((string)($_GET['MaKhoNhap'] ?? '')),
    'TrangThai' => trim((string)($_GET['TrangThai'] ?? '')),
    'TuNgay' => trim((string)($_GET['TuNgay'] ?? '')),
    'DenNgay' => trim((string)($_GET['DenNgay'] ?? '')),
];

try {
    $warehouses = $c->layKho();
    $raw = $c->layHangVaTon();
    $preview = $c->taoMaPreview();
    $transfers = $c->timKiemPhieu(isset($_GET['tim_kiem']) ? $searchFilters : []);
} catch (Throwable $e) {
    error_log('DieuChuyen load error: ' . $e->getMessage());
    if ($hasSearch) {
        $searchError = 'Mất kết nối với máy chủ dữ liệu. Vui lòng kiểm tra lại kết nối mạng và thử lại sau.';
    } else {
        $error = $error ?: 'Mất kết nối với máy chủ dữ liệu. Vui lòng kiểm tra lại kết nối mạng và thử lại sau.';
    }
}

// ==========================================
// 4. TẠO TOKEN PHIÊN LẬP PHIẾU
// ==========================================

$token = is_string($_POST['dc_token'] ?? null) ? $_POST['dc_token'] : '';
if ($token === '' || !isset($_SESSION['dc_drafts'][$token])) {
>>>>>>> 3eae421 (update thu kho (xuat))
    $token = bin2hex(random_bytes(32));
    $_SESSION['dc_drafts'] = array_slice($_SESSION['dc_drafts'] ?? [], -19, null, true);
    $_SESSION['dc_drafts'][$token] = true;
}
<<<<<<< HEAD
$products = []; $stocks = [];
foreach ($raw as $r) {
    $products[$r['MaHang']] = ['MaHang'=>$r['MaHang'], 'TenHang'=>$r['TenHang'], 'DonViTinh'=>$r['DonViTinh'], 'GiaNhapMacDinh'=>$r['GiaNhapMacDinh']];
    if ($r['MaKho']) $stocks[$r['MaKho']][$r['MaHang']] = (float)$r['SoLuongTon'];
}
$products = array_values($products);
$source = $posted ? $values['MaKhoXuat'] : ($warehouses[0]['MaKho'] ?? '');
$target = $posted ? $values['MaKhoNhap'] : ($warehouses[1]['MaKho'] ?? '');
$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<?php if($error):?><div class="alert alert-error"><?=e($error)?></div><?php endif;?>

<form method="post" id="frmTransfer"><input type="hidden" name="uc_action" value="save_transfer"><input type="hidden" name="dc_token" value="<?= e($token) ?>">
<div class="card"><div class="section-head"><div><h2>1. Thông tin chung phiếu điều chuyển</h2><p>Mã phiếu và ngày điều chuyển được hệ thống quản lý.</p></div></div>
 <div class="form-grid">
  <div class="field"><label>Mã phiếu điều chuyển</label><input class="code-input" name="MaPhieuDC" value="<?=e($values['MaPhieuDC'] ?: $preview)?>" readonly></div>
  <div class="field"><label>Ngày điều chuyển</label><input value="<?=e((new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d'))?>" readonly></div>
  <div class="field"><label>Kho xuất *</label><select name="MaKhoXuat" id="dcSource" required><?php foreach($warehouses as $k):?><option value="<?=e($k['MaKho'])?>" <?=$source===$k['MaKho']?'selected':''?>><?=e($k['MaKho'].' - '.$k['TenKho'])?></option><?php endforeach;?></select></div>
  <div class="field"><label>Kho nhập *</label><select name="MaKhoNhap" id="dcTarget" required><?php foreach($warehouses as $i=>$k):?><option value="<?=e($k['MaKho'])?>" <?=$target===$k['MaKho']?'selected':''?>><?=e($k['MaKho'].' - '.$k['TenKho'])?></option><?php endforeach;?></select></div>
  <div class="field" style="grid-column:1/-1"><label>Ghi chú</label><textarea maxlength="500" name="GhiChu" placeholder="Ghi chú điều chuyển (nếu có)"><?=e($values['GhiChu'])?></textarea></div>
 </div>
</div>
<div class="card"><div class="section-head"><div><h2>2. Chi tiết hàng hóa xuất chuyển</h2><p>Số lượng phải là số nguyên dương và không vượt tồn kho.</p></div><button type="button" class="btn btn-primary" id="dcAdd">+ Thêm dòng</button></div>
 <div class="table-wrap"><table><thead><tr><th>STT</th><th>Mã hàng</th><th>ĐVT</th><th>Tồn kho xuất</th><th>Số lượng chuyển</th><th>Đơn giá</th><th class="text-right">Thành tiền</th><th></th></tr></thead><tbody id="dcBody"></tbody></table></div>
 <div class="finance-box"><div class="finance-total"><span>TỔNG GIÁ TRỊ PHIẾU CHUYỂN</span><span id="dcTotal">0 ₫</span></div></div>
 <div class="actions"><button type="button" class="btn btn-light" onclick="if(confirmAction('Hủy thao tác lập phiếu?')) location.href='index.php?page=dieuchuyen'">Hủy</button><button class="btn btn-primary">Xác nhận lưu phiếu</button></div>
</div></form>
<div class="card"><div class="section-head"><div><h2>Phiếu điều chuyển gần đây</h2></div></div><div class="table-wrap"><table><thead><tr><th>Mã phiếu</th><th>Ngày</th><th>Kho xuất</th><th>Kho nhập</th><th class="text-right">Tổng giá trị</th><th>Trạng thái</th></tr></thead><tbody>
<?php if(!$recent):?><tr><td colspan="6" class="empty-state">Chưa có phiếu điều chuyển.</td></tr><?php endif;?>
<?php foreach($recent as $r):?><tr><td class="text-blue"><?=e($r['MaPhieuDC'])?></td><td><?=e($r['NgayDieuChuyen'])?></td><td><?=e($r['KhoXuat'])?></td><td><?=e($r['KhoNhap'])?></td><td class="text-right"><b><?=money($r['TongGiaTri'])?></b></td><td><span class="badge badge-green"><?=e($r['TrangThai'])?></span></td></tr><?php endforeach;?>
</tbody></table></div></div>
<script>
const DC_PRODUCTS=<?=json_encode($products,$jsonFlags)?>;
const DC_STOCKS=<?=json_encode($stocks,$jsonFlags)?>;
const DC_POST=<?=json_encode($dcPost,$jsonFlags)?>;
let dcRows=DC_POST.map(x=>({...x}));
const dcBody=document.getElementById('dcBody');
function dcStock(ma){return Number(DC_STOCKS[document.getElementById('dcSource').value]?.[ma]||0)}
function firstStockProduct(){return DC_PRODUCTS.find(p=>dcStock(p.MaHang)>0&&!dcRows.some(r=>r.MaHang===p.MaHang))}
function dcAmount(r){const q=Number(r.SoLuong),p=Number(r.DonGia);return Number.isFinite(q)&&Number.isFinite(p)?q*Math.round(p*100):0}
function dcTotals(){
 dcRows.forEach((r,i)=>{const cell=dcBody.children[i]?.querySelector('[data-amount]');if(cell)cell.textContent=formatMoney(dcAmount(r)/100)});
 document.getElementById('dcTotal').textContent=formatMoney(dcRows.reduce((sum,r)=>sum+dcAmount(r),0)/100);
}
function renderDc(){
 dcBody.innerHTML='';
 if(!dcRows.length)dcBody.innerHTML='<tr><td colspan="8" class="empty-state">Chưa có mặt hàng. Nhấn Thêm dòng để chọn hàng có tồn tại kho xuất.</td></tr>';
 dcRows.forEach((r,i)=>{
  const available=DC_PRODUCTS.filter(p=>dcStock(p.MaHang)>0||p.MaHang===r.MaHang);
  let opts=available.map(p=>`<option value="${escapeHtml(p.MaHang)}" ${p.MaHang===r.MaHang?'selected':''}>${escapeHtml(p.MaHang+' - '+p.TenHang)}</option>`).join('');
  if(!available.some(p=>p.MaHang===r.MaHang))opts=`<option value="${escapeHtml(r.MaHang)}" selected>${escapeHtml(r.MaHang)} (không còn khả dụng)</option>`+opts;
  const product=DC_PRODUCTS.find(p=>p.MaHang===r.MaHang),stock=dcStock(r.MaHang);
  dcBody.insertAdjacentHTML('beforeend',`<tr><td class="text-center">${i+1}</td><td><select class="table-input select-wide" name="MaHang[]" onchange="dcField(${i},'MaHang',this.value,true)">${opts}</select></td><td>${escapeHtml(product?.DonViTinh||'')}</td><td class="text-center"><span class="badge ${stock>0?'badge-blue':'badge-red'}">${stock}</span></td><td><input required class="table-input" type="number" min="1" step="1" max="${Math.min(stock,999999999)}" name="SoLuong[]" value="${escapeHtml(r.SoLuong)}" oninput="dcField(${i},'SoLuong',this.value)"></td><td><input required class="table-input" type="number" min="0" max="999999999999.99" step="0.01" name="DonGia[]" value="${escapeHtml(r.DonGia)}" oninput="dcField(${i},'DonGia',this.value)"></td><td class="text-right text-blue" data-amount></td><td><button type="button" class="btn btn-danger btn-sm" onclick="dcDelete(${i})">Xóa</button></td></tr>`);
 });
 dcTotals();
}
function dcField(i,f,v,productChanged=false){
 dcRows[i][f]=v;
 if(productChanged){const p=DC_PRODUCTS.find(x=>x.MaHang===v);if(p){dcRows[i].DonGia=p.GiaNhapMacDinh;dcRows[i].SoLuong=1}renderDc()}
 else dcTotals(); // Không dựng lại input khi gõ: giữ focus và vị trí con trỏ.
}
function dcDelete(i){dcRows.splice(i,1);renderDc()}
function addDc(){
 if(dcRows.length>=200){alert('Tối đa 200 dòng hàng.');return}
 const p=firstStockProduct();if(!p){alert('Không còn mặt hàng có tồn chưa được thêm tại kho xuất.');return}
 dcRows.push({MaHang:p.MaHang,SoLuong:1,DonGia:p.GiaNhapMacDinh});renderDc();
}
document.getElementById('dcAdd').addEventListener('click',addDc);
let dcPreviousSource=document.getElementById('dcSource').value;
document.getElementById('dcSource').addEventListener('change',event=>{
 if(dcRows.length&&!confirmAction('Đổi kho xuất sẽ xóa các dòng hàng đang nhập. Tiếp tục?')){event.target.value=dcPreviousSource;return}
 dcPreviousSource=event.target.value;dcRows=[];renderDc();
});
document.getElementById('frmTransfer').addEventListener('submit',event=>{
 let error='';const seen=new Set();
 if(!dcRows.length)error='Vui lòng thêm ít nhất một mặt hàng.';
 if(document.getElementById('dcSource').value===document.getElementById('dcTarget').value)error='Kho xuất và kho nhập không được trùng nhau.';
 for(const r of dcRows){
  if(seen.has(r.MaHang))error='Mặt hàng bị thêm trùng.';seen.add(r.MaHang);
  if(!/^[0-9]{1,9}$/.test(String(r.SoLuong))||Number(r.SoLuong)<=0)error='Số lượng phải là số nguyên dương, tối đa 9 chữ số.';
  if(Number(r.SoLuong)>dcStock(r.MaHang))error='Số lượng xuất vượt quá tồn kho hiện tại: '+r.MaHang;
  if(!/^[0-9]{1,12}(\.[0-9]{1,2})?$/.test(String(r.DonGia)))error='Đơn giá không hợp lệ (tối đa 2 số lẻ).';
 }
 if(dcRows.reduce((sum,r)=>sum+dcAmount(r),0)>9000000000000000)error='Tổng giá trị phiếu vượt giới hạn cho phép.';
 if(error){event.preventDefault();alert(error);return}
 event.currentTarget.querySelector('button:not([type="button"])').disabled=true;
});
renderDc();
=======

// ==========================================
// 5. XỬ LÝ DANH SÁCH HÀNG HÓA VÀ TỒN KHO
// ==========================================

$products = [];
$stocks = [];

foreach ($raw as $r) {
    $products[$r['MaHang']] = [
        'MaHang' => $r['MaHang'],
        'TenHang' => $r['TenHang'],
        'DonViTinh' => $r['DonViTinh'],
        'GiaNhapMacDinh' => $r['GiaNhapMacDinh']
    ];
    if ($r['MaKho'] !== null) {
        $stocks[$r['MaKho']][$r['MaHang']] = (float)$r['SoLuongTon'];
    }
}

$products = array_values($products);

$source = ($posted && ($_POST['uc_action'] ?? '') === 'save_transfer')
    ? $values['MaKhoXuat']
    : ($warehouses[0]['MaKho'] ?? '');

$target = ($posted && ($_POST['uc_action'] ?? '') === 'save_transfer')
    ? $values['MaKhoNhap']
    : ($warehouses[1]['MaKho'] ?? '');

$initStatus = $values['TrangThai'] ?: 'Chờ nhập kho';

$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

$transfersByCode = [];
foreach ($transfers as $t) {
    $transfersByCode[$t['MaPhieuDC']] = $t;
}

function dcStatusBadgeClass($status) {
    return match ((string)$status) {
        'Đã nhập kho' => 'badge-green',
        'Đã duyệt' => 'badge-blue',
        'Chờ nhập kho' => 'badge-orange',
        'Đã hủy' => 'badge-red',
        default => 'badge-gray',
    };
}
?>

<div class="dc-page">
    <div class="dc-tabs">
        <button type="button" class="dc-tab <?= $hasSearch ? '' : 'active' ?>" onclick="switchDcTab('lap', this)">
            + Lập phiếu xuất / chuyển kho
        </button>
        <button type="button" class="dc-tab <?= $hasSearch ? 'active' : '' ?>" onclick="switchDcTab('danhsach', this)">
            ☷ Danh sách &amp; Tra cứu phiếu (<?= count($transfers) ?>)
        </button>
    </div>

    <style>
        .dc-tabs{display:flex;gap:10px;margin-bottom:20px;border-bottom:1px solid #e2e8f0}
        .dc-tab{padding:12px 20px;border:0;border-radius:10px 10px 0 0;background:#f1f5f9;color:#475569;font-size:14px;font-weight:700;cursor:pointer;transition:.15s}
        .dc-tab:hover{background:#e2e8f0}
        .dc-tab.active{background:#2563eb;color:#fff}
        .dc-search-bar{display:grid;grid-template-columns:minmax(220px,1.5fr) minmax(150px,1fr) minmax(140px,.9fr) minmax(135px,.8fr) minmax(135px,.8fr) auto auto;gap:12px;align-items:end;margin-bottom:16px}
        .dc-search-bar .field{min-width:0}
        .dc-input-invalid{border-color:#dc2626!important;background:#fef2f2!important}
        .dc-action-group{display:flex;gap:6px;flex-wrap:wrap}
        .modal-wide{width:min(940px,100%);max-height:90vh;overflow-y:auto}
        .dc-detail-meta{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:14px;margin-bottom:16px}
        .dc-detail-meta small{display:block;font-size:11px;color:#64748b;text-transform:uppercase;font-weight:700}
        .dc-detail-meta strong{display:block;font-size:13.5px;color:#0f172a;margin-top:3px}
        .btn-success-soft{background:#dcfce7;color:#166534}
        .btn-success-soft:hover{background:#bbf7d0}
        @media(max-width:1180px){.dc-search-bar{grid-template-columns:repeat(3,minmax(0,1fr))}}
        @media(max-width:760px){.dc-search-bar{grid-template-columns:1fr 1fr}.dc-detail-meta{grid-template-columns:1fr}}
        @media print{
            body *{visibility:hidden}
            #dcPrintArea, #dcPrintArea *{visibility:visible}
            #dcPrintArea{position:fixed;inset:0;padding:24px;background:#fff}
            .no-print{display:none!important}
        }
    </style>

    <!-- ======================================
         TAB 1: LẬP PHIẾU XUẤT / CHUYỂN KHO (UC1 & UC6)
    ====================================== -->
    <div id="dc-tab-lap" style="<?= $hasSearch ? 'display:none' : '' ?>">

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" id="frmTransfer">
            <input type="hidden" name="uc_action" value="save_transfer">
            <input type="hidden" name="dc_token" value="<?= e($token) ?>">

            <div class="card">
                <div class="section-head">
                    <div>
                        <h2>1. Thông tin chung phiếu xuất / chuyển kho</h2>
                        <p>Mã lệnh và ngày điều chuyển được hệ thống tự động sinh. Tồn kho tại kho xuất sẽ tự động trừ khi lưu.</p>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label>Mã phiếu xuất / điều chuyển</label>
                        <input class="code-input" name="MaPhieuDC" value="<?= e($values['MaPhieuDC'] ?: $preview) ?>" readonly>
                    </div>

                    <div class="field">
                        <label>Ngày điều chuyển</label>
                        <input value="<?= e((new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d')) ?>" readonly>
                    </div>

                    <div class="field">
                        <label>Kho xuất *</label>
                        <select name="MaKhoXuat" id="dcSource" required>
                            <option value="">-- Chọn kho xuất --</option>
                            <?php foreach ($warehouses as $k): ?>
                                <option value="<?= e($k['MaKho']) ?>" <?= $source === $k['MaKho'] ? 'selected' : '' ?>>
                                    <?= e($k['MaKho'] . ' - ' . $k['TenKho']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label>Kho nhập (Kho nhận) *</label>
                        <select name="MaKhoNhap" id="dcTarget" required>
                            <option value="">-- Chọn kho nhập --</option>
                            <?php foreach ($warehouses as $k): ?>
                                <option value="<?= e($k['MaKho']) ?>" <?= $target === $k['MaKho'] ? 'selected' : '' ?>>
                                    <?= e($k['MaKho'] . ' - ' . $k['TenKho']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label>Hình thức nghiệp vụ / Trạng thái phiếu *</label>
                        <select name="TrangThai" id="dcStatus">
                            <option value="Chờ nhập kho" <?= $initStatus === 'Chờ nhập kho' ? 'selected' : '' ?>>
                                Lập phiếu chuyển kho (Trạng thái: Chờ nhập kho / Đang vận chuyển)
                            </option>
                            <option value="Đã duyệt" <?= $initStatus === 'Đã duyệt' ? 'selected' : '' ?>>
                                Xuất kho điều chuyển (Trạng thái: Đã duyệt)
                            </option>
                        </select>
                    </div>

                    <div class="field">
                        <label>Ghi chú / Lý do điều chuyển</label>
                        <input type="text" maxlength="500" name="GhiChu" value="<?= e($values['GhiChu']) ?>" placeholder="Nhập lý do hoặc ghi chú điều chuyển (nếu có)">
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="section-head">
                    <div>
                        <h2>2. Chi tiết hàng hóa xuất chuyển</h2>
                        <p>Số lượng phải là số nguyên dương và không vượt quá tồn kho khả dụng tại kho xuất.</p>
                    </div>
                    <button type="button" class="btn btn-primary" id="dcAdd">+ Thêm dòng</button>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th class="text-center">STT</th>
                                <th>Mã hàng</th>
                                <th>ĐVT</th>
                                <th class="text-center">Tồn kho xuất</th>
                                <th>Số lượng chuyển</th>
                                <th>Đơn giá</th>
                                <th class="text-right">Thành tiền</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="dcBody"></tbody>
                    </table>
                </div>

                <div class="finance-box">
                    <div class="finance-total">
                        <span>TỔNG GIÁ TRỊ PHIẾU CHUYỂN</span>
                        <span id="dcTotal">0 ₫</span>
                    </div>
                </div>

                <div class="actions">
                    <button type="button" class="btn btn-light" onclick="if(confirmAction('Bạn có chắc muốn hủy thao tác lập phiếu? Dữ liệu chưa lưu sẽ bị mất.')) location.href='index.php?page=dieuchuyen'">
                        Hủy bỏ
                    </button>
                    <button type="submit" class="btn btn-primary" id="dcSave">
                        Xác nhận lưu phiếu
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- ======================================
         TAB 2: DANH SÁCH & TRA CỨU PHIẾU XUẤT KHO (UC4, UC2, UC3)
    ====================================== -->
    <div id="dc-tab-danhsach" style="<?= $hasSearch ? '' : 'display:none' ?>">

        <?php if ($searchError): ?>
            <div class="alert alert-error"><?= e($searchError) ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="section-head">
                <div>
                    <h2>Tra cứu &amp; Quản lý phiếu xuất / chuyển kho</h2>
                    <p>Tìm theo mã phiếu, tên kho nhận, tên mặt hàng hoặc khoảng thời gian. Hỗ trợ xem chi tiết, sửa, hủy phiếu và xác nhận kho đích nhập hàng.</p>
                </div>
                <a class="btn btn-secondary" href="index.php?page=baocaoxuat">▤ Xem báo cáo xuất kho</a>
            </div>

            <form method="get" class="dc-search-bar">
                <input type="hidden" name="page" value="dieuchuyen">
                <input type="hidden" name="tab" value="danhsach">
                <input type="hidden" name="tim_kiem" value="1">

                <div class="field">
                    <label>Từ khóa (Mã phiếu / Kho / Mặt hàng)</label>
                    <input type="text" name="TuKhoa" value="<?= e($searchFilters['TuKhoa']) ?>" placeholder="VD: DC000001, Kho HCM, Sữa bột...">
                </div>

                <div class="field">
                    <label>Kho nhận</label>
                    <select name="MaKhoNhap">
                        <option value="">Tất cả kho nhận</option>
                        <?php foreach ($warehouses as $k): ?>
                            <option value="<?= e($k['MaKho']) ?>" <?= $searchFilters['MaKhoNhap'] === $k['MaKho'] ? 'selected' : '' ?>>
                                <?= e($k['MaKho'] . ' - ' . $k['TenKho']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label>Trạng thái</label>
                    <select name="TrangThai">
                        <option value="">Tất cả trạng thái</option>
                        <?php foreach (['Chờ nhập kho', 'Đã duyệt', 'Đã nhập kho', 'Đã hủy', 'Đã khóa sổ'] as $st): ?>
                            <option value="<?= e($st) ?>" <?= $searchFilters['TrangThai'] === $st ? 'selected' : '' ?>>
                                <?= e($st) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label>Từ ngày</label>
                    <input type="date" name="TuNgay" value="<?= e($searchFilters['TuNgay']) ?>">
                </div>

                <div class="field">
                    <label>Đến ngày</label>
                    <input type="date" name="DenNgay" value="<?= e($searchFilters['DenNgay']) ?>">
                </div>

                <button type="submit" class="btn btn-primary">Tìm kiếm</button>
                <a class="btn btn-light" href="index.php?page=dieuchuyen&amp;tab=danhsach">Xóa lọc</a>
            </form>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Mã phiếu</th>
                            <th>Ngày xuất</th>
                            <th>Kho xuất</th>
                            <th>Kho nhận</th>
                            <th>Mặt hàng</th>
                            <th class="text-right">Tổng giá trị</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$transfers): ?>
                            <tr>
                                <td colspan="8" class="empty-state">
                                    <?= isset($_GET['tim_kiem']) ? 'Không tìm thấy kết quả phù hợp.' : 'Chưa có phiếu xuất / chuyển kho nào.' ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($transfers as $r): ?>
                                <?php
                                    $st = (string)$r['TrangThai'];
                                    $canModify = in_array($st, ['Đã duyệt', 'Chờ nhập kho'], true);
                                    $itemNames = array_map(fn($d) => $d['TenHang'] . ' (×' . (float)$d['SoLuong'] . ')', $r['chiTiet']);
                                ?>
                                <tr>
                                    <td class="text-blue"><?= e($r['MaPhieuDC']) ?></td>
                                    <td><?= !empty($r['NgayDieuChuyen']) ? date('d/m/Y', strtotime($r['NgayDieuChuyen'])) : '' ?></td>
                                    <td><?= e($r['KhoXuat']) ?></td>
                                    <td><?= e($r['KhoNhap']) ?></td>
                                    <td>
                                        <small class="text-muted">
                                            <?= e(mb_strimwidth(implode(', ', $itemNames), 0, 75, '...')) ?>
                                        </small>
                                    </td>
                                    <td class="text-right"><b><?= money($r['TongGiaTri']) ?></b></td>
                                    <td>
                                        <span class="badge <?= dcStatusBadgeClass($st) ?>">
                                            <?= e($st) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="dc-action-group">
                                            <button type="button" class="btn btn-light btn-sm" onclick="openDcDetail('<?= e($r['MaPhieuDC']) ?>')">
                                                Chi tiết
                                            </button>
                                            <?php if ($canModify): ?>
                                                <button type="button" class="btn btn-secondary btn-sm" onclick="openDcEdit('<?= e($r['MaPhieuDC']) ?>')">
                                                    Sửa
                                                </button>
                                                <?php if ($st === 'Chờ nhập kho'): ?>
                                                <form method="post" style="display:inline" onsubmit="return confirmAction('Xác nhận kho đích đã tiếp nhận đầy đủ hàng hóa của phiếu <?= e($r['MaPhieuDC']) ?>? Tồn kho nhận sẽ được cộng tăng tương ứng.')">
                                                    <input type="hidden" name="uc_action" value="confirm_receive">
                                                    <input type="hidden" name="MaPhieuDC" value="<?= e($r['MaPhieuDC']) ?>">
                                                    <button type="submit" class="btn btn-success-soft btn-sm">Xác nhận nhập</button>
                                                </form>
                                                <?php endif; ?>
                                                <button type="button" class="btn btn-danger btn-sm" onclick="openDcCancel('<?= e($r['MaPhieuDC']) ?>')">
                                                    Hủy phiếu
                                                </button>
                                            <?php elseif (in_array($st, ['Đã nhập kho', 'Đã khóa sổ'], true)): ?>
                                                <button type="button" class="btn btn-light btn-sm" onclick="alert('Phiếu đã được khóa sổ kế toán hoặc kho đích đã nhận hàng, không được phép chỉnh sửa.')" title="Không thể sửa">
                                                    Sửa
                                                </button>
                                                <button type="button" class="btn btn-light btn-sm" onclick="alert(<?= json_encode($st === 'Đã khóa sổ' ? 'Phiếu xuất kho đã được khóa sổ kỳ kế toán, không được phép hủy.' : 'Phiếu xuất đã được kho nhận hoàn tất tiếp nhận, không thể hủy phiếu trực tiếp.', $jsonFlags) ?>)" title="Không thể hủy">
                                                    Hủy
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ======================================
     MODAL CHI TIẾT / IN PHIẾU
====================================== -->
<div class="modal-backdrop" id="dcDetailModal">
    <div class="modal modal-wide" id="dcPrintArea">
        <div class="modal-head">
            <div>
                <h2 id="dcDetailTitle">Chi tiết phiếu xuất kho</h2>
                <small class="text-muted" id="dcDetailSub"></small>
            </div>
            <div class="no-print" style="display:flex;gap:8px">
                <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">In phiếu</button>
                <button type="button" class="btn btn-light btn-sm" onclick="closeDcModal('dcDetailModal')">Đóng</button>
            </div>
        </div>
        <div id="dcDetailBody"></div>
    </div>
</div>

<!-- ======================================
     MODAL SỬA PHIẾU XUẤT KHO (UC2)
====================================== -->
<div class="modal-backdrop" id="dcEditModal">
    <div class="modal modal-wide">
        <form method="post" id="frmEditTransfer">
            <input type="hidden" name="uc_action" value="edit_transfer">
            <input type="hidden" name="MaPhieuDC" id="editMaPhieuDC">

            <div class="modal-head">
                <div>
                    <h2>Sửa phiếu xuất kho <span class="text-blue" id="editTitleCode"></span></h2>
                    <small class="text-muted">Số lượng tồn kho tại kho xuất sẽ được điều chỉnh tự động theo mức chênh lệch.</small>
                </div>
                <button type="button" class="modal-close" onclick="cancelDcEdit()">&times;</button>
            </div>

            <div class="form-grid" style="margin-bottom:16px">
                <div class="field">
                    <label>Kho xuất (Cố định)</label>
                    <input type="text" id="editKhoXuatLabel" readonly>
                    <input type="hidden" id="editMaKhoXuat">
                </div>
                <div class="field">
                    <label>Kho nhận *</label>
                    <select name="MaKhoNhap" id="editMaKhoNhap" required>
                        <option value="">-- Chọn kho nhận --</option>
                        <?php foreach ($warehouses as $k): ?>
                            <option value="<?= e($k['MaKho']) ?>"><?= e($k['MaKho'] . ' - ' . $k['TenKho']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field" style="grid-column:1/-1">
                    <label>Ghi chú</label>
                    <input type="text" maxlength="500" name="GhiChu" id="editGhiChu" placeholder="Ghi chú phiếu xuất kho">
                </div>
            </div>

            <div class="section-head" style="margin-bottom:10px">
                <div>
                    <h2 style="font-size:14px">Chi tiết mặt hàng xuất</h2>
                </div>
                <button type="button" class="btn btn-secondary btn-sm" onclick="addEditRow()">+ Thêm dòng</button>
            </div>

            <div class="table-wrap">
                <table style="min-width:720px">
                    <thead>
                        <tr>
                            <th>Mặt hàng</th>
                            <th class="text-center">Tồn khả dụng</th>
                            <th>Số lượng mới</th>
                            <th>Đơn giá</th>
                            <th class="text-right">Thành tiền</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="editRowsBody"></tbody>
                </table>
            </div>

            <div class="finance-box" style="margin-top:12px">
                <div class="finance-total" style="margin-top:0;padding-top:0;border-top:0">
                    <span>TỔNG GIÁ TRỊ SAU CẬP NHẬT</span>
                    <span id="editTotalDisplay">0 ₫</span>
                </div>
            </div>

            <div class="actions">
                <button type="button" class="btn btn-light" onclick="cancelDcEdit()">Hủy / Thoát</button>
                <button type="submit" class="btn btn-primary">Xác nhận cập nhật</button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================
     MODAL HỦY PHIẾU XUẤT KHO (UC3)
====================================== -->
<div class="modal-backdrop" id="dcCancelModal">
    <div class="modal">
        <form method="post" id="frmCancelTransfer">
            <input type="hidden" name="uc_action" value="cancel_transfer">
            <input type="hidden" name="MaPhieuDC" id="cancelMaPhieuDC">

            <div class="modal-head">
                <h2>Xác nhận hủy phiếu xuất kho</h2>
                <button type="button" class="modal-close" onclick="closeDcModal('dcCancelModal')">&times;</button>
            </div>

            <div class="alert alert-error" style="margin-bottom:14px">
                Bạn đang yêu cầu hủy phiếu <b id="cancelCodeDisplay"></b>. Sau khi hủy, trạng thái phiếu sẽ chuyển sang <b>Đã hủy</b> và toàn bộ số lượng hàng trong phiếu sẽ được hoàn trả lại kho xuất.
            </div>

            <div class="field">
                <label for="cancelReason">Lý do hủy phiếu (không bắt buộc)</label>
                <textarea id="cancelReason" name="LyDoHuy" maxlength="300" placeholder="VD: Xuất nhầm số lượng hàng, yêu cầu lập lại phiếu..."></textarea>
            </div>

            <div class="actions">
                <button type="button" class="btn btn-light" onclick="closeDcModal('dcCancelModal')">Từ chối / Đóng</button>
                <button type="submit" class="btn btn-danger">Xác nhận đồng ý hủy</button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================
     JAVASCRIPT
====================================== -->
<script>
const DC_PRODUCTS = <?= json_encode($products, $jsonFlags) ?>;
const DC_STOCKS = <?= json_encode($stocks, $jsonFlags) ?>;
const DC_POST = <?= json_encode($dcPost, $jsonFlags) ?>;
const DC_TRANSFERS = <?= json_encode($transfersByCode, $jsonFlags) ?>;

function switchDcTab(tab, btn) {
    document.getElementById('dc-tab-lap').style.display = tab === 'lap' ? '' : 'none';
    document.getElementById('dc-tab-danhsach').style.display = tab === 'danhsach' ? '' : 'none';
    document.querySelectorAll('.dc-tab').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
}

function closeDcModal(id) {
    document.getElementById(id).classList.remove('show');
}

// ==========================================
// PHẦN 1: FORM LẬP PHIẾU (UC1 & UC6)
// ==========================================
let dcRows = DC_POST.map(x => ({ ...x }));
const dcBody = document.getElementById('dcBody');
const dcSource = document.getElementById('dcSource');
const dcTarget = document.getElementById('dcTarget');
const dcTotal = document.getElementById('dcTotal');

function dcStock(maHang, maKho = null) {
    const k = maKho || dcSource.value;
    return Number(DC_STOCKS[k]?.[maHang] || 0);
}

function firstStockProduct() {
    return DC_PRODUCTS.find(p => dcStock(p.MaHang) > 0 && !dcRows.some(r => r.MaHang === p.MaHang));
}

function dcAmount(row) {
    const quantity = Number(row.SoLuong);
    const price = Number(row.DonGia);
    if (!Number.isFinite(quantity) || !Number.isFinite(price) || quantity < 0 || price < 0) return 0;
    return quantity * Math.round(price * 100);
}

function dcTotals() {
    let total = 0;
    dcRows.forEach((row, index) => {
        const amount = dcAmount(row);
        total += amount;
        const tr = dcBody.children[index];
        const cell = tr?.querySelector('[data-amount]');
        if (cell) cell.textContent = formatMoney(amount / 100);

        const qtyInput = tr?.querySelector('input[name="SoLuong[]"]');
        if (qtyInput) {
            const qNum = Number(row.SoLuong);
            const invalid = !/^[0-9]{1,9}$/.test(String(row.SoLuong)) || qNum <= 0 || qNum > dcStock(row.MaHang);
            qtyInput.classList.toggle('dc-input-invalid', invalid);
        }
    });
    dcTotal.textContent = formatMoney(total / 100);
}

function renderDc() {
    dcBody.innerHTML = '';
    if (dcRows.length === 0) {
        dcBody.innerHTML = `<tr><td colspan="8" class="empty-state">Chưa có mặt hàng. Nhấn <b>+ Thêm dòng</b> để chọn hàng có tồn tại kho xuất.</td></tr>`;
    }
    dcRows.forEach((row, index) => {
        const available = DC_PRODUCTS.filter(p => dcStock(p.MaHang) > 0 || p.MaHang === row.MaHang);
        let options = available.map(p =>
            `<option value="${escapeHtml(p.MaHang)}" ${p.MaHang === row.MaHang ? 'selected' : ''}>${escapeHtml(p.MaHang + ' - ' + p.TenHang)}</option>`
        ).join('');
        if (row.MaHang && !available.some(p => p.MaHang === row.MaHang)) {
            options = `<option value="${escapeHtml(row.MaHang)}" selected>${escapeHtml(row.MaHang)} (không còn khả dụng)</option>` + options;
        }
        const product = DC_PRODUCTS.find(p => p.MaHang === row.MaHang);
        const stock = dcStock(row.MaHang);

        dcBody.insertAdjacentHTML('beforeend', `
            <tr>
                <td class="text-center">${index + 1}</td>
                <td>
                    <select class="table-input select-wide" name="MaHang[]" onchange="dcField(${index}, 'MaHang', this.value, true)" required>
                        <option value="">-- Chọn hàng hóa --</option>
                        ${options}
                    </select>
                </td>
                <td>${escapeHtml(product?.DonViTinh || '')}</td>
                <td class="text-center"><span class="badge ${stock > 0 ? 'badge-blue' : 'badge-red'}">${stock}</span></td>
                <td>
                    <input required class="table-input" type="number" min="1" step="1" name="SoLuong[]" value="${escapeHtml(row.SoLuong)}" oninput="dcField(${index}, 'SoLuong', this.value)">
                </td>
                <td>
                    <input required class="table-input" type="number" min="0" max="999999999999.99" step="0.01" name="DonGia[]" value="${escapeHtml(row.DonGia)}" oninput="dcField(${index}, 'DonGia', this.value)">
                </td>
                <td class="text-right text-blue" data-amount></td>
                <td><button type="button" class="btn btn-danger btn-sm" onclick="dcDelete(${index})">Xóa</button></td>
            </tr>
        `);
    });
    dcTotals();
}

function dcField(index, field, value, productChanged = false) {
    dcRows[index][field] = value;
    if (productChanged) {
        const product = DC_PRODUCTS.find(p => p.MaHang === value);
        if (product) {
            dcRows[index].DonGia = product.GiaNhapMacDinh ?? '';
            dcRows[index].SoLuong = 1;
        }
        renderDc();
    } else {
        dcTotals();
    }
}

function dcDelete(index) {
    dcRows.splice(index, 1);
    renderDc();
}

document.getElementById('dcAdd').addEventListener('click', () => {
    if (dcRows.length >= 200) { alert('Tối đa 200 dòng hàng.'); return; }
    const product = firstStockProduct();
    if (!product) { alert('Không còn mặt hàng có tồn chưa được thêm tại kho xuất.'); return; }
    dcRows.push({ MaHang: product.MaHang, SoLuong: 1, DonGia: product.GiaNhapMacDinh ?? '' });
    renderDc();
});

let dcPreviousSource = dcSource.value;
dcSource.addEventListener('change', event => {
    if (dcRows.length > 0 && !confirmAction('Đổi kho xuất sẽ xóa các dòng hàng đang nhập. Tiếp tục?')) {
        event.target.value = dcPreviousSource;
        return;
    }
    dcPreviousSource = event.target.value;
    dcRows = [];
    renderDc();
});

document.getElementById('frmTransfer').addEventListener('submit', event => {
    let err = '';
    const seen = new Set();

    if (dcSource.value === '' || dcTarget.value === '') {
        err = 'Vui lòng chọn kho xuất và kho nhập.';
    } else if (dcSource.value === dcTarget.value) {
        err = 'Kho xuất và kho nhập không được trùng nhau.';
    } else if (dcRows.length === 0) {
        err = 'Vui lòng thêm ít nhất một mặt hàng.';
    } else {
        for (const row of dcRows) {
            if (!row.MaHang) { err = 'Vui lòng chọn mặt hàng.'; break; }
            if (seen.has(row.MaHang)) { err = 'Mặt hàng ' + row.MaHang + ' bị thêm trùng.'; break; }
            seen.add(row.MaHang);
            if (!/^[0-9]{1,9}$/.test(String(row.SoLuong)) || Number(row.SoLuong) <= 0) {
                err = 'Số lượng phải là số nguyên dương lớn hơn 0.'; break;
            }
            if (Number(row.SoLuong) > dcStock(row.MaHang)) {
                err = 'Số lượng xuất vượt quá tồn kho thực tế hiện tại (' + row.MaHang + ').'; break;
            }
            if (!/^[0-9]{1,12}(\.[0-9]{1,2})?$/.test(String(row.DonGia))) {
                err = 'Đơn giá không hợp lệ (tối đa 2 chữ số thập phân).'; break;
            }
        }
    }

    if (err !== '') {
        event.preventDefault();
        alert(err);
        return;
    }

    const saveBtn = document.getElementById('dcSave');
    saveBtn.disabled = true;
    saveBtn.textContent = 'Đang lưu phiếu...';
});

renderDc();

// ==========================================
// PHẦN 2: CHI TIẾT / IN PHIẾU
// ==========================================
function openDcDetail(code) {
    const t = DC_TRANSFERS[code];
    if (!t) return;
    document.getElementById('dcDetailTitle').textContent = 'Phiếu xuất / chuyển kho ' + t.MaPhieuDC;
    document.getElementById('dcDetailSub').textContent = 'Ngày lập: ' + t.NgayDieuChuyen + ' — Trạng thái: ' + t.TrangThai;

    const rowsHtml = (t.chiTiet || []).map((d, i) => `
        <tr>
            <td class="text-center">${i + 1}</td>
            <td><b>${escapeHtml(d.MaHang)}</b> - ${escapeHtml(d.TenHang)}</td>
            <td>${escapeHtml(d.DonViTinh)}</td>
            <td class="text-right">${Number(d.SoLuong)}</td>
            <td class="text-right">${formatMoney(d.DonGia)}</td>
            <td class="text-right text-blue">${formatMoney(d.ThanhTien)}</td>
        </tr>
    `).join('');

    document.getElementById('dcDetailBody').innerHTML = `
        <div class="dc-detail-meta">
            <div><small>Kho xuất</small><strong>${escapeHtml(t.MaKhoXuat + ' - ' + t.KhoXuat)}</strong></div>
            <div><small>Kho nhận</small><strong>${escapeHtml(t.MaKhoNhap + ' - ' + t.KhoNhap)}</strong></div>
            <div><small>Thủ kho lập</small><strong>${escapeHtml(t.TenThuKho || 'Thủ kho')}</strong></div>
            <div style="grid-column:1/-1"><small>Ghi chú</small><strong>${escapeHtml(t.GhiChu || 'Không có')}</strong></div>
        </div>
        <div class="table-wrap">
            <table style="min-width:600px">
                <thead>
                    <tr>
                        <th class="text-center">STT</th>
                        <th>Hàng hóa</th>
                        <th>ĐVT</th>
                        <th class="text-right">Số lượng</th>
                        <th class="text-right">Đơn giá</th>
                        <th class="text-right">Thành tiền</th>
                    </tr>
                </thead>
                <tbody>${rowsHtml}</tbody>
            </table>
        </div>
        <div class="finance-box" style="margin-top:10px">
            <div class="finance-total" style="margin-top:0;padding-top:0;border-top:0">
                <span>TỔNG GIÁ TRỊ PHIẾU</span>
                <span>${formatMoney(t.TongGiaTri)}</span>
            </div>
        </div>
    `;
    document.getElementById('dcDetailModal').classList.add('show');
}

// ==========================================
// PHẦN 3: SỬA PHIẾU XUẤT KHO (UC2)
// ==========================================
let editRows = [];
let editOldQtyMap = {};
let editKhoXuatCode = '';

function editMaxAvail(maHang) {
    return dcStock(maHang, editKhoXuatCode) + (editOldQtyMap[maHang] || 0);
}

function openDcEdit(code) {
    const t = DC_TRANSFERS[code];
    if (!t) return;
    if (t.TrangThai === 'Đã nhập kho' || t.TrangThai === 'Đã khóa sổ') {
        alert('Phiếu đã được khóa sổ kế toán hoặc kho đích đã nhận hàng, không được phép chỉnh sửa.');
        return;
    }

    editKhoXuatCode = t.MaKhoXuat;
    editOldQtyMap = {};
    editRows = (t.chiTiet || []).map(d => {
        editOldQtyMap[d.MaHang] = Number(d.SoLuong);
        return {
            MaHang: d.MaHang,
            SoLuong: String(Number(d.SoLuong)),
            DonGia: String(Number(d.DonGia))
        };
    });

    document.getElementById('editMaPhieuDC').value = t.MaPhieuDC;
    document.getElementById('editTitleCode').textContent = t.MaPhieuDC;
    document.getElementById('editMaKhoXuat').value = t.MaKhoXuat;
    document.getElementById('editKhoXuatLabel').value = t.MaKhoXuat + ' - ' + t.KhoXuat;
    document.getElementById('editMaKhoNhap').value = t.MaKhoNhap;
    document.getElementById('editGhiChu').value = t.GhiChu || '';

    renderEditRows();
    document.getElementById('dcEditModal').classList.add('show');
}

function cancelDcEdit() {
    if (confirmAction('Bạn có chắc muốn thoát mà không lưu thay đổi?')) {
        closeDcModal('dcEditModal');
    }
}

function renderEditRows() {
    const tbody = document.getElementById('editRowsBody');
    tbody.innerHTML = '';
    if (editRows.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="empty-state">Cần ít nhất một mặt hàng.</td></tr>';
    }

    editRows.forEach((row, idx) => {
        const opts = DC_PRODUCTS.filter(p => editMaxAvail(p.MaHang) > 0 || p.MaHang === row.MaHang)
            .map(p => `<option value="${escapeHtml(p.MaHang)}" ${p.MaHang === row.MaHang ? 'selected' : ''}>${escapeHtml(p.MaHang + ' - ' + p.TenHang)}</option>`)
            .join('');
        const maxAvail = editMaxAvail(row.MaHang);

        tbody.insertAdjacentHTML('beforeend', `
            <tr>
                <td>
                    <select class="table-input select-wide" name="MaHang[]" onchange="editField(${idx}, 'MaHang', this.value, true)" required>
                        <option value="">-- Chọn hàng --</option>
                        ${opts}
                    </select>
                </td>
                <td class="text-center"><span class="badge ${maxAvail > 0 ? 'badge-blue' : 'badge-red'}">${maxAvail}</span></td>
                <td><input class="table-input" type="number" min="1" step="1" name="SoLuong[]" value="${escapeHtml(row.SoLuong)}" oninput="editField(${idx}, 'SoLuong', this.value)" required></td>
                <td><input class="table-input" type="number" min="0" step="0.01" name="DonGia[]" value="${escapeHtml(row.DonGia)}" oninput="editField(${idx}, 'DonGia', this.value)" required></td>
                <td class="text-right text-blue" data-edit-amount></td>
                <td><button type="button" class="btn btn-danger btn-sm" onclick="removeEditRow(${idx})">Xóa</button></td>
            </tr>
        `);
    });
    updateEditTotals();
}

function editField(idx, field, val, changed = false) {
    editRows[idx][field] = val;
    if (changed) {
        const p = DC_PRODUCTS.find(x => x.MaHang === val);
        if (p) {
            editRows[idx].DonGia = p.GiaNhapMacDinh ?? '';
            editRows[idx].SoLuong = '1';
        }
        renderEditRows();
    } else {
        updateEditTotals();
    }
}

function addEditRow() {
    const p = DC_PRODUCTS.find(x => editMaxAvail(x.MaHang) > 0 && !editRows.some(r => r.MaHang === x.MaHang));
    if (!p) { alert('Không còn mặt hàng khả dụng để thêm.'); return; }
    editRows.push({ MaHang: p.MaHang, SoLuong: '1', DonGia: String(p.GiaNhapMacDinh ?? 0) });
    renderEditRows();
}

function removeEditRow(idx) {
    editRows.splice(idx, 1);
    renderEditRows();
}

function updateEditTotals() {
    let total = 0;
    const tbody = document.getElementById('editRowsBody');
    editRows.forEach((row, idx) => {
        const amt = dcAmount(row);
        total += amt;
        const tr = tbody.children[idx];
        const cell = tr?.querySelector('[data-edit-amount]');
        if (cell) cell.textContent = formatMoney(amt / 100);

        const qInp = tr?.querySelector('input[name="SoLuong[]"]');
        if (qInp) {
            const q = Number(row.SoLuong);
            const invalid = !/^[0-9]{1,9}$/.test(String(row.SoLuong)) || q <= 0 || q > editMaxAvail(row.MaHang);
            qInp.classList.toggle('dc-input-invalid', invalid);
        }
    });
    document.getElementById('editTotalDisplay').textContent = formatMoney(total / 100);
}

document.getElementById('frmEditTransfer').addEventListener('submit', event => {
    let err = '';
    const khoNhap = document.getElementById('editMaKhoNhap').value;
    const seen = new Set();

    if (!khoNhap) {
        err = 'Vui lòng chọn kho nhận.';
    } else if (khoNhap === editKhoXuatCode) {
        err = 'Kho xuất và kho nhận không được trùng nhau.';
    } else if (editRows.length === 0) {
        err = 'Phiếu phải có ít nhất một mặt hàng.';
    } else {
        for (const r of editRows) {
            if (!r.MaHang) { err = 'Vui lòng chọn mặt hàng.'; break; }
            if (seen.has(r.MaHang)) { err = 'Mặt hàng ' + r.MaHang + ' bị trùng.'; break; }
            seen.add(r.MaHang);
            if (!/^[0-9]{1,9}$/.test(String(r.SoLuong)) || Number(r.SoLuong) <= 0) {
                err = 'Số lượng phải là số nguyên dương lớn hơn 0.'; break;
            }
            if (Number(r.SoLuong) > editMaxAvail(r.MaHang)) {
                err = 'Số lượng xuất mới vượt quá lượng hàng tồn kho khả dụng hiện tại, không thể cập nhật (' + r.MaHang + ').'; break;
            }
            if (!/^[0-9]{1,12}(\.[0-9]{1,2})?$/.test(String(r.DonGia))) {
                err = 'Đơn giá không hợp lệ.'; break;
            }
        }
    }

    if (err !== '') {
        event.preventDefault();
        alert(err);
    }
});

// ==========================================
// PHẦN 4: HỦY PHIẾU XUẤT KHO (UC3)
// ==========================================
function openDcCancel(code) {
    document.getElementById('cancelMaPhieuDC').value = code;
    document.getElementById('cancelCodeDisplay').textContent = code;
    document.getElementById('cancelReason').value = '';
    document.getElementById('dcCancelModal').classList.add('show');
}
>>>>>>> 3eae421 (update thu kho (xuat))
</script>
