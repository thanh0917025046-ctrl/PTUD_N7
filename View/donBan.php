<?php
include_once __DIR__ . '/../Controller/cDonBan.php';
$c = new clsCDonBan();
$error='';
<<<<<<< HEAD
$isSave = $_SERVER['REQUEST_METHOD']==='POST' && ($_POST['uc_action']??'')==='save_don_ban';
// Token dùng một lần, được kiểm tra trước khi lưu.
$_SESSION['donban_form_token'] ??= bin2hex(random_bytes(32));
$restoreRows = false;
if ($isSave) {
    $token = $_POST['donban_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['donban_form_token'], $token)) {
        http_response_code(403);
        $error = 'Biểu mẫu đã được sử dụng hoặc không hợp lệ. Vui lòng lập đơn mới.';
    } else {
        $restoreRows = true;
        $res = $c->luuDonBan($_POST, (int)$_SESSION['user_id']);
        if ($res['ok']) {
            unset($_SESSION['donban_form_token']);
            setFlash('success', $res['message']);
            // Giữ kho và khách hàng của đơn vừa lưu khi mở biểu mẫu mới.
            $query = http_build_query([
                'page' => 'donban',
                'kho' => trim($_POST['MaKho']),
                'kh' => trim($_POST['MaKH']),
            ], '', '&', PHP_QUERY_RFC3986);
            header('Location: index.php?' . $query, true, 303);
            exit;
        }
        $error = $res['message'];
    }
}
$formData = $restoreRows ? $_POST : [];
$customers=$c->layKhachHang();$products=$c->layHangHoa();$warehouses=$c->layKhoBanHang();$batches=$c->layLoHangBan();$preview=$c->taoMaDonPreview();
// Sắp xếp kho theo mã; ưu tiên lựa chọn đã gửi, sau đó kho K1.
usort($warehouses, static function($a, $b) { return strnatcasecmp($a['MaKho'], $b['MaKho']); });
$warehouseCodes = array_column($warehouses, 'MaKho');
$selectedWarehouse = in_array('K1', $warehouseCodes, true) ? 'K1' : ($warehouseCodes[0] ?? '');
$requestedWarehouse = $formData['MaKho'] ?? $_GET['kho'] ?? '';
if (is_string($requestedWarehouse) && in_array($requestedWarehouse, $warehouseCodes, true)) {
    $selectedWarehouse = $requestedWarehouse;
}
// Sales only needs the sum of available lots, not the receipt details.
$stockByWarehouse = [];
foreach ($batches as $lot) {
    $qty = (float)$lot['SoLuongCon'];
    if ($qty <= 0) continue;
    $k = $lot['MaKho']; $h = $lot['MaHang'];
    $stockByWarehouse[$k][$h] = round(($stockByWarehouse[$k][$h] ?? 0) + $qty, 2);
}
$requestedCustomer = $formData['MaKH'] ?? $_GET['kh'] ?? '';
$customerCodes = array_column($customers, 'MaKH');
$selected = in_array('KH001', $customerCodes, true) ? 'KH001' : ($customerCodes[0] ?? '');
if (is_string($requestedCustomer) && in_array($requestedCustomer, $customerCodes, true)) {
    $selected = $requestedCustomer;
}
?>
<?php if($error):?><div class="alert alert-error"><?=e($error)?></div><?php endif;?>
<form method="post" action="index.php?page=donban" id="frmDonBan" onsubmit="return validateDbFifo()">
<input type="hidden" name="uc_action" value="save_don_ban">
<input type="hidden" name="donban_token" value="<?=e($_SESSION['donban_form_token'])?>">
<div class="card">
 <div class="section-head">
  <div><h2>1. Thông tin đơn bán hàng</h2><p>Số đơn và ngày lập được hệ thống tự sinh.</p></div>
  <a class="btn btn-primary" href="index.php?page=themkhachhang">+ Thêm khách hàng</a>
 </div>
 <div class="form-grid">
   <div class="field"><label>Số đơn hàng</label><input class="code-input" name="SoDonHang" value="<?=e($formData['SoDonHang']??$preview)?>" readonly></div>
