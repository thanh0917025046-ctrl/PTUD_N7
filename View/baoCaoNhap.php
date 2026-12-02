<?php
include_once __DIR__ . '/../Controller/cPhieuNhap.php';
$c = new clsCPhieuNhap();
$filters = $_GET;
$exportFilters = $filters;
unset($exportFilters['page'], $exportFilters['export'], $exportFilters['xem_bao_cao']);
$hasReport = isset($_GET['xem_bao_cao']);
$receipts = $hasReport ? $c->timKiemPhieuNhap($filters) : [];
$suppliers = (new clsMPhieuNhap())->getDanhSachNhaCungCap();
$months = [];
foreach ($c->layDanhSachThangNhap() as $month) $months[$month] = date('m/Y', strtotime($month . '-01'));
$totalValue = 0;
$cancelledCount = 0;
foreach ($receipts as $item) {
    if (strpos((string)($item['TrangThai'] ?? ''), ' h') !== false) $cancelledCount++;
    else $totalValue += (float)($item['TotalAmt'] ?? 0);
}
?>
<div class="report-page">
    <header class="report-heading"><span class="report-kicker">QUAN LY KHO</span><h1>B&#225;o c&#225;o danh s&#225;ch nh&#7853;p kho</h1><p>Theo d&#245;i phi&#7871;u nh&#7853;p theo th&#225;ng v&#224; nh&#224; cung c&#7845;p.</p></header>
    <section class="card report-filter-card">
        <form method="get" class="report-filters">
            <input type="hidden" name="page" value="baocaonhap"><input type="hidden" name="xem_bao_cao" value="1">
            <div class="field"><label>Th&#225;ng</label><select name="Thang"><option value="">T&#7845;t c&#7843; c&#225;c th&#225;ng</option><?php foreach ($months as $key=>$label): ?><option value="<?= e($key) ?>" <?= ($filters['Thang'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label>Nh&#224; cung c&#7845;p</label><select name="MaNCC"><option value="">T&#7845;t c&#7843; nh&#224; cung c&#7845;p</option><?php foreach ($suppliers as $supplier): ?><option value="<?= e($supplier['MaNCC']) ?>" <?= ($filters['MaNCC'] ?? '') === $supplier['MaNCC'] ? 'selected' : '' ?>><?= e($supplier['TenNCC']) ?></option><?php endforeach; ?></select></div>
            <div class="report-actions"><button class="btn btn-primary">Xem b&#225;o c&#225;o</button><a class="btn btn-light" href="index.php?page=baocaonhap">X&#243;a l&#7885;c</a></div>
        </form>
    </section>
    <?php if (!$hasReport): ?>
    <section class="report-placeholder"><span class="report-placeholder-icon">&#9638;</span><h2>Ch&#7885;n b&#7897; l&#7885;c &#273;&#7875; xem b&#225;o c&#225;o</h2><p>Ch&#7885;n th&#225;ng ho&#7863;c nh&#224; cung c&#7845;p, sau &#273;&#243; b&#7845;m <b>Xem b&#225;o c&#225;o</b>.</p></section>
    <?php else: ?>
    <div class="report-toolbar"><strong>K&#7871;t qu&#7843; b&#225;o c&#225;o</strong><div><a class="btn btn-light" href="index.php?page=baocaonhap&amp;export=csv&amp;<?= e(http_build_query($exportFilters)) ?>">Xu&#7845;t Excel/CSV</a><button type="button" class="btn btn-light" onclick="window.print()">In / L&#432;u PDF</button></div></div>
    <section class="report-stats"><article class="report-stat"><span>T&#7893;ng s&#7889; phi&#7871;u nh&#7853;p</span><strong><?= count($receipts) ?></strong></article><article class="report-stat"><span>T&#7893;ng gi&#225; tr&#7883; nh&#7853;p kho</span><strong class="report-blue"><?= number_format($totalValue, 0, ',', '.') ?> &#8363;</strong></article><article class="report-stat"><span>S&#7889; phi&#7871;u b&#7883; h&#7911;y</span><strong class="report-red"><?= $cancelledCount ?></strong></article></section>
    <div class="report-table-title"><h2>Chi ti&#7871;t danh s&#225;ch phi&#7871;u nh&#7853;p kho</h2><span><?= count($receipts) ?> phi&#7871;u</span></div>
    <div class="table-wrap report-table-wrap"><table><thead><tr><th>S&#7889; &#273;&#417;n h&#224;ng (OrderNo)</th><th>Lo&#7841;i &#273;&#417;n</th><th>Ng&#224;y l&#7853;p</th><th>Nh&#224; cung c&#7845;p</th><th class="text-right">T&#7893;ng thanh to&#225;n</th><th>Tr&#7841;ng th&#225;i</th></tr></thead><tbody>
    <?php if (!$receipts): ?><tr><td colspan="6" class="empty-state">Kh&#244;ng c&#243; phi&#7871;u nh&#7853;p ph&#249; h&#7907;p v&#7899;i b&#7897; l&#7885;c.</td></tr><?php else: foreach ($receipts as $item): ?>
    <tr><td><strong class="text-blue"><?= e($item['SoDonNhap']) ?></strong></td><td><span class="report-order-type"><?= e($item['LoaiDon']) ?></span></td><td><?= e($item['NgayLap']) ?></td><td><?= e($item['TenNCC']) ?></td><td class="text-right report-total"><?= number_format((float)$item['TotalAmt'], 0, ',', '.') ?> &#8363;</td><td><span class="badge <?= strpos((string)($item['TrangThai'] ?? ''), ' h') !== false ? 'badge-red' : 'badge-green' ?>"><?= e($item['TrangThai']) ?></span></td></tr>
    <?php endforeach; endif; ?>
    </tbody></table></div>
    <?php endif; ?>
