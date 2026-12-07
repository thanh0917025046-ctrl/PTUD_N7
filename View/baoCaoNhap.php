<?php
include_once __DIR__ . '/../Controller/cPhieuNhap.php';
$c = new clsCPhieuNhap();
$filters = $_GET;
$exportFilters = $filters;
unset($exportFilters['page'], $exportFilters['export'], $exportFilters['xem_bao_cao']);
$hasReport = true;
$receiptModel = new clsMPhieuNhap();
$dateFilterError = $receiptModel->validateDateFilters($filters);
$receipts = $hasReport && $dateFilterError === '' ? $c->timKiemPhieuNhap($filters) : [];
$suppliers = $receiptModel->getDanhSachNhaCungCap();
$products = $receiptModel->getMatHangBaoCaoNhap();
$warehouses = $receiptModel->getKhoBaoCaoNhap();
$months = [];
foreach ($c->layDanhSachThangNhap() as $month) $months[$month] = date('m/Y', strtotime($month . '-01'));
$totalValue = 0;
$cancelledCount = 0;
$selectedMonth = preg_match('/^\d{4}-\d{2}$/', (string)($filters['Thang'] ?? '')) ? $filters['Thang'] : '';
$trend = [];
if ($selectedMonth !== '') {
    $daysInMonth = (int)date('t', strtotime($selectedMonth . '-01'));
    for ($day = 1; $day <= $daysInMonth; $day++) {
        $period = $selectedMonth . '-' . str_pad((string)$day, 2, '0', STR_PAD_LEFT);
        $trend[$period] = ['count'=>0, 'cancelled'=>0, 'value'=>0.0];
    }
}
foreach ($receipts as $item) {
    $status = trim((string)($item['TrangThai'] ?? 'Không rõ')) ?: 'Không rõ';
    $cancelled = bin2hex($status) === 'c490c3a32068e1bbb779';
    if ($cancelled) $cancelledCount++;
    else $totalValue += (float)($item['TotalAmt'] ?? 0);
    $date = (string)($item['NgayLap'] ?? '');
    $period = $selectedMonth !== '' ? substr($date, 0, 10) : substr($date, 0, 7);
    if (!preg_match($selectedMonth !== '' ? '/^\d{4}-\d{2}-\d{2}$/' : '/^\d{4}-\d{2}$/', $period)) continue;
    if (!isset($trend[$period])) $trend[$period] = ['count'=>0, 'cancelled'=>0, 'value'=>0.0];
    if ($cancelled) {
        $trend[$period]['cancelled']++;
    } else {
        $trend[$period]['count']++;
        $trend[$period]['value'] += (float)($item['TotalAmt'] ?? 0);
    }
}
ksort($trend);
if ($selectedMonth === '' && $trend) {
    $firstMonth = new DateTimeImmutable(array_key_first($trend) . '-01');
    $lastMonth = new DateTimeImmutable(array_key_last($trend) . '-01');
    $completeTrend = [];
    for ($cursor = $firstMonth; $cursor <= $lastMonth; $cursor = $cursor->modify('+1 month')) {
        $period = $cursor->format('Y-m');
        $completeTrend[$period] = $trend[$period] ?? ['count'=>0, 'cancelled'=>0, 'value'=>0.0];
    }
    $trend = $completeTrend;
}
$trendTotal = array_sum(array_column($trend, 'count'));
$trendValues = array_column($trend, 'value');
$trendCounts = array_column($trend, 'count');
$trendMaxValue = $trendValues ? max(1.0, max($trendValues)) : 1.0;
$trendCancelled = array_column($trend, 'cancelled');
$trendCancelledTotal = array_sum($trendCancelled);
$trendChartTotal = $trendTotal + $trendCancelledTotal;
$trendMaxCount = max(1, $trendCounts ? max($trendCounts) : 0, $trendCancelled ? max($trendCancelled) : 0);
$plotLeft = 82; $plotRight = 838; $plotTop = 32; $plotBottom = 296;
$plotWidth = $plotRight - $plotLeft; $plotHeight = $plotBottom - $plotTop;
$valuePoints = []; $countPoints = []; $cancelledPoints = []; $trendPeriods = array_keys($trend); $pointCount = count($trendPeriods);
foreach ($trendPeriods as $index => $period) {
    $x = $pointCount > 1 ? $plotLeft + $plotWidth * $index / ($pointCount - 1) : $plotLeft + $plotWidth / 2;
    $valueY = $plotBottom - $plotHeight * $trend[$period]['value'] / $trendMaxValue;
    $countY = $plotBottom - $plotHeight * $trend[$period]['count'] / $trendMaxCount;
    $cancelledY = $plotBottom - $plotHeight * $trend[$period]['cancelled'] / $trendMaxCount;
    $valuePoints[] = ['x'=>$x, 'y'=>$valueY, 'period'=>$period, 'value'=>$trend[$period]['value']];
    $countPoints[] = ['x'=>$x, 'y'=>$countY, 'period'=>$period, 'value'=>$trend[$period]['count']];
    $cancelledPoints[] = ['x'=>$x, 'y'=>$cancelledY, 'period'=>$period, 'value'=>$trend[$period]['cancelled']];
}
$valueLine = implode(' ', array_map(static fn($p) => number_format($p['x'], 2, '.', '').','.number_format($p['y'], 2, '.', ''), $valuePoints));
$countLine = implode(' ', array_map(static fn($p) => number_format($p['x'], 2, '.', '').','.number_format($p['y'], 2, '.', ''), $countPoints));
$cancelledLine = implode(' ', array_map(static fn($p) => number_format($p['x'], 2, '.', '').','.number_format($p['y'], 2, '.', ''), $cancelledPoints));
$xLabelStep = max(1, (int)ceil(max(1, $pointCount - 1) / 8));
?>
<div class="report-page">
    <header class="report-heading"><span class="report-kicker">QUAN LY KHO</span><h1>B&#225;o c&#225;o danh s&#225;ch nh&#7853;p kho</h1><p>Danh s&#225;ch t&#7921; hi&#7875;n th&#7883;; c&#243; th&#7875; l&#7885;c theo th&#7901;i gian, nh&#224; cung c&#7845;p, m&#7863;t h&#224;ng v&#224; kho nh&#7853;n.</p></header>
    <section class="card report-filter-card">
        <form method="get" class="report-filters">
            <input type="hidden" name="page" value="baocaonhap"><input type="hidden" name="xem_bao_cao" value="1">
            <div class="field"><label>Th&#225;ng</label><select name="Thang"><option value="">T&#7845;t c&#7843; c&#225;c th&#225;ng</option><?php foreach ($months as $key=>$label): ?><option value="<?= e($key) ?>" <?= ($filters['Thang'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label>Nh&#224; cung c&#7845;p</label><select name="MaNCC"><option value="">T&#7845;t c&#7843; nh&#224; cung c&#7845;p</option><?php foreach ($suppliers as $supplier): ?><option value="<?= e($supplier['MaNCC']) ?>" <?= ($filters['MaNCC'] ?? '') === $supplier['MaNCC'] ? 'selected' : '' ?>><?= e($supplier['TenNCC']) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label>M&#7863;t h&#224;ng</label><select name="MaHang"><option value="">T&#7845;t c&#7843; m&#7863;t h&#224;ng</option><?php foreach ($products as $product): ?><option value="<?= e($product['MaHang']) ?>" <?= ($filters['MaHang'] ?? '') === $product['MaHang'] ? 'selected' : '' ?>><?= e($product['MaHang'] . ' - ' . $product['TenHang']) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label>Kho nh&#7853;n</label><select name="MaKho"><option value="">T&#7845;t c&#7843; kho</option><?php foreach ($warehouses as $item): ?><option value="<?= e($item['MaKho']) ?>" <?= ($filters['MaKho'] ?? '') === $item['MaKho'] ? 'selected' : '' ?>><?= e($item['TenKho']) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label>T&#7915; ng&#224;y</label><input type="date" name="TuNgay" max="<?= e(date('Y-m-d')) ?>" value="<?= e($filters['TuNgay'] ?? '') ?>"></div>
            <div class="field"><label>&#272;&#7871;n ng&#224;y</label><input type="date" name="DenNgay" max="<?= e(date('Y-m-d')) ?>" value="<?= e($filters['DenNgay'] ?? '') ?>"></div>
            <div class="report-actions"><button class="btn btn-primary">Xem b&#225;o c&#225;o</button><a class="btn btn-light" href="index.php?page=baocaonhap">X&#243;a l&#7885;c</a></div>
        </form>
    </section>
    <?php if ($dateFilterError !== ''): ?><div class="alert alert-error"><?= e($dateFilterError) ?></div><?php endif; ?>
    <?php if (!$hasReport): ?>
    <section class="report-placeholder"><span class="report-placeholder-icon">&#9638;</span><h2>Ch&#7885;n b&#7897; l&#7885;c &#273;&#7875; xem b&#225;o c&#225;o</h2><p>Ch&#7885;n th&#225;ng ho&#7863;c nh&#224; cung c&#7845;p, sau &#273;&#243; b&#7845;m <b>Xem b&#225;o c&#225;o</b>.</p></section>
    <?php else: ?>
    <div class="report-toolbar"><strong>K&#7871;t qu&#7843; b&#225;o c&#225;o</strong><div><a class="btn btn-primary" href="index.php?page=baocaonhap&amp;export=xlsx&amp;<?= e(http_build_query($exportFilters)) ?>">Xu&#7845;t file b&#225;o c&#225;o Excel (.xlsx)</a></div></div>
    <section class="report-stats"><article class="report-stat"><span>T&#7893;ng s&#7889; phi&#7871;u nh&#7853;p</span><strong><?= count($receipts) ?></strong></article><article class="report-stat"><span>T&#7893;ng gi&#225; tr&#7883; nh&#7853;p kho</span><strong class="report-blue"><?= number_format($totalValue, 0, ',', '.') ?> &#8363;</strong></article><article class="report-stat"><span>S&#7889; phi&#7871;u b&#7883; h&#7911;y</span><strong class="report-red"><?= $cancelledCount ?></strong></article></section>
    <section class="report-chart-card">
        <div class="report-chart-heading"><div><h2>Phi&#7871;u nh&#7853;p, phi&#7871;u h&#7911;y v&#224; gi&#225; tr&#7883; theo th&#7901;i gian</h2><p><?= $selectedMonth !== '' ? 'Theo ng&#224;y trong th&#225;ng &#273;ang ch&#7885;n.' : 'Theo th&#225;ng, tr&#234;n c&#225;c phi&#7871;u &#273;ang ph&#249; h&#7907;p v&#7899;i b&#7897; l&#7885;c.' ?></p></div><span><?= $trendTotal ?> h&#7907;p l&#7879; / <?= $trendCancelledTotal ?> h&#7911;y</span></div>
        <?php if (!$trendChartTotal): ?>
            <div class="report-chart-empty">Kh&#244;ng c&#243; d&#7919; li&#7879;u &#273;&#7875; v&#7869; bi&#7875;u &#273;&#7891;.</div>
        <?php else: ?>
            <div class="report-line-legend"><span><i class="report-line-dot value-dot"></i>Gi&#225; tr&#7883; nh&#7853;p (tr&#7909;c tr&#225;i)</span><span><i class="report-line-dot count-dot"></i>S&#7889; phi&#7871;u h&#7907;p l&#7879; (tr&#7909;c ph&#7843;i)</span><span><i class="report-line-dot cancelled-dot"></i>S&#7889; phi&#7871;u h&#7911;y (tr&#7909;c ph&#7843;i)</span></div>
            <div class="report-line-scroll"><svg class="report-line-chart" viewBox="0 0 920 360" role="img" aria-label="Bi&#7875;u &#273;&#7891; phi&#7871;u h&#7907;p l&#7879;, phi&#7871;u h&#7911;y v&#224; gi&#225; tr&#7883; nh&#7853;p theo th&#7901;i gian">
                    <title>Phi&#7871;u h&#7907;p l&#7879;, phi&#7871;u h&#7911;y v&#224; gi&#225; tr&#7883; nh&#7853;p theo th&#7901;i gian</title>
                    <text class="line-axis-title" x="<?= $plotLeft ?>" y="18">Gi&#225; tr&#7883; (tri&#7879;u &#273;)</text><text class="line-axis-title" x="<?= $plotRight ?>" y="18" text-anchor="end">S&#7889; phi&#7871;u</text>
                    <?php for ($tick = 0; $tick <= 4; $tick++): $ratio = $tick / 4; $y = $plotBottom - $plotHeight * $ratio; ?>
                        <line class="line-grid" x1="<?= $plotLeft ?>" y1="<?= number_format($y, 2, '.', '') ?>" x2="<?= $plotRight ?>" y2="<?= number_format($y, 2, '.', '') ?>" />
                        <text class="line-tick" x="<?= $plotLeft - 12 ?>" y="<?= number_format($y + 4, 2, '.', '') ?>" text-anchor="end"><?= number_format($trendMaxValue * $ratio / 1000000, 1, ',', '.') ?></text>
                        <text class="line-tick" x="<?= $plotRight + 12 ?>" y="<?= number_format($y + 4, 2, '.', '') ?>"><?= (int)round($trendMaxCount * $ratio) ?></text>
                    <?php endfor; ?>
                    <line class="line-axis" x1="<?= $plotLeft ?>" y1="<?= $plotTop ?>" x2="<?= $plotLeft ?>" y2="<?= $plotBottom ?>" /><line class="line-axis" x1="<?= $plotRight ?>" y1="<?= $plotTop ?>" x2="<?= $plotRight ?>" y2="<?= $plotBottom ?>" /><line class="line-axis" x1="<?= $plotLeft ?>" y1="<?= $plotBottom ?>" x2="<?= $plotRight ?>" y2="<?= $plotBottom ?>" />
                    <?php if (count($valuePoints) > 1): ?><polyline class="value-line" points="<?= e($valueLine) ?>" /><polyline class="count-line" points="<?= e($countLine) ?>" /><polyline class="cancelled-line" points="<?= e($cancelledLine) ?>" /><?php endif; ?>
                    <?php foreach ($valuePoints as $i => $point): $label = $selectedMonth !== '' ? date('d/m', strtotime($point['period'])) : date('m/Y', strtotime($point['period'].'-01')); if ($i % $xLabelStep === 0 || $i === $pointCount - 1): ?>
                        <text class="line-x-label" x="<?= number_format($point['x'], 2, '.', '') ?>" y="<?= $plotBottom + 24 ?>" text-anchor="middle"><?= e($label) ?></text>
                    <?php endif; ?>
                    <circle class="value-point" cx="<?= number_format($point['x'], 2, '.', '') ?>" cy="<?= number_format($point['y'], 2, '.', '') ?>" r="4"><title><?= e($label) ?>: <?= number_format($point['value'], 0, ',', '.') ?> &#8363;</title></circle>
                    <?php $countPoint = $countPoints[$i]; ?><circle class="count-point" cx="<?= number_format($countPoint['x'], 2, '.', '') ?>" cy="<?= number_format($countPoint['y'], 2, '.', '') ?>" r="4"><title><?= e($label) ?>: <?= (int)$countPoint['value'] ?> phi&#7871;u</title></circle>
                    <?php $cancelledPoint = $cancelledPoints[$i]; ?><circle class="cancelled-point" cx="<?= number_format($cancelledPoint['x'], 2, '.', '') ?>" cy="<?= number_format($cancelledPoint['y'], 2, '.', '') ?>" r="4"><title><?= e($label) ?>: <?= (int)$cancelledPoint['value'] ?> phi&#7871;u h&#7911;y</title></circle>
                    <?php endforeach; ?>
                </svg>
            </div>
        <?php endif; ?>
    </section>
    <div class="report-table-title"><h2>Chi ti&#7871;t danh s&#225;ch phi&#7871;u nh&#7853;p kho</h2><span><?= count($receipts) ?> phi&#7871;u</span></div>
    <div class="table-wrap report-table-wrap"><table><thead><tr><th>S&#7889; &#273;&#417;n h&#224;ng (OrderNo)</th><th>Lo&#7841;i &#273;&#417;n</th><th>Ng&#224;y l&#7853;p</th><th>Nh&#224; cung c&#7845;p</th><th class="text-right">T&#7893;ng thanh to&#225;n</th><th>Tr&#7841;ng th&#225;i</th><th>Chi ti&#7871;t</th></tr></thead><tbody>
    <?php if (!$receipts): ?><tr><td colspan="7" class="empty-state">Kh&#244;ng c&#243; phi&#7871;u nh&#7853;p ph&#249; h&#7907;p v&#7899;i b&#7897; l&#7885;c.</td></tr><?php else: foreach ($receipts as $item): ?>
    <tr><td><strong class="text-blue"><?= e($item['SoDonNhap']) ?></strong></td><td><span class="report-order-type"><?= e($item['LoaiDon']) ?></span></td><td><?= e($item['NgayLap']) ?></td><td><?= e($item['TenNCC']) ?></td><td class="text-right report-total"><?= number_format((float)$item['TotalAmt'], 0, ',', '.') ?> &#8363;</td><td><span class="badge <?= bin2hex((string)($item['TrangThai'] ?? '')) === 'c490c3a32068e1bbb779' ? 'badge-red' : 'badge-green' ?>"><?= e($item['TrangThai']) ?></span></td><td><button type="button" class="btn btn-light btn-sm" onclick="showReceiptDetails('<?= e($item['MaPhieuNhap']) ?>')">Xem chi ti&#7871;t</button></td></tr>
    <?php endforeach; endif; ?>
    </tbody></table></div>
    <?php endif; ?>