=======
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['uc_action']??'')==='save_don_ban'){
    $res=$c->luuDonBan($_POST,(int)$_SESSION['user_id']);
    if($res['ok']){setFlash('success',$res['message']);header('Location: index.php?page=donban');exit;}
    $error=$res['message'];
}
$customers=$c->layKhachHang();$products=$c->layHangHoa();$warehouses=$c->layKhoBanHang();$batches=$c->layLoHangBan();$recent=$c->layDonGanDay();$preview=$c->taoMaDonPreview();
$selectedWarehouse=$_POST['MaKho']??($warehouses[0]['MaKho']??'');
$selected=$_POST['MaKH']??($customers[0]['MaKH']??'');
?>
<?php if($error):?><div class="alert alert-error"><?=e($error)?></div><?php endif;?>
<div class="hint"><b>UC 2:</b> Nhân viên bán hàng chọn khách hàng, thêm ít nhất một mặt hàng, hệ thống tính thuế/thành tiền, lưu đơn ở trạng thái “Chờ thanh toán” và cập nhật công nợ khách hàng.</div>
<form method="post" id="frmDonBan" onsubmit="return validateDbFifo()">
<input type="hidden" name="uc_action" value="save_don_ban">
<div class="card">
 <div class="section-head"><div><h2>1. Thông tin đơn bán hàng</h2><p>Số đơn và ngày lập được hệ thống tự sinh.</p></div></div>
 <div class="form-grid">
   <div class="field"><label>Số đơn hàng</label><input class="code-input" name="SoDonHang" value="<?=e($_POST['SoDonHang']??$preview)?>" readonly></div>
>>>>>>> 3eae421 (update thu kho (xuat))
   <div class="field"><label>Ngày lập</label><input value="<?=e(date('Y-m-d'))?>" readonly></div>
   <div class="field"><label>Nhân viên lập</label><input value="<?=e($_SESSION['full_name'])?>" readonly></div>
   <div class="field"><label>Kho xuất hàng</label><select name="MaKho" id="dbWarehouse" required><?php foreach($warehouses as $warehouse): ?><option value="<?=e($warehouse['MaKho'])?>" <?=$selectedWarehouse===$warehouse['MaKho']?'selected':''?>><?=e($warehouse['MaKho'].' - '.$warehouse['TenKho'])?></option><?php endforeach;?></select></div>
   <div class="field"><label>Khách hàng</label><select name="MaKH" id="dbCustomer" required><?php foreach($customers as $kh):?><option value="<?=e($kh['MaKH'])?>" <?=$selected===$kh['MaKH']?'selected':''?>><?=e($kh['MaKH'].' - '.$kh['TenKH'])?></option><?php endforeach;?></select></div>
   <div class="field"><label>Điện thoại</label><input id="dbPhone" readonly></div>
   <div class="field"><label>Địa chỉ</label><input id="dbAddress" readonly></div>
   <div class="field"><label>Hạn nợ (ngày)</label><input id="dbDebtDays" readonly></div>
   <div class="field"><label>Ngày quá hạn</label><input id="dbDueDate" readonly></div>
 </div>
 <div class="inline-info" style="margin-top:16px">
   <div class="info-pill">Hạn mức nợ: <b id="dbLimit">0 ₫</b></div>
   <div class="info-pill">Nợ trong hạn: <b id="dbCurrent">0 ₫</b></div>
   <div class="info-pill">Nợ quá hạn: <b id="dbOverdue">0 ₫</b></div>
 </div>
</div>
<<<<<<< HEAD
<div class="hint" id="dbFifoGuide">
 <div class="fifo-head">
  <div><b>Thông tin kho hàng</b><small>Xuất kho theo quy tắc FIFO</small></div>
  <div class="fifo-select-wrap">
   <label for="dbStockWarehouse">Chọn kho</label>
   <select id="dbStockWarehouse" class="fifo-warehouse" aria-label="Chọn kho hàng">
    <?php foreach ($warehouses as $warehouse): ?>
     <option value="<?=e($warehouse['MaKho'])?>" <?=$selectedWarehouse===$warehouse['MaKho']?'selected':''?>><?=e($warehouse['MaKho'].' - '.$warehouse['TenKho'])?></option>
    <?php endforeach; ?>
   </select>
  </div>
 </div>
 <div id="dbStockCards" class="fifo-list" aria-live="polite"></div>
