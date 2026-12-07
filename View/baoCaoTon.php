<?php
if (!defined('APP_ENTRY')) exit;
require_once __DIR__ . '/../Model/mBaoCaoTon.php';

$filters = array_map(static fn($key) => is_string($_GET[$key] ?? null) ? $_GET[$key] : '', ['from', 'to', 'warehouse']);
[$from, $to, $warehouse] = $filters;
$warehouses = $rows = [];
$error = $code = '';
$export = isset($_GET['export']);
$reportShown = false;
$detailSummary = null;
$detailRows = [];
$detailCloseUrl = '';
$detailReportUrl = '';
try {
    $db = (new clsKetnoi())->moketnoi();
    $user = (int)$_SESSION['user_id'];
    requireStockReportAccess($db, $user);
    $warehouses = $db->query('SELECT MaKho,TenKho FROM Kho ORDER BY MaKho')->fetch_all(MYSQLI_ASSOC);
    if (!$export && !isset($_GET['view'])) {
        $startDate = (string)$db->query('SELECT NgayKhoiTao FROM MocTonKho')->fetch_column();
        $filters = [$startDate, max($startDate, date('Y-m-d')), $warehouse];
        [$from, $to, $warehouse] = $filters;
    }
    if ($export) {
        $code = (string)$_GET['export'];
        $snapshot = $_SESSION['stock_reports'][$code] ?? null;
        if (!$snapshot || $snapshot['user'] !== $user || $snapshot['filters'] !== $filters || $snapshot['expires'] < time()) {
            $code = '';
            throw new DomainException('Báo cáo không còn hiệu lực. Vui lòng xem lại trước khi xuất');
        }
        $rows = $snapshot['rows'];
        $file = BaoCaoTon::excel($snapshot, $code);
        setFlash('success', 'Xuất báo cáo thành công');
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="bao-cao-ton-kho-' . $code . '.xlsx"');
        header('Content-Length: ' . strlen($file));
        ob_clean();
        echo $file;
        exit;
    }
    if (!$export) {
        $reportShown = true;
        $rows = (new BaoCaoTon($db))->data(...$filters);
        if ($rows) {
            $code = strtoupper(bin2hex(random_bytes(6)));
            $_SESSION['stock_reports'][$code] = ['filters'=>$filters, 'rows'=>$rows, 'user'=>$user, 'expires'=>time()+1800];
            $_SESSION['stock_reports'] = array_slice($_SESSION['stock_reports'], -5, null, true);
        } else {
            $error = 'Không có dữ liệu tồn kho theo điều kiện đã chọn';
        }
        $detailProduct = is_string($_GET['detail_product'] ?? null) ? trim($_GET['detail_product']) : '';
        $detailWarehouse = is_string($_GET['detail_warehouse'] ?? null) ? trim($_GET['detail_warehouse']) : '';
        if ($code && $detailProduct !== '' && $detailWarehouse !== '') {
            foreach ($rows as $row) {
                if ($row[0] === $detailProduct && $row[8] === $detailWarehouse) {
                    $detailSummary = array_slice($row, 0, count(BaoCaoTon::HEADERS));
                    $detailRows = (new BaoCaoTon($db))->movementDetails($from, $to, $detailWarehouse, $detailProduct);
                    $detailReportUrl = 'index.php?' . http_build_query(['page'=>'baocaonhap','xem_bao_cao'=>1,'MaHang'=>$detailProduct,'MaKho'=>$detailWarehouse,'TuNgay'=>$from,'DenNgay'=>$to]);
                    break;
                }
            }
            $detailCloseUrl = '?' . http_build_query(['page'=>'baocaoton','view'=>1,'from'=>$from,'to'=>$to,'warehouse'=>$warehouse]);
        }
    }
} catch (Throwable $failure) {
    $error = $failure instanceof DomainException ? $failure->getMessage() : ($export
        ? 'Xuất báo cáo thất bại. Vui lòng thử lại' : 'Không thể tạo báo cáo tồn kho. Vui lòng thử lại');
    if ($error === 'Bạn không có quyền thực hiện chức năng này') http_response_code(403);
}
?>
<?php if ($error): ?><div class="alert alert-error"><?=e($error)?></div><?php endif; ?>
<div class="card"><form method="get" class="form-grid" id="stock-filter">
    <input type="hidden" name="page" value="baocaoton"><input type="hidden" name="view" value="1">
    <label class="field">Từ ngày<input type="date" name="from" value="<?=e($from)?>" required></label>
    <label class="field">Đến ngày<input type="date" name="to" value="<?=e($to)?>" required></label>
    <label class="field">Kho<select name="warehouse"><option value="">Tất cả kho</option>
        <?php foreach ($warehouses as $item): ?><option value="<?=e($item['MaKho'])?>" <?=$warehouse === $item['MaKho'] ? 'selected' : ''?>><?=e($item['TenKho'])?></option><?php endforeach; ?>
    </select></label>
    <div class="actions"><button class="btn btn-primary">Xem báo cáo</button><a class="btn btn-light" href="?page=baocaoton">Xóa bộ lọc</a></div>
