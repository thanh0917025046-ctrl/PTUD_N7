<?php
include_once __DIR__ . '/../Controller/cDonNhap.php';
$c=new clsCDonNhap();$error='';
try {
    $allowed = (new clsMDonNhap())->canPurchase((int)$_SESSION['user_id']);
} catch (Throwable $failure) {
    echo '<div class="alert alert-error">Không thể lấy dữ liệu lập kế hoạch nhập hàng. Vui lòng thử lại</div>';
    return;
}
if (!$allowed) {
    http_response_code(403);
    echo '<div class="alert alert-error">Bạn không có quyền lập đơn đặt nhập hàng.</div>';
    return;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $requestKey = bin2hex(random_bytes(24));
    $_SESSION['purchase_requests'][$requestKey] = ['created'=>time(), 'plan'=>[]];
    foreach ($_SESSION['purchase_requests'] as $key => $created) {
        if (($created['created'] ?? 0) < time() - 86400) unset($_SESSION['purchase_requests'][$key]);
    }
} else {
    $requestKey = is_string($_POST['RequestKey'] ?? null) ? $_POST['RequestKey'] : '';
}
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['uc_action']??'')==='save_purchase'){
 $res=$c->luuDon($_POST,(int)$_SESSION['user_id']);if($res['ok']){setFlash('success',$res['message']);header('Location: index.php?page=donnhap&detail=' . rawurlencode($res['code']));exit;}$error=$res['message'];
}
try {
$ncc=$c->layNhaCungCap();$warehouses=$c->layKho();$products=$c->layHangHoa();$stockRows=$c->layTonKho();$waitRows=$c->layDangChoNhan();$recent=$c->layDonGanDay();$preview=$c->taoMaPreview();
$detailCode = is_string($_GET['detail'] ?? null) ? $_GET['detail'] : '';
$detail = $detailCode === '' ? [] : $c->layChiTiet($detailCode);
$postProducts = is_array($_POST['MaHang'] ?? null) ? $_POST['MaHang'] : [];
$stock=[];foreach($stockRows as $r)$stock[$r['MaKho']][$r['MaHang']]=(float)$r['SoLuongTon'];$waiting=[];foreach($waitRows as $r)$waiting[$r['MaKho']][$r['MaHang']]=(float)$r['DangChoNhan'];
foreach ($warehouses as $warehouse) {
    foreach ($products as $product) {
        $k = $warehouse['MaKho'];
        $h = $product['MaHang'];
        $plan[$k][$h] = [$stock[$k][$h] ?? 0, $waiting[$k][$h] ?? 0];
    }
}
if (isset($_SESSION['purchase_requests'][$requestKey])) {
    $_SESSION['purchase_requests'][$requestKey]['plan'] = $plan ?? [];
}
} catch (Throwable $failure) {
    echo '<div class="alert alert-error">Không thể lấy dữ liệu lập kế hoạch nhập hàng. Vui lòng thử lại</div>';
    return;
}
?>
<?php if($error):?><div class="alert alert-error"><?=e($error)?></div><?php endif;?>
<div class="hint">Đơn mới ở trạng thái Chờ nhận hàng. Thủ kho cập nhật tồn khi lập phiếu nhập cho số hàng thực nhận.</div>
<?php
$showPurchaseForm = ($_GET['mode'] ?? '') !== 'list' || $_SERVER['REQUEST_METHOD'] === 'POST';
$isImmediatePayment = ($_POST['HinhThucThanhToan'] ?? '') === 'Trả ngay';
$defaultImmediateDiscount = 5;
?>
<?php if ($showPurchaseForm): ?>
<form method="post" id="frmPurchase"><input type="hidden" name="uc_action" value="save_purchase"><input type="hidden" name="RequestKey" value="<?=e($requestKey)?>">
<div class="card"><div class="section-head"><div><h2>Thông tin đơn đặt nhập</h2></div></div>
 <div class="form-grid">
   <div class="field"><label>Số đơn nhập</label><input class="code-input" name="SoDonNhap" value="<?=e($_POST['SoDonNhap']??$preview)?>" readonly></div>
   <div class="field"><label>Ngày lập</label><input value="<?=e(date('Y-m-d'))?>" readonly></div>
   <div class="field"><label>Nhà cung cấp *</label><select name="MaNCC" id="dnVendor" required><option value="">Chọn nhà cung cấp</option><?php foreach($ncc as $x):?><option value="<?=e($x['MaNCC'])?>" <?=($_POST['MaNCC']??'')===$x['MaNCC']?'selected':''?>><?=e($x['MaNCC'].' - '.$x['TenNCC'])?></option><?php endforeach;?></select></div>
   <div class="field"><label>Kho dự kiến nhận *</label><select name="MaKhoDuKien" id="dnKho" required><option value="">Chọn kho nhận</option><?php foreach($warehouses as $x):?><option value="<?=e($x['MaKho'])?>" <?=($_POST['MaKhoDuKien']??'')===$x['MaKho']?'selected':''?>><?=e($x['MaKho'].' - '.$x['TenKho'])?></option><?php endforeach;?></select></div>
   <div class="field"><label>Thanh toán dự kiến</label><select id="dnPayment" name="HinhThucThanhToan"><option <?=($_POST['HinhThucThanhToan']??'')==='Trả ngay'?'selected':''?>>Trả ngay</option><option <?=($_POST['HinhThucThanhToan']??'Trả nợ')==='Trả nợ'?'selected':''?>>Trả nợ</option><option <?=($_POST['HinhThucThanhToan']??'')==='Ký gửi'?'selected':''?>>Ký gửi</option></select></div>
   <div class="field"><label>Chủ NPP lập đơn</label><input value="<?=e($_SESSION['full_name'])?>" readonly></div>
 </div>