</div>
=======
<div class="hint" id="dbFifoGuide"></div>
>>>>>>> 3eae421 (update thu kho (xuat))
<div class="card">
 <div class="section-head"><div><h2>2. Chi tiết đơn hàng</h2><p>Số lượng và đơn giá phải lớn hơn 0.</p></div><button type="button" class="btn btn-primary" id="dbAdd">+ Thêm mặt hàng</button></div>
 <div class="table-wrap"><table><thead><tr><th>STT</th><th>Hàng hóa</th><th>Số lượng</th><th>Đơn giá</th><th>Chiết khấu %</th><th>Thuế %</th><th class="text-right">Tiền thuế</th><th class="text-right">Thành tiền</th><th></th></tr></thead><tbody id="dbBody"></tbody></table></div>
 <div class="finance-box">
   <div class="form-grid-3"><div class="info-pill">Tiền hàng: <b id="dbGoods">0 ₫</b></div><div class="info-pill">Tổng chiết khấu: <b id="dbDiscount">0 ₫</b></div><div class="info-pill">Tổng thuế: <b id="dbTax">0 ₫</b></div></div>
   <div class="finance-total"><span>TỔNG TIỀN</span><span id="dbTotal">0 ₫</span></div>
 </div>
<<<<<<< HEAD
 <div class="actions"><a class="btn btn-light" href="index.php?page=donban">Làm mới</a><button type="submit" class="btn btn-primary">Lưu đơn bán hàng</button></div>
