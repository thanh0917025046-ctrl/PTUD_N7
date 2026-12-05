<?php
if (!defined('APP_ENTRY')) exit;
require_once __DIR__ . '/../Model/mBaoCaoTon.php';

$filters = array_map(static fn($key) => is_string($_GET[$key] ?? null) ? $_GET[$key] : '', ['from', 'to', 'warehouse']);
[$from, $to, $warehouse] = $filters;
$warehouses = $rows = [];
$error = $code = '';
$export = isset($_GET['export']);
try {
    $db = (new clsKetnoi())->moketnoi();
    $user = (int)$_SESSION['user_id'];
    requireOwner($db, $user);
    $warehouses = $db->query('SELECT MaKho,TenKho FROM Kho ORDER BY MaKho')->fetch_all(MYSQLI_ASSOC);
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
    if (isset($_GET['view'])) {
        $rows = (new BaoCaoTon($db))->data(...$filters);
        if ($rows) {
            $code = strtoupper(bin2hex(random_bytes(6)));
            $_SESSION['stock_reports'][$code] = ['filters'=>$filters, 'rows'=>$rows, 'user'=>$user, 'expires'=>time()+1800];
            $_SESSION['stock_reports'] = array_slice($_SESSION['stock_reports'], -5, null, true);
        } else {
            $error = 'Không có dữ liệu tồn kho theo điều kiện đã chọn';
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
    <div class="actions"><button class="btn btn-primary">Xem báo cáo</button></div>
</form></div>
<div class="card" id="stock-report">
    <?php if ($code): ?><div class="section-head"><p><?=e($error ? 'Mã báo cáo ' . $code : 'Tạo báo cáo tồn kho thành công. Mã báo cáo ' . $code)?></p>
    <a class="btn btn-primary" href="?<?=e(http_build_query(['page'=>'baocaoton','export'=>$code,'from'=>$from,'to'=>$to,'warehouse'=>$warehouse]))?>">Xuất Excel</a></div>
    <div class="table-wrap"><table><thead><tr><?php foreach (BaoCaoTon::HEADERS as $heading): ?><th><?=e($heading)?></th><?php endforeach; ?></tr></thead>
    <tbody><?php foreach ($rows as $row): ?><tr><?php foreach ($row as $value): ?><td><?=e($value)?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div>
    <?php else: ?><button class="btn btn-light" disabled>Xuất Excel</button><?php endif; ?>
</div>
<script>
const stockFilter = document.getElementById('stock-filter');
stockFilter.addEventListener('input', () => {
    stockFilter.elements.to.min = stockFilter.elements.from.value;
    document.getElementById('stock-report').hidden = true;
});
</script>