</div>
<div class="card">
    <p id="dnCatalogStatus" class="hint" role="status" hidden>Đã tải thông tin nhà cung cấp, kho và hàng hóa</p>
    <div class="section-head">
        <div><h2>Mặt hàng cần đặt</h2><p>Chọn kho nhận và mặt hàng để xem tồn kho. Nhập số lượng khách cần vào Nhu cầu dự kiến để xem còn thiếu bao nhiêu.</p></div>
        <button type="button" class="btn btn-light" id="dnAdd">+ Thêm mặt hàng</button>
    </div>
    <p id="dnSuggestionStatus" class="hint" role="status" hidden>Đã tính lượng đặt gợi ý. Vui lòng kiểm tra trước khi xác nhận</p>
    <p id="dnMergeStatus" class="hint" role="status" hidden></p>
    <div id="dnLines" class="purchase-lines"></div>
    <p id="dnEmpty" class="hint" hidden>Thêm ít nhất một mặt hàng để lập đơn.</p>
    <p id="dnLineError" role="alert" class="alert alert-error" hidden></p>
</div>
<div class="card">
    <div class="section-head"><h2>Chi phí dự kiến</h2></div>
    <div class="purchase-costs">
        <div class="purchase-rates">
            <div class="field">
                <label for="dnDiscount">Chiết khấu (%)</label>
                <input id="dnDiscount" name="ChietKhauPhanTram" type="number" min="0" max="100" step="0.01" required data-immediate-default="<?=$defaultImmediateDiscount?>" value="<?=e($isImmediatePayment ? ($_POST['ChietKhauPhanTram'] ?? $defaultImmediateDiscount) : 0)?>" <?=$isImmediatePayment ? '' : 'readonly'?>>
                <small id="dnDiscountNote" <?=$isImmediatePayment ? 'hidden' : ''?>>Trả nợ và Ký gửi áp dụng chiết khấu dự kiến 0%.</small>
            </div>
            <div class="field">
                <label for="dnTax">Thuế (%)</label>
                <input id="dnTax" name="ThueSuat" type="number" min="0" max="100" step="0.01" required value="<?=e($_POST['ThueSuat']??10)?>">
            </div>
        </div>
        <dl class="purchase-summary">
            <div><dt>Tiền hàng</dt><dd id="dnGoods">0 ₫</dd></div>
            <div><dt>Chiết khấu</dt><dd id="dnDiscountAmount">0 ₫</dd></div>
            <div><dt>Thuế sau chiết khấu</dt><dd id="dnTaxAmount">0 ₫</dd></div>
            <div class="purchase-grand"><dt>Tổng dự kiến</dt><dd id="dnTotal">0 ₫</dd></div>
        </dl>
    </div>
    <div class="actions">
        <button type="button" class="btn btn-light" onclick="if(confirmAction('Hủy đơn đang nhập?')) location.href='?page=donnhap&amp;mode=list'">Hủy</button>
        <button class="btn btn-primary">Xác nhận lưu đơn</button>
    </div>
