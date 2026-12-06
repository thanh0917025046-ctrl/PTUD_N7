<?php
if (!defined('APP_ENTRY')) {
    http_response_code(403);
    exit;
}

include_once __DIR__ . '/../Controller/cDieuChuyen.php';

$c = new clsCDieuChuyen();
$filters = $_GET;
$exportFilters = $filters;
unset($exportFilters['page'], $exportFilters['export'], $exportFilters['xem_bao_cao']);

$hasReport = isset($_GET['xem_bao_cao']);
$kieuKy = trim((string)($filters['KieuKy'] ?? 'month'));
if (!in_array($kieuKy, ['month', 'quarter', 'year', 'range'], true)) {
    $kieuKy = 'month';
}

$warehouses = [];
$categories = [];
$months = [];
$report = null;
$reportError = '';

try {
    $warehouses = $c->layKho();
    $categories = $c->layDanhMuc();
    foreach ($c->layDanhSachThang() as $m) {
        $months[$m] = date('m/Y', strtotime($m . '-01'));
    }
    if ($hasReport) {
        $report = $c->layBaoCaoXuat($filters);
    }
} catch (Throwable $e) {
    error_log('BaoCaoXuat error: ' . $e->getMessage());
    $reportError = 'Mất kết nối với máy chủ dữ liệu. Vui lòng kiểm tra lại kết nối mạng và thử lại sau.';
}

$currentYear = (int)date('Y');
$years = range($currentYear + 1, $currentYear - 4);
$selectedNam = (int)($filters['Nam'] ?? $currentYear);
$selectedQuy = (int)($filters['Quy'] ?? (int)ceil((int)date('n') / 3));

function bcxBadgeClass($status) {
    return match ((string)$status) {
        'Đã nhập kho' => 'badge-green',
        'Đã duyệt' => 'badge-blue',
        'Chờ nhập kho' => 'badge-orange',
        'Đã hủy' => 'badge-red',
        default => 'badge-gray',
    };
}
?>