</div>
<div class="modal-backdrop" id="receiptDetailModal" role="dialog" aria-modal="true" aria-labelledby="receiptDetailTitle">
    <section class="modal modal-wide report-detail-modal"><div class="report-detail-head"><div><span>CHI TI&#7870;T PHI&#7870;U NH&#7852;P</span><h2 id="receiptDetailTitle"></h2></div><button class="btn btn-light btn-sm" type="button" onclick="closeReceiptDetails()">&#272;&#243;ng</button></div><div id="receiptDetailBody"></div></section>
</div>
<script>
const REPORT_RECEIPTS=<?= json_encode($receipts, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>;
function receiptHtml(value){return String(value??'').replace(/[&<>"']/g,ch=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]))}
function showReceiptDetails(code){
 const receipt=REPORT_RECEIPTS.find(row=>String(row.MaPhieuNhap)===String(code));if(!receipt)return;
 document.getElementById('receiptDetailTitle').textContent=receipt.MaPhieuNhap||'';
 const rows=(receipt.chiTiet||[]).map((item,index)=>`<tr><td>${index+1}</td><td>${receiptHtml(item.MaHang)}</td><td>${receiptHtml(item.TenHang)}</td><td class="text-right">${Number(item.SoLuongNhap||0).toLocaleString('vi-VN')}</td><td class="text-right">${Number(item.SlProm||0).toLocaleString('vi-VN')}</td><td class="text-right">${Number(item.GiaNhap||0).toLocaleString('vi-VN')} ₫</td><td class="text-right">${Number(item.ThanhTien||0).toLocaleString('vi-VN')} ₫</td></tr>`).join('');
 document.getElementById('receiptDetailBody').innerHTML=`<div class="report-detail-meta"><div><small>Số đơn nhập</small><b>${receiptHtml(receipt.SoDonNhap)}</b></div><div><small>Ngày lập</small><b>${receiptHtml(receipt.NgayLap)}</b></div><div><small>Nhà cung cấp</small><b>${receiptHtml(receipt.TenNCC)}</b></div><div><small>Kho nhận</small><b>${receiptHtml((receipt.MaKho||'')+' - '+(receipt.TenKho||''))}</b></div><div><small>Loại đơn</small><b>${receiptHtml(receipt.LoaiDon)}</b></div><div><small>Trạng thái</small><b>${receiptHtml(receipt.TrangThai)}</b></div></div><div class="table-wrap report-detail-table"><table><thead><tr><th>STT</th><th>Mã hàng</th><th>Tên hàng</th><th class="text-right">SL nhập</th><th class="text-right">SL tặng</th><th class="text-right">Đơn giá</th><th class="text-right">Thành tiền</th></tr></thead><tbody>${rows||'<tr><td colspan="7" class="empty-state">Phiếu chưa có chi tiết mặt hàng.</td></tr>'}</tbody></table></div><div class="report-detail-total">Tổng thanh toán <strong>${Number(receipt.TotalAmt||0).toLocaleString('vi-VN')} ₫</strong></div>`;
 document.getElementById('receiptDetailModal').classList.add('show');document.body.classList.add('modal-open');document.body.style.overflow='hidden';
}
function closeReceiptDetails(){document.getElementById('receiptDetailModal').classList.remove('show');document.body.classList.remove('modal-open');document.body.style.overflow=''}
document.getElementById('receiptDetailModal').addEventListener('click',event=>{if(event.target.id==='receiptDetailModal')closeReceiptDetails()});document.addEventListener('keydown',event=>{if(event.key==='Escape')closeReceiptDetails()});
const receiptFrom=document.querySelector('input[name="TuNgay"]'),receiptTo=document.querySelector('input[name="DenNgay"]');
if(receiptFrom&&receiptTo){const today=<?= json_encode(date('Y-m-d')) ?>;const syncReceiptDateLimits=()=>{receiptFrom.max=receiptTo.value||today;receiptTo.min=receiptFrom.value||'';receiptTo.max=today};receiptFrom.addEventListener('change',syncReceiptDateLimits);receiptTo.addEventListener('change',syncReceiptDateLimits);syncReceiptDateLimits()}
</script>
<style>
.report-heading{margin:0 0 20px}.report-kicker{display:block;color:#64748b;font-size:11px;font-weight:800;letter-spacing:.12em;margin-bottom:8px}.report-heading h1{font-size:24px;color:#0f172a;margin-bottom:6px}.report-heading p{color:#64748b;font-size:13px}.report-filter-card{padding:18px 22px}.report-filters{display:grid;grid-template-columns:minmax(150px,1fr) minmax(220px,1.3fr) auto;gap:16px;align-items:end}.report-actions{display:flex;gap:8px}.report-placeholder{min-height:280px;background:#fff;border:1px dashed #cbd5e1;border-radius:14px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;color:#64748b;padding:30px}.report-placeholder-icon{display:grid;place-items:center;width:58px;height:58px;border-radius:16px;background:#eff6ff;color:#2563eb;font-size:27px;margin-bottom:16px}.report-placeholder h2{font-size:17px;color:#1e293b;margin-bottom:7px}.report-placeholder p{font-size:13px}.report-toolbar{display:flex;align-items:center;justify-content:space-between;margin:22px 0 14px;font-size:14px;color:#334155}.report-toolbar>div{display:flex;gap:8px}.report-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-bottom:24px}.report-stat{border:1px solid #e2e8f0;background:#fff;border-radius:12px;padding:18px;text-align:center;box-shadow:0 2px 8px rgba(15,23,42,.03)}.report-stat span{font-size:10px;letter-spacing:.04em;color:#64748b;text-transform:uppercase;font-weight:800}.report-stat strong{display:block;font-size:24px;color:#0f172a;margin-top:8px}.report-stat .report-blue{color:#2563eb}.report-stat .report-red{color:#dc2626}.report-chart-card{border:1px solid #e2e8f0;background:#fff;border-radius:12px;padding:20px 22px;margin:0 0 24px;box-shadow:0 2px 8px rgba(15,23,42,.03)}.report-chart-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:15px}.report-chart-heading h2{font-size:15px;color:#0f172a;margin:0 0 5px}.report-chart-heading p,.report-chart-heading>span{font-size:12px;color:#64748b}.report-chart-layout{display:flex;align-items:center;justify-content:center;gap:clamp(24px,8vw,100px);padding:8px 0}.report-pie{width:min(260px,45vw);height:auto;filter:drop-shadow(0 3px 8px rgba(15,23,42,.12))}.report-chart-legend{list-style:none;display:flex;flex-direction:column;gap:12px;min-width:min(280px,100%)}.report-chart-legend li,.report-legend-label{display:flex;align-items:center}.report-chart-legend li{justify-content:space-between;gap:20px;border-bottom:1px solid #f1f5f9;padding-bottom:9px;color:#334155;font-size:13px}.report-chart-legend li:last-child{border-bottom:0}.report-legend-label{gap:9px}.report-legend-label i{width:12px;height:12px;border-radius:3px;display:inline-block;flex:0 0 auto}.report-chart-legend strong{white-space:nowrap}.report-chart-legend small{font-weight:500;color:#64748b}.report-chart-empty{padding:35px 10px;text-align:center;color:#64748b;background:#f8fafc;border-radius:9px}.report-table-title{display:flex;justify-content:space-between;align-items:center;margin:0 0 10px}.report-table-title h2{font-size:15px;color:#0f172a}.report-table-title span{font-size:12px;color:#64748b}.report-table-wrap table{min-width:760px}.report-table-wrap th{font-size:10px}.report-table-wrap td{padding:13px 12px}.report-order-type{display:inline-block;background:#f1f5f9;border-radius:999px;padding:4px 9px;font-size:10px;font-weight:800;color:#475569}.report-total{font-weight:800;color:#0f172a}@media(max-width:850px){.report-filters{grid-template-columns:1fr}.report-actions{flex-wrap:wrap}.report-stats{grid-template-columns:1fr}}@media(max-width:600px){.report-chart-layout{flex-direction:column;gap:20px}.report-pie{width:min(240px,70vw)}.report-chart-legend{width:100%}}@media print{.sidebar,.topbar,.report-filter-card,.report-toolbar .btn{display:none!important}.main{margin:0!important;width:100%!important}.content{padding:0!important}.report-stat,.report-chart-card{box-shadow:none;break-inside:avoid}}
</style>
<style>
.report-line-legend{display:flex;justify-content:center;gap:24px;flex-wrap:wrap;color:#475569;font-size:12px;margin:0 0 8px}.report-line-legend span{display:flex;align-items:center;gap:7px}.report-line-dot{width:10px;height:10px;border-radius:50%;display:inline-block}.value-dot{background:#2563eb}.count-dot{background:#f97316}.cancelled-dot{background:#dc2626}.report-line-scroll{width:100%;overflow-x:auto}.report-line-chart{display:block;width:100%;min-width:650px;height:auto}.line-grid{stroke:#e8edf4;stroke-width:1}.line-axis{stroke:#94a3b8;stroke-width:1.2}.line-axis-title,.line-tick,.line-x-label{font-family:Inter,"Segoe UI",Arial,sans-serif;fill:#64748b}.line-axis-title{font-size:11px;font-weight:700}.line-tick,.line-x-label{font-size:10px}.value-line,.count-line,.cancelled-line{fill:none;stroke-width:3;stroke-linecap:round;stroke-linejoin:round}.value-line{stroke:#2563eb}.count-line{stroke:#f97316}.cancelled-line{stroke:#dc2626;stroke-dasharray:7 5}.value-point{fill:#2563eb;stroke:#fff;stroke-width:2}.count-point{fill:#f97316;stroke:#fff;stroke-width:2}.cancelled-point{fill:#dc2626;stroke:#fff;stroke-width:2}.report-detail-modal{width:min(1050px,100%)}.report-detail-head{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:18px}.report-detail-head span{font-size:10px;font-weight:800;letter-spacing:.1em;color:#64748b}.report-detail-head h2{font-size:20px;color:#0f172a;margin-top:4px}.report-detail-table table{min-width:750px}.report-detail-total{display:flex;justify-content:flex-end;align-items:center;gap:24px;padding:14px 4px 0;color:#475569}.report-detail-total strong{font-size:18px;color:#1d4ed8}@media(max-width:600px){.report-line-legend{gap:12px;justify-content:flex-start}.report-line-chart{min-width:620px}.report-detail-modal{padding:16px}}
</style>