</div>
</form>
<?php endif; ?>
<div class="card"><div class="section-head"><div><h2>Đơn đặt nhập gần đây</h2></div><?php if (!$showPurchaseForm): ?><a class="btn btn-primary" href="?page=donnhap">Lập đơn đặt nhập hàng</a><?php endif; ?></div><div class="table-wrap"><table><thead><tr><th>Số đơn</th><th>Ngày</th><th>Nhà cung cấp</th><th>Kho nhận</th><th class="text-right">Tổng dự kiến</th><th>Trạng thái</th></tr></thead><tbody>
<?php foreach($recent as $r):?><tr><td><a class="text-blue" href="?page=donnhap&amp;detail=<?=e(rawurlencode($r['SoDonNhap']))?>#purchase-detail"><?=e($r['SoDonNhap'])?></a></td><td><?=e($r['NgayLap'])?></td><td><?=e($r['TenNCC'])?></td><td><?=e($r['TenKho'])?></td><td class="text-right"><b><?=money($r['TongTien'])?></b></td><td><span class="badge <?=$r['TrangThai']==='Chờ nhận hàng'?'badge-orange':'badge-blue'?>"><?=e($r['TrangThai'])?></span></td></tr><?php endforeach;?>
</tbody></table></div></div>
<?php if ($detail): ?>
<div class="card" id="purchase-detail"><h2>Chi tiết đơn <?=e($detailCode)?></h2>
<div class="table-wrap"><table><thead><tr><th>Mã hàng</th><th>Tên hàng</th><th>Số lượng đặt</th><th>Đơn giá nhập dự kiến (₫)</th><th>Thành tiền</th></tr></thead>
<tbody><?php foreach ($detail as $item): ?><tr><td><?=e($item['MaHang'])?></td><td><?=e($item['TenHang'])?></td>
<td><?=e($item['SoLuongDat'])?></td><td><?=money($item['GiaDuKien'])?></td><td><?=money($item['ThanhTien'])?></td></tr><?php endforeach; ?></tbody>
</table></div></div>
<?php endif; ?>
<?php if ($showPurchaseForm): ?>
<template id="purchaseLineTemplate">
    <div class="purchase-line">
        <div class="purchase-item-context">
            <label class="purchase-field purchase-product">Mặt hàng
                <select name="MaHang[]" required>
                    <option value="">Chọn mặt hàng</option>
                    <?php foreach ($products as $product): ?>
                        <option value="<?=e($product['MaHang'])?>" data-price="<?=e($product['GiaNhapMacDinh'])?>" data-unit="<?=e($product['DonViTinh'])?>"><?=e($product['MaHang'].' - '.$product['TenHang'])?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="purchase-planning">
                <span class="purchase-on-hand">Tồn kho hiện tại <b data-stock>—</b></span>
                <span>Hàng đang chờ nhận <b data-waiting>—</b></span>
                <span class="purchase-suggestion">Gợi ý đặt <b data-suggested>–</b></span>
                <button type="button" class="btn btn-light btn-sm" data-use-suggested hidden>Dùng gợi ý</button>
            </div>
        </div>
        <div class="purchase-fields">
            <label class="purchase-field">Nhu cầu dự kiến
                <input name="NhuCau[]" type="number" min="0" step="1" placeholder="Ví dụ: khách cần 20" required>
            </label>
            <label class="purchase-field">Số lượng đặt
                <input name="SoLuongDat[]" type="number" min="1" step="1" required>
            </label>
            <label class="purchase-field">Đơn giá nhập dự kiến (₫)
                <input type="text" inputmode="decimal" autocomplete="off" maxlength="28" data-price-input required>
                <input name="GiaDuKien[]" type="hidden">
            </label>
            <div class="purchase-line-total"><span>Thành tiền</span><strong data-line-total>0 ₫</strong></div>
            <button type="button" class="btn btn-danger btn-sm" data-remove>Xóa dòng</button>
        </div>

        <p class="purchase-shortage" data-shortage role="status" hidden></p>
        <label class="purchase-field purchase-reason" data-reason hidden>Lý do vẫn đặt khi gợi ý bằng 0
            <input name="LyDoDat[]" maxlength="255" placeholder="Nhập lý do đặt thêm">
        </label>
    </div>
</template>
<?php
$rowsForView = [];
foreach ($postProducts as $index => $productCode) {
    $row = [];
    foreach (['MaHang', 'NhuCau', 'SoLuongDat', 'GiaDuKien', 'LyDoDat'] as $field) {
        $value = $_POST[$field][$index] ?? '';
        $row[$field] = is_string($value) ? $value : '';
    }
    $rowsForView[] = $row;
}
?>
<script type="application/json" id="purchaseData"><?=json_encode(
    ['stock' => $stock, 'waiting' => $waiting, 'rows' => $rowsForView, 'submitted' => $_SERVER['REQUEST_METHOD'] === 'POST'],
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
)?></script>
<link rel="stylesheet" href="assets/css/purchase.css?v=<?=(int)filemtime(__DIR__ . '/../assets/css/purchase.css')?>">
<script src="assets/js/purchase.js?v=<?=(int)filemtime(__DIR__ . '/../assets/js/purchase.js')?>" defer></script>
<?php endif; ?>