<div class="report-page">
    <header class="report-heading">
        <span class="report-kicker">QUẢN LÝ XUẤT KHO &amp; ĐIỀU CHUYỂN</span>
        <h1>Báo cáo danh sách xuất kho</h1>
        <p>Tổng hợp số lượng, đơn giá và tổng giá trị xuất kho theo kỳ thống kê (Tháng / Quý / Năm / Khoảng ngày), kho nhận và nhóm hàng.</p>
    </header>

    <?php if ($reportError): ?>
        <div class="alert alert-error"><?= e($reportError) ?></div>
    <?php endif; ?>

    <section class="card report-filter-card">
        <form method="get" class="bcx-filters" id="frmBcxFilter">
            <input type="hidden" name="page" value="baocaoxuat">
            <input type="hidden" name="xem_bao_cao" value="1">

            <div class="field">
                <label>Kỳ thống kê</label>
                <select name="KieuKy" id="bcxKieuKy" onchange="toggleBcxPeriod()">
                    <option value="month" <?= $kieuKy === 'month' ? 'selected' : '' ?>>Theo Tháng</option>
                    <option value="quarter" <?= $kieuKy === 'quarter' ? 'selected' : '' ?>>Theo Quý</option>
                    <option value="year" <?= $kieuKy === 'year' ? 'selected' : '' ?>>Theo Năm</option>
                    <option value="range" <?= $kieuKy === 'range' ? 'selected' : '' ?>>Khoảng ngày cụ thể</option>
                </select>
            </div>

            <div class="field bcx-period-field" data-period="month">
                <label>Chọn tháng</label>
                <select name="Thang">
                    <option value="">Tất cả các tháng</option>
                    <?php foreach ($months as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= ($filters['Thang'] ?? '') === $key ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field bcx-period-field" data-period="quarter">
                <label>Quý</label>
                <select name="Quy">
                    <?php for ($q = 1; $q <= 4; $q++): ?>
                        <option value="<?= $q ?>" <?= $selectedQuy === $q ? 'selected' : '' ?>>Quý <?= $q ?></option>
                    <?php endfor; ?>
                </select>
            </div>

            <div class="field bcx-period-field" data-period="quarter year">
                <label>Năm</label>
                <select name="Nam">
                    <?php foreach ($years as $y): ?>
                        <option value="<?= $y ?>" <?= $selectedNam === $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field bcx-period-field" data-period="range">
                <label>Từ ngày</label>
                <input type="date" name="TuNgay" value="<?= e($filters['TuNgay'] ?? '') ?>">
            </div>

            <div class="field bcx-period-field" data-period="range">
                <label>Đến ngày</label>
                <input type="date" name="DenNgay" value="<?= e($filters['DenNgay'] ?? '') ?>">
            </div>

            <div class="field">
                <label>Kho nhận</label>
                <select name="MaKhoNhap">
                    <option value="">Tất cả kho nhận</option>
                    <?php foreach ($warehouses as $w): ?>
                        <option value="<?= e($w['MaKho']) ?>" <?= ($filters['MaKhoNhap'] ?? '') === $w['MaKho'] ? 'selected' : '' ?>>
                            <?= e($w['MaKho'] . ' - ' . $w['TenKho']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label>Nhóm hàng</label>
                <select name="MaDanhMuc">
                    <option value="">Tất cả nhóm hàng</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e($cat['MaDanhMuc']) ?>" <?= ($filters['MaDanhMuc'] ?? '') === $cat['MaDanhMuc'] ? 'selected' : '' ?>>
                            <?= e($cat['ChungLoai']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="report-actions">
                <button type="submit" class="btn btn-primary">Xem báo cáo</button>
                <a class="btn btn-light" href="index.php?page=baocaoxuat">Xóa lọc</a>
            </div>
        </form>
    </section>

    <?php if (!$hasReport): ?>
        <section class="report-placeholder">
            <span class="report-placeholder-icon">▤</span>
            <h2>Chọn tiêu chí thống kê để xem báo cáo</h2>
            <p>Chọn Tháng / Quý / Năm hoặc khoảng ngày cụ thể, kho nhận và nhóm hàng, sau đó nhấn <b>Xem báo cáo</b>.</p>
        </section>
    <?php elseif ($report && empty($report['receipts'])): ?>
        <section class="report-placeholder">
            <span class="report-placeholder-icon">!</span>
            <h2>Không có dữ liệu xuất kho trong khoảng thời gian này</h2>
            <p>Vui lòng điều chỉnh lại khoảng thời gian, kho nhận hoặc nhóm hàng và thử lại.</p>
        </section>
    <?php elseif ($report): ?>
        <?php
            $stats = $report['stats'];
            $byItem = $report['byItem'];
            $byWarehouse = $report['byWarehouse'];
            $receipts = $report['receipts'];
            $maxItemVal = 0.0;
            foreach ($byItem as $it) {
                if ($it['TongGiaTri'] > $maxItemVal) $maxItemVal = $it['TongGiaTri'];
            }
            $maxWhVal = 0.0;
            foreach ($byWarehouse as $wh) {
                if ($wh['TongGiaTri'] > $maxWhVal) $maxWhVal = $wh['TongGiaTri'];
            }
        ?>

        <div class="report-toolbar">
            <div>
                <strong>Kết quả báo cáo xuất kho</strong>
                <?php if ($report['range']['TuNgay'] || $report['range']['DenNgay']): ?>
                    <span class="text-muted" style="margin-left:8px;font-size:12px">
                        (Từ <?= e($report['range']['TuNgay'] ?: '...') ?> đến <?= e($report['range']['DenNgay'] ?: '...') ?>)
                    </span>
                <?php endif; ?>
            </div>
            <div class="bcx-export-btns">
                <a class="btn btn-primary" href="index.php?page=baocaoxuat&amp;export=xlsx&amp;<?= e(http_build_query($exportFilters)) ?>">
                    Xuất Excel (.xlsx)
                </a>
                <a class="btn btn-secondary" href="index.php?page=baocaoxuat&amp;export=csv&amp;<?= e(http_build_query($exportFilters)) ?>">
                    Xuất CSV
                </a>
            </div>
        </div>

        <section class="bcx-stats">
            <article class="report-stat">
                <span>Tổng số phiếu xuất</span>
                <strong><?= (int)$stats['totalReceipts'] ?></strong>
            </article>
            <article class="report-stat">
                <span>Tổng số lượng xuất</span>
                <strong class="report-blue"><?= number_format((float)$stats['totalQuantity'], 0, ',', '.') ?></strong>
            </article>
            <article class="report-stat">
                <span>Tổng giá trị xuất kho</span>
                <strong class="report-blue"><?= money($stats['totalValue']) ?></strong>
            </article>
            <article class="report-stat">
                <span>Số phiếu đã hủy</span>
                <strong class="report-red"><?= (int)$stats['cancelledCount'] ?></strong>
            </article>
        </section>

        <?php if ($byItem || $byWarehouse): ?>
        <div class="bcx-charts-grid">
            <div class="card">
                <div class="section-head">
                    <div>
                        <h2>Biểu đồ giá trị xuất theo mặt hàng</h2>
                        <p>Không bao gồm các phiếu đã hủy.</p>
                    </div>
                </div>
                <?php if (!$byItem): ?>
                    <p class="text-muted">Không có dữ liệu mặt hàng.</p>
                <?php else: ?>
                    <div class="bcx-bars">
                        <?php foreach (array_slice($byItem, 0, 8) as $it): ?>
                            <?php $pct = $maxItemVal > 0 ? max(4, round(($it['TongGiaTri'] / $maxItemVal) * 100, 1)) : 0; ?>
                            <div class="bcx-bar-row">
                                <div class="bcx-bar-label">
                                    <span><b><?= e($it['MaHang']) ?></b> - <?= e($it['TenHang']) ?> (SL: <?= number_format($it['TongSoLuong'], 0, ',', '.') ?>)</span>
                                    <b><?= money($it['TongGiaTri']) ?></b>
                                </div>
                                <div class="bcx-bar-track">
                                    <div class="bcx-bar-fill" style="width:<?= $pct ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="section-head">
                    <div>
                        <h2>Biểu đồ giá trị xuất theo kho nhận</h2>
                        <p>Phân bổ hàng xuất đến từng kho tiếp nhận.</p>
                    </div>
                </div>
                <?php if (!$byWarehouse): ?>
                    <p class="text-muted">Không có dữ liệu kho nhận.</p>
                <?php else: ?>
                    <div class="bcx-bars">
                        <?php foreach ($byWarehouse as $wh): ?>
                            <?php $pct = $maxWhVal > 0 ? max(4, round(($wh['TongGiaTri'] / $maxWhVal) * 100, 1)) : 0; ?>
                            <div class="bcx-bar-row">
                                <div class="bcx-bar-label">
                                    <span><b><?= e($wh['TenKho']) ?></b> (<?= (int)$wh['SoPhieu'] ?> phiếu · SL: <?= number_format($wh['TongSoLuong'], 0, ',', '.') ?>)</span>
                                    <b><?= money($wh['TongGiaTri']) ?></b>
                                </div>
                                <div class="bcx-bar-track">
                                    <div class="bcx-bar-fill bcx-bar-green" style="width:<?= $pct ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="card">
            <div class="report-table-title">
                <h2>1. Tổng hợp xuất kho theo mặt hàng</h2>
                <span><?= count($byItem) ?> mặt hàng</span>
            </div>
            <div class="table-wrap">
                <table style="min-width:760px">
                    <thead>
                        <tr>
                            <th>Mã hàng</th>
                            <th>Tên mặt hàng</th>
                            <th>Nhóm hàng</th>
                            <th>ĐVT</th>
                            <th class="text-right">Tổng SL xuất</th>
                            <th class="text-right">Đơn giá TB</th>
                            <th class="text-right">Tổng giá trị</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$byItem): ?>
                            <tr><td colspan="7" class="empty-state">Không có mặt hàng xuất hợp lệ (tất cả phiếu đã bị hủy).</td></tr>
                        <?php else: ?>
                            <?php foreach ($byItem as $it): ?>
                                <tr>
                                    <td class="text-blue"><?= e($it['MaHang']) ?></td>
                                    <td><b><?= e($it['TenHang']) ?></b></td>
                                    <td><?= e($it['TenDanhMuc']) ?></td>
                                    <td><?= e($it['DonViTinh']) ?></td>
                                    <td class="text-right"><b><?= number_format($it['TongSoLuong'], 0, ',', '.') ?></b></td>
                                    <td class="text-right"><?= money($it['DonGiaTB']) ?></td>
                                    <td class="text-right text-blue"><b><?= money($it['TongGiaTri']) ?></b></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="report-table-title">
                <h2>2. Chi tiết danh sách phiếu xuất / chuyển kho</h2>
                <span><?= count($receipts) ?> phiếu</span>
            </div>
            <div class="table-wrap">
                <table style="min-width:820px">
                    <thead>
                        <tr>
                            <th>Mã phiếu</th>
                            <th>Ngày xuất</th>
                            <th>Kho xuất</th>
                            <th>Kho nhận</th>
                            <th>Thủ kho</th>
                            <th class="text-right">Tổng SL</th>
                            <th class="text-right">Tổng giá trị</th>
                            <th>Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($receipts as $item): ?>
                            <tr>
                                <td class="text-blue"><?= e($item['MaPhieuDC']) ?></td>
                                <td><?= !empty($item['NgayDieuChuyen']) ? date('d/m/Y', strtotime($item['NgayDieuChuyen'])) : '' ?></td>
                                <td><?= e($item['KhoXuat']) ?></td>
                                <td><?= e($item['KhoNhap']) ?></td>
                                <td><?= e($item['TenThuKho'] ?? '') ?></td>
                                <td class="text-right"><?= number_format((float)$item['TongSoLuong'], 0, ',', '.') ?></td>
                                <td class="text-right"><b><?= money($item['TongGiaTri']) ?></b></td>
                                <td><span class="badge <?= bcxBadgeClass($item['TrangThai']) ?>"><?= e($item['TrangThai']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
.report-heading{margin:0 0 20px}
.report-kicker{display:block;color:#64748b;font-size:11px;font-weight:800;letter-spacing:.12em;margin-bottom:8px}
.report-heading h1{font-size:24px;color:#0f172a;margin-bottom:6px}
.report-heading p{color:#64748b;font-size:13px}
.report-filter-card{padding:18px 22px}
.bcx-filters{display:flex;flex-wrap:wrap;gap:14px;align-items:end}
.bcx-filters .field{flex:1 1 160px;min-width:150px}
.report-actions{display:flex;gap:8px;align-items:center}
.report-placeholder{min-height:260px;background:#fff;border:1px dashed #cbd5e1;border-radius:14px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;color:#64748b;padding:30px}
.report-placeholder-icon{display:grid;place-items:center;width:56px;height:56px;border-radius:16px;background:#eff6ff;color:#2563eb;font-size:26px;font-weight:800;margin-bottom:14px}
.report-placeholder h2{font-size:17px;color:#1e293b;margin-bottom:7px}
.report-toolbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin:20px 0 14px;font-size:14px;color:#334155}
.bcx-export-btns{display:flex;gap:8px;flex-wrap:wrap}
.bcx-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:22px}
.report-stat{border:1px solid #e2e8f0;background:#fff;border-radius:12px;padding:18px;text-align:center;box-shadow:0 2px 8px rgba(15,23,42,.03)}
.report-stat span{font-size:10px;letter-spacing:.04em;color:#64748b;text-transform:uppercase;font-weight:800}
.report-stat strong{display:block;font-size:22px;color:#0f172a;margin-top:8px}
.report-stat .report-blue{color:#2563eb}
.report-stat .report-red{color:#dc2626}
.bcx-charts-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px;margin-bottom:4px}
.bcx-bars{display:flex;flex-direction:column;gap:12px}
.bcx-bar-label{display:flex;justify-content:space-between;gap:10px;font-size:12.5px;margin-bottom:5px;color:#334155}
.bcx-bar-track{height:10px;background:#f1f5f9;border-radius:999px;overflow:hidden}
.bcx-bar-fill{height:100%;background:linear-gradient(90deg,#2563eb,#38bdf8);border-radius:999px}
.bcx-bar-green{background:linear-gradient(90deg,#16a34a,#4ade80)}
.report-table-title{display:flex;justify-content:space-between;align-items:center;margin:0 0 12px}
.report-table-title h2{font-size:15px;color:#0f172a}
.report-table-title span{font-size:12px;color:#64748b}
@media(max-width:960px){.bcx-stats{grid-template-columns:repeat(2,1fr)}.bcx-charts-grid{grid-template-columns:1fr}}
@media(max-width:520px){.bcx-stats{grid-template-columns:1fr}}
@media print{
    .sidebar,.topbar,.report-filter-card,.bcx-export-btns{display:none!important}
    .main{margin:0!important;width:100%!important}
    .content{padding:0!important}
    .report-stat,.card{box-shadow:none}
}
</style>

<script>
function toggleBcxPeriod() {
    const mode = document.getElementById('bcxKieuKy').value;
    document.querySelectorAll('.bcx-period-field').forEach(el => {
        const modes = (el.getAttribute('data-period') || '').split(' ');
        el.style.display = modes.includes(mode) ? '' : 'none';
    });
}
toggleBcxPeriod();
</script>