</form></div>
<div class="card" id="stock-report">
    <?php if ($reportShown && $code): ?><div class="section-head"><p><?=e('Báo cáo tồn kho. Mã báo cáo ' . $code)?></p>
    <a class="btn btn-primary" href="?<?=e(http_build_query(['page'=>'baocaoton','export'=>$code,'from'=>$from,'to'=>$to,'warehouse'=>$warehouse]))?>">Xuất Excel</a></div>
    <div class="table-wrap"><table><thead><tr><?php foreach (BaoCaoTon::HEADERS as $heading): ?><th><?=e($heading)?></th><?php endforeach; ?><th>Chi tiết</th></tr></thead>
    <tbody><?php foreach ($rows as $row): ?><tr><?php foreach (array_slice($row, 0, count(BaoCaoTon::HEADERS)) as $value): ?><td><?=e($value)?></td><?php endforeach; ?><td><a class="btn btn-light btn-sm" href="?<?=e(http_build_query(['page'=>'baocaoton','view'=>1,'from'=>$from,'to'=>$to,'warehouse'=>$warehouse,'detail_product'=>$row[0],'detail_warehouse'=>$row[8]]))?>">Xem chi tiết</a></td></tr><?php endforeach; ?></tbody></table></div>
    <?php elseif ($reportShown): ?><p><?=e($error ?: 'Không có dữ liệu tồn kho theo điều kiện đã chọn')?></p>
    <?php else: ?><button class="btn btn-light" disabled>Xuất Excel</button><?php endif; ?>
</div>
<?php if ($detailSummary !== null): ?>
<div class="modal-backdrop show" id="stock-movement-modal" role="presentation">
    <section class="modal" role="dialog" aria-modal="true" aria-labelledby="stock-movement-title" style="width:min(760px,100%);max-height:85vh;overflow:auto">
        <div class="modal-head"><div><h2 id="stock-movement-title">Lịch sử nhập xuất</h2><p><?=e($detailSummary[0] . ' - ' . $detailSummary[1] . ' / ' . $detailSummary[2])?></p></div>
            <a class="modal-close" href="<?=e($detailCloseUrl)?>" aria-label="Đóng">×</a></div>
        <p class="text-muted">Các ngày phát sinh trong khoảng <?=e($from)?> đến <?=e($to)?>.</p>
        <?php if ($detailRows): ?><div class="table-wrap"><table><thead><tr><th>Ngày</th><th>Loại giao dịch</th><th class="text-right">Số lượng</th></tr></thead>
            <tbody><?php foreach ($detailRows as $movement): ?><tr><td><?=e(date('d/m/Y', strtotime($movement['NgayGhiNhan'])))?></td><td><span class="badge <?=$movement['Loai']==='Nhập'?'badge-green':'badge-orange'?>"><?=e($movement['Loai'])?></span></td><td class="text-right"><?=e(number_format((float)$movement['SoLuong'], 2, ',', '.'))?></td></tr><?php endforeach; ?></tbody></table></div>
        <?php else: ?><div class="alert alert-info">Không có phát sinh nhập hoặc xuất trong khoảng ngày đã chọn.</div><?php endif; ?>
        <?php if ($detailReportUrl !== ''): ?><div style="display:flex;justify-content:flex-end;margin-top:16px"><a class="btn btn-primary" href="<?=e($detailReportUrl)?>">Xem phiếu nhập liên quan</a></div><?php endif; ?>
    </section>
</div>
<?php endif; ?>
<script>
const stockFilter = document.getElementById('stock-filter');
stockFilter.addEventListener('input', () => {
    stockFilter.elements.to.min = stockFilter.elements.from.value;
});
</script>