</div>
<style>
.report-heading{margin:0 0 20px}.report-kicker{display:block;color:#64748b;font-size:11px;font-weight:800;letter-spacing:.12em;margin-bottom:8px}.report-heading h1{font-size:24px;color:#0f172a;margin-bottom:6px}.report-heading p{color:#64748b;font-size:13px}.report-filter-card{padding:18px 22px}.report-filters{display:grid;grid-template-columns:minmax(150px,1fr) minmax(220px,1.3fr) auto;gap:16px;align-items:end}.report-actions{display:flex;gap:8px}.report-placeholder{min-height:280px;background:#fff;border:1px dashed #cbd5e1;border-radius:14px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;color:#64748b;padding:30px}.report-placeholder-icon{display:grid;place-items:center;width:58px;height:58px;border-radius:16px;background:#eff6ff;color:#2563eb;font-size:27px;margin-bottom:16px}.report-placeholder h2{font-size:17px;color:#1e293b;margin-bottom:7px}.report-placeholder p{font-size:13px}.report-toolbar{display:flex;align-items:center;justify-content:space-between;margin:22px 0 14px;font-size:14px;color:#334155}.report-toolbar>div{display:flex;gap:8px}.report-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-bottom:24px}.report-stat{border:1px solid #e2e8f0;background:#fff;border-radius:12px;padding:18px;text-align:center;box-shadow:0 2px 8px rgba(15,23,42,.03)}.report-stat span{font-size:10px;letter-spacing:.04em;color:#64748b;text-transform:uppercase;font-weight:800}.report-stat strong{display:block;font-size:24px;color:#0f172a;margin-top:8px}.report-stat .report-blue{color:#2563eb}.report-stat .report-red{color:#dc2626}.report-table-title{display:flex;justify-content:space-between;align-items:center;margin:0 0 10px}.report-table-title h2{font-size:15px;color:#0f172a}.report-table-title span{font-size:12px;color:#64748b}.report-table-wrap table{min-width:760px}.report-table-wrap th{font-size:10px}.report-table-wrap td{padding:13px 12px}.report-order-type{display:inline-block;background:#f1f5f9;border-radius:999px;padding:4px 9px;font-size:10px;font-weight:800;color:#475569}.report-total{font-weight:800;color:#0f172a}@media(max-width:850px){.report-filters{grid-template-columns:1fr}.report-actions{flex-wrap:wrap}.report-stats{grid-template-columns:1fr}}@media print{.sidebar,.topbar,.report-filter-card,.report-toolbar .btn{display:none!important}.main{margin:0!important;width:100%!important}.content{padding:0!important}.report-stat{box-shadow:none}}
</style>