</div>
</form>
<?php include __DIR__.'/danhSachDonBan.php'; ?>
<script>
const DB_CUSTOMERS=<?=json_encode($customers,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;
const DB_PRODUCTS=<?=json_encode($products,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;
const DB_STOCK=<?=json_encode((object)$stockByWarehouse,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;
const DB_POST_ROWS=<?=json_encode(array_values(array_map(function($i) use ($formData){return ['MaHang'=>$formData['MaHang'][$i]??'','SoLuong'=>$formData['SoLuong'][$i]??1,'DonGia'=>$formData['DonGia'][$i]??0,'ChietKhau'=>$formData['ChietKhau'][$i]??0,'ThueSuat'=>$formData['ThueSuat'][$i]??0];},array_keys(is_array($formData['MaHang']??null)?$formData['MaHang']:[]))),JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;
let dbRows = DB_POST_ROWS.map(x => ({...x}));
function dbProduct(ma){return DB_PRODUCTS.find(x=>x.MaHang===ma)}
function getDbAvailable(maHang) {
    const kho = document.getElementById('dbWarehouse')?.value || '';
    return Number(DB_STOCK[kho]?.[maHang] ?? 0);
}
function renderFifoGuide() {
    const cards = document.getElementById('dbStockCards');
    const warehouse = document.getElementById('dbWarehouse');
    const selector = document.getElementById('dbStockWarehouse');
    if (!cards || !warehouse || !selector) return;
    selector.value = warehouse.value;
    if (!warehouse.value) {
        cards.innerHTML = '<div class="fifo-empty">Chưa có kho để hiển thị.</div>';
        return;
    }
    const fmt = n => Number(n).toLocaleString('vi-VN', {maximumFractionDigits: 0});
    const products = [...DB_PRODUCTS].sort((a, b) => a.MaHang.localeCompare(b.MaHang, 'vi', {numeric: true}));
    cards.innerHTML = products.length ? products.map(p => {
        const total = getDbAvailable(p.MaHang);
        const unit = escapeHtml(p.DonViTinh || '');
        return `<div class="fifo-item">
            <b class="fifo-product">${escapeHtml(p.MaHang + ' - ' + p.TenHang)}</b>
            <div class="fifo-total"><span>Tồn kho</span><strong>${fmt(total)} <small>${unit}</small></strong></div>
        </div>`;
    }).join('') : '<div class="fifo-empty">Chưa có mặt hàng đang hoạt động.</div>';
}
function changeStockWarehouse() {
    const selector = document.getElementById('dbStockWarehouse');
    const warehouse = document.getElementById('dbWarehouse');
    if (!selector || !warehouse) return;
    warehouse.value = selector.value;
    warehouse.dispatchEvent(new Event('change', {bubbles:true}));
}
function validateDbFifo(){if(!dbRows.length){alert('Đơn bán hàng phải có ít nhất một mặt hàng.');return false}const seen=new Set();for(const r of dbRows){if(!dbProduct(r.MaHang)){alert('Vui lòng chọn mặt hàng hợp lệ.');return false}if(seen.has(r.MaHang)){alert('Mặt hàng bị thêm trùng: '+r.MaHang);return false}seen.add(r.MaHang);if(!Number.isFinite(Number(r.DonGia))||Number(r.DonGia)<=0){alert('Đơn giá phải lớn hơn 0.');return false}const available=getDbAvailable(r.MaHang);if(!Number.isInteger(Number(r.SoLuong))||Number(r.SoLuong)<=0){alert('Số lượng bán phải là số nguyên dương.');return false}if(Number(r.SoLuong)>available){alert(`Mặt hàng ${r.MaHang} chỉ còn ${available} trong kho đã chọn.`);return false}}return true}
function loadCustomer(){const kh=DB_CUSTOMERS.find(x=>x.MaKH===document.getElementById('dbCustomer')?.value);if(!kh)return;document.getElementById('dbPhone').value=kh.DienThoai||'';document.getElementById('dbAddress').value=kh.DiaChi||'';document.getElementById('dbDebtDays').value=kh.HanNo;document.getElementById('dbLimit').textContent=formatMoney(kh.HanMucNo);document.getElementById('dbCurrent').textContent=formatMoney(kh.NoTrongHan);document.getElementById('dbOverdue').textContent=formatMoney(kh.NoQuaHan);let d=new Date();d.setDate(d.getDate()+Number(kh.HanNo||0));document.getElementById('dbDueDate').value=d.toISOString().slice(0,10)}
function renderDb(){const body=document.getElementById('dbBody');body.innerHTML='';if(!dbRows.length){body.innerHTML='<tr><td colspan="9" class="empty-state" style="text-align:center;padding:20px">Chưa có mặt hàng. Bấm + Thêm mặt hàng để bắt đầu.</td></tr>';}dbRows.forEach((r,i)=>{const opts='<option value="">-- Chọn mặt hàng --</option>'+DB_PRODUCTS.map(p=>`<option value="${escapeHtml(p.MaHang)}" ${p.MaHang===r.MaHang?'selected':''}>${escapeHtml(p.MaHang+' - '+p.TenHang)}</option>`).join('');const base=Number(r.SoLuong||0)*Number(r.DonGia||0),ck=base*Number(r.ChietKhau||0)/100,tax=(base-ck)*Number(r.ThueSuat||0)/100,total=base-ck+tax;body.insertAdjacentHTML('beforeend',`<tr><td class="text-center">${i+1}</td><td><select class="table-input select-wide" name="MaHang[]" required onchange="dbField(${i},'MaHang',this.value,true)">${opts}</select></td><td><input class="table-input" type="number" min="1" step="1" name="SoLuong[]" value="${escapeHtml(r.SoLuong)}" oninput="dbField(${i},'SoLuong',this.value)"></td><td><input class="table-input" type="number" min="0.01" step="0.01" name="DonGia[]" value="${escapeHtml(r.DonGia)}" oninput="dbField(${i},'DonGia',this.value)"></td><td><input class="table-input" type="number" min="0" max="100" step="0.01" name="ChietKhau[]" value="${escapeHtml(r.ChietKhau||0)}" oninput="dbField(${i},'ChietKhau',this.value)"></td><td><input class="table-input" type="number" min="0" max="100" step="0.01" name="ThueSuat[]" value="${escapeHtml(r.ThueSuat||0)}" oninput="dbField(${i},'ThueSuat',this.value)"></td><td class="text-right">${formatMoney(tax)}</td><td class="text-right text-blue">${formatMoney(total)}</td><td><button type="button" class="btn btn-danger btn-sm" onclick="dbDelete(${i})">Xóa</button></td></tr>`)});calcDb()}
function dbField(i,f,v,productChanged=false){dbRows[i][f]=v;if(productChanged){const p=dbProduct(v);dbRows[i].DonGia=p?p.DonGiaBan:0;dbRows[i].ThueSuat=p?p.ThueSuat:0}renderDb()}
function dbDelete(i){dbRows.splice(i,1);renderDb()}
function calcDb(){let goods=0,discount=0,tax=0,total=0;dbRows.forEach(r=>{const b=Number(r.SoLuong||0)*Number(r.DonGia||0),c=b*Number(r.ChietKhau||0)/100,t=(b-c)*Number(r.ThueSuat||0)/100;goods+=b;discount+=c;tax+=t;total+=b-c+t});document.getElementById('dbGoods').textContent=formatMoney(goods);document.getElementById('dbDiscount').textContent=formatMoney(discount);document.getElementById('dbTax').textContent=formatMoney(tax);document.getElementById('dbTotal').textContent=formatMoney(total)}
document.getElementById('dbCustomer')?.addEventListener('change',loadCustomer);document.getElementById('dbWarehouse')?.addEventListener('change',renderFifoGuide);document.getElementById('dbStockWarehouse')?.addEventListener('change',changeStockWarehouse);document.getElementById('dbAdd')?.addEventListener('click',()=>{if(!DB_PRODUCTS.length)return;dbRows.push({MaHang:'',SoLuong:1,DonGia:0,ChietKhau:0,ThueSuat:0});renderDb()});loadCustomer();renderDb();renderFifoGuide();
</script>
<style>
#dbFifoGuide .fifo-head{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:12px}
#dbFifoGuide .fifo-head>div{display:flex;flex-direction:column;gap:4px}
#dbFifoGuide .fifo-head small{font-weight:400;color:#475569}
#dbFifoGuide .fifo-head>.fifo-select-wrap{display:flex;flex-direction:row;align-items:center;gap:8px}
#dbFifoGuide .fifo-select-wrap label{font-size:12px;color:#334155;font-weight:600;white-space:nowrap}
#dbFifoGuide .fifo-warehouse{width:auto;max-width:100%;min-width:180px;padding:8px 12px;border-radius:7px;background:#fff;border:1px solid #cbdcf5;color:#334155;font-size:13px;cursor:pointer}
#dbFifoGuide .fifo-list{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
#dbFifoGuide .fifo-item{min-width:0;background:#fff;border:1px solid #dbeafe;border-radius:9px;padding:12px;display:flex;flex-direction:column;gap:9px;font-size:12px}
#dbFifoGuide .fifo-product{color:#1d4ed8;font-size:13px;overflow-wrap:anywhere}
#dbFifoGuide .fifo-total{display:flex;justify-content:space-between;align-items:center;gap:8px;background:#eff6ff;border-radius:6px;padding:8px;color:#334155}
#dbFifoGuide .fifo-total strong{font-size:17px;color:#1d4ed8;white-space:nowrap}
#dbFifoGuide .fifo-total small{font-size:11px;font-weight:500;color:#475569}
#dbFifoGuide .fifo-empty{font-weight:400;color:#64748b}
@media(max-width:1000px){#dbFifoGuide .fifo-list{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){#dbFifoGuide .fifo-list{grid-template-columns:1fr}}
</style>
=======
 <div class="actions"><button type="reset" class="btn btn-light">Làm mới</button><button class="btn btn-primary">Lưu đơn bán hàng</button></div>
</div>
</form>
<div class="card"><div class="section-head"><div><h2>Đơn bán gần đây</h2></div></div><div class="table-wrap"><table><thead><tr><th>Số đơn</th><th>Khách hàng</th><th>Nhân viên</th><th>Ngày lập</th><th>Ngày quá hạn</th><th class="text-right">Tổng tiền</th><th>Trạng thái</th></tr></thead><tbody>
<?php if(!$recent):?><tr><td colspan="7" class="empty-state">Chưa có đơn bán hàng.</td></tr><?php endif;?>
<?php foreach($recent as $r):?><tr><td class="text-blue"><?=e($r['SoDonHang'])?></td><td><?=e($r['TenKH'])?></td><td><?=e($r['NhanVien'])?></td><td><?=e($r['NgayLap'])?></td><td><?=e($r['NgayQuaHan'])?></td><td class="text-right"><b><?=money($r['TongTien'])?></b></td><td><span class="badge badge-orange"><?=e($r['TrangThai'])?></span></td></tr><?php endforeach;?>
</tbody></table></div></div>
<script>
const DB_CUSTOMERS=<?=json_encode($customers,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)?>;
const DB_PRODUCTS=<?=json_encode($products,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)?>;
const DB_BATCHES=<?=json_encode($batches,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)?>;
const DB_POST_ROWS=<?=json_encode(array_map(function($i){return ['MaHang'=>$_POST['MaHang'][$i]??'','SoLuong'=>$_POST['SoLuong'][$i]??1,'DonGia'=>$_POST['DonGia'][$i]??0,'ChietKhau'=>$_POST['ChietKhau'][$i]??0,'ThueSuat'=>$_POST['ThueSuat'][$i]??0];},array_keys($_POST['MaHang']??[])),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)?>;
let dbRows=DB_POST_ROWS.length?DB_POST_ROWS.map(x=>({...x})):(DB_PRODUCTS.length?[{MaHang:DB_PRODUCTS[0].MaHang,SoLuong:1,DonGia:DB_PRODUCTS[0].DonGiaBan,ChietKhau:0,ThueSuat:DB_PRODUCTS[0].ThueSuat}]:[]);
function dbProduct(ma){return DB_PRODUCTS.find(x=>x.MaHang===ma)}
function getDbLots(maHang){const kho=document.getElementById('dbWarehouse')?.value||'';return DB_BATCHES.filter(l=>l.MaKho===kho&&l.MaHang===maHang&&Number(l.SoLuongCon)>0)}
function renderFifoGuide(){const guide=document.getElementById('dbFifoGuide');if(!guide)return;const kho=document.getElementById('dbWarehouse')?.value||'';const rows=DB_PRODUCTS.map(p=>{const lots=getDbLots(p.MaHang);if(!lots.length)return '';const detail=lots.map(l=>{const origin=l.Nguon==='OPENING'?'Tồn đầu kỳ':`Phiếu ${l.MaPhieuNhap} · ${l.NgayNhap}`;return `${escapeHtml(origin)}: <b>${Number(l.SoLuongCon)}</b>`}).join(' <span class="fifo-arrow">→</span> ');return `<div class="fifo-item"><b>${escapeHtml(p.MaHang+' · '+p.TenHang)}</b><span>${detail}</span></div>`}).filter(Boolean);guide.innerHTML=`<div class="fifo-head"><b>Xuất kho theo FIFO</b><small>Đơn vị bán sẽ được lấy từ lô cũ nhất trước. Lô mới dùng sau khi lô trước hết hàng.</small></div>${rows.length?`<div class="fifo-list">${rows.join('')}</div>`:'<div class="fifo-empty">Kho này chưa có tồn được phân lô.</div>'}`}
function validateDbFifo(){for(const r of dbRows){const available=getDbLots(r.MaHang).reduce((n,l)=>n+Number(l.SoLuongCon||0),0);if(!Number.isInteger(Number(r.SoLuong))||Number(r.SoLuong)<=0){alert('Số lượng bán phải là số nguyên dương.');return false}if(Number(r.SoLuong)>available){alert(`Mặt hàng ${r.MaHang} chỉ còn ${available} trong kho đã chọn.`);return false}}return true}
function loadCustomer(){const kh=DB_CUSTOMERS.find(x=>x.MaKH===document.getElementById('dbCustomer')?.value);if(!kh)return;document.getElementById('dbPhone').value=kh.DienThoai||'';document.getElementById('dbAddress').value=kh.DiaChi||'';document.getElementById('dbDebtDays').value=kh.HanNo;document.getElementById('dbLimit').textContent=formatMoney(kh.HanMucNo);document.getElementById('dbCurrent').textContent=formatMoney(kh.NoTrongHan);document.getElementById('dbOverdue').textContent=formatMoney(kh.NoQuaHan);let d=new Date();d.setDate(d.getDate()+Number(kh.HanNo||0));document.getElementById('dbDueDate').value=d.toISOString().slice(0,10)}
function renderDb(){const body=document.getElementById('dbBody');body.innerHTML='';dbRows.forEach((r,i)=>{const opts=DB_PRODUCTS.map(p=>`<option value="${escapeHtml(p.MaHang)}" ${p.MaHang===r.MaHang?'selected':''}>${escapeHtml(p.MaHang+' - '+p.TenHang)}</option>`).join('');const base=Number(r.SoLuong||0)*Number(r.DonGia||0),ck=base*Number(r.ChietKhau||0)/100,tax=(base-ck)*Number(r.ThueSuat||0)/100,total=base-ck+tax;body.insertAdjacentHTML('beforeend',`<tr><td class="text-center">${i+1}</td><td><select class="table-input select-wide" name="MaHang[]" onchange="dbField(${i},'MaHang',this.value,true)">${opts}</select></td><td><input class="table-input" type="number" min="1" step="1" name="SoLuong[]" value="${escapeHtml(r.SoLuong)}" oninput="dbField(${i},'SoLuong',this.value)"></td><td><input class="table-input" type="number" min="0.01" step="0.01" name="DonGia[]" value="${escapeHtml(r.DonGia)}" oninput="dbField(${i},'DonGia',this.value)"></td><td><input class="table-input" type="number" min="0" max="100" step="0.01" name="ChietKhau[]" value="${escapeHtml(r.ChietKhau||0)}" oninput="dbField(${i},'ChietKhau',this.value)"></td><td><input class="table-input" type="number" min="0" max="100" step="0.01" name="ThueSuat[]" value="${escapeHtml(r.ThueSuat||0)}" oninput="dbField(${i},'ThueSuat',this.value)"></td><td class="text-right">${formatMoney(tax)}</td><td class="text-right text-blue">${formatMoney(total)}</td><td><button type="button" class="btn btn-danger btn-sm" onclick="dbDelete(${i})">Xóa</button></td></tr>`)});calcDb()}
function dbField(i,f,v,productChanged=false){dbRows[i][f]=v;if(productChanged){const p=dbProduct(v);if(p){dbRows[i].DonGia=p.DonGiaBan;dbRows[i].ThueSuat=p.ThueSuat}}renderDb()}
function dbDelete(i){dbRows.splice(i,1);renderDb()}
function calcDb(){let goods=0,discount=0,tax=0,total=0;dbRows.forEach(r=>{const b=Number(r.SoLuong||0)*Number(r.DonGia||0),c=b*Number(r.ChietKhau||0)/100,t=(b-c)*Number(r.ThueSuat||0)/100;goods+=b;discount+=c;tax+=t;total+=b-c+t});document.getElementById('dbGoods').textContent=formatMoney(goods);document.getElementById('dbDiscount').textContent=formatMoney(discount);document.getElementById('dbTax').textContent=formatMoney(tax);document.getElementById('dbTotal').textContent=formatMoney(total)}
document.getElementById('dbCustomer')?.addEventListener('change',loadCustomer);document.getElementById('dbWarehouse')?.addEventListener('change',renderFifoGuide);document.getElementById('dbAdd')?.addEventListener('click',()=>{if(!DB_PRODUCTS.length)return;const p=DB_PRODUCTS[0];dbRows.push({MaHang:p.MaHang,SoLuong:1,DonGia:p.DonGiaBan,ChietKhau:0,ThueSuat:p.ThueSuat});renderDb()});loadCustomer();renderDb();renderFifoGuide();
</script>
<style>.fifo-head{display:flex;flex-direction:column;gap:4px;margin-bottom:10px}.fifo-head small{font-weight:400;color:#475569}.fifo-list{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:7px}.fifo-item{background:#fff;border:1px solid #dbeafe;border-radius:8px;padding:8px 10px;display:flex;flex-direction:column;gap:4px;font-size:12px}.fifo-item>span{color:#475569}.fifo-arrow{color:#2563eb;font-weight:800}.fifo-empty{font-weight:500;color:#64748b}</style>
>>>>>>> 3eae421 (update thu kho (xuat))
