<?php
include_once __DIR__ . '/../Controller/cDanhMuc.php';
$ctrl = new clsCDanhMuc();

$currentPage = $_GET['page'] ?? 'danhmuc';
$tabByPage = [
    'danhmuc'          => 'danhmuc',
    'timkiemcongno'    => 'timkiem',
    'baocaocongno'     => 'baocao',
    'ghinhanthanhtoan' => 'thanhtoan',
];
$activeTab = $_GET['tab'] ?? ($tabByPage[$currentPage] ?? 'danhmuc');
if (!in_array($activeTab, ['danhmuc', 'timkiem', 'baocao', 'thanhtoan'], true)) {
    $activeTab = 'danhmuc';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['ajax'] ?? '') === '1') {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/json; charset=utf-8');
    $act = $_POST['uc_action'] ?? '';
    $res = ['ok' => false, 'message' => 'Hành động không hợp lệ.'];

    if ($act === 'add_category') $res = $ctrl->themDanhMuc($_POST);
    elseif ($act === 'edit_category') $res = $ctrl->suaDanhMuc($_POST);
    elseif ($act === 'toggle_status') $res = $ctrl->doiTrangThai($_POST['MaDanhMuc'] ?? '');
    elseif ($act === 'delete_category') $res = $ctrl->xoaDanhMuc($_POST['MaDanhMuc'] ?? '');
    elseif ($act === 'pay_invoice') $res = $ctrl->thanhToan($_POST);

    $rows = $ctrl->layDanhSach();
    $res['rows'] = $rows;
    $res['nextCode'] = $ctrl->goiYMaMoi($rows);
    $res['invoices'] = $ctrl->layHoaDon();
    $res['payments'] = $ctrl->layLichSuThanhToan(15);
    $res['stats'] = [
        'tongDM' => count($rows),
        'dangHD' => count(array_filter($rows, fn($x) => $x['TrangThai'] === 'Hoạt động')),
        'ngungHD' => count(array_filter($rows, fn($x) => $x['TrangThai'] !== 'Hoạt động')),
        'tongMH' => array_sum(array_map(fn($x) => (int)$x['SoMatHang'], $rows)),
    ];

    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}

$rows = ($activeTab === 'danhmuc') ? $ctrl->layDanhSach() : [];
$nextCode = ($activeTab === 'danhmuc') ? $ctrl->goiYMaMoi($rows) : '';
$khachHang = ($activeTab === 'baocao') ? $ctrl->layKhachHang() : [];
$invoices = ($activeTab === 'thanhtoan') ? $ctrl->layHoaDon() : [];
$payments = ($activeTab === 'thanhtoan') ? $ctrl->layLichSuThanhToan(15) : [];

$tongDM = count($rows);
$dangHD = count(array_filter($rows, fn($x) => $x['TrangThai'] === 'Hoạt động'));
$ngungHD = $tongDM - $dangHD;
$tongMH = array_sum(array_map(fn($x) => (int)$x['SoMatHang'], $rows));

$cnRes = ($activeTab === 'timkiem') ? $ctrl->traCuuCongNo($_GET) : ['ok' => true, 'message' => '', 'rows' => []];
$repRes = ($activeTab === 'baocao') ? $ctrl->xemBaoCao($_GET) : ['ok' => true, 'message' => '', 'report' => []];
$rep = $repRes['report'] ?? ['rows' => [], 'tongPhatSinh' => 0, 'daThanhToan' => 0, 'conNo' => 0, 'soKhachConNo' => 0, 'theoThang' => []];
?>

<style>
  .toast-box {
    position: fixed; top: 20px; right: 20px; z-index: 9999; min-width: 280px; max-width: 420px;
    padding: 12px 16px; border-radius: 10px; color: #fff; font-size: 14px;
    box-shadow: 0 10px 25px rgba(0,0,0,.15); opacity: 0; transform: translateY(-10px);
    transition: opacity .25s ease, transform .25s ease; pointer-events: none;
  }
  .toast-box.show { opacity: 1; transform: translateY(0); }
  .toast-success { background: #15803d; }
  .toast-error { background: #b91c1c; }

  .stat-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 14px;
  }
  .stat-card {
    min-width: 0;
    overflow: hidden;
  }
  .stat-card strong {
    display: block;
    font-size: clamp(16px, 1.5vw, 22px);
    line-height: 1.25;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  .chart-bars {
    display: flex;
    align-items: flex-end;
    gap: 14px;
    min-height: 185px;
    padding: 28px 14px 12px;
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    margin-bottom: 14px;
    background: #f8fafc;
    overflow-x: auto;
  }
  .chart-col {
    flex: 1 0 76px;
    min-width: 76px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: flex-end;
    gap: 6px;
  }
  .chart-col small {
    font-size: 11px;
    line-height: 1.2;
    white-space: nowrap;
  }
  .chart-bar {
    width: 100%;
    max-width: 44px;
    background: #2563eb;
    border-radius: 6px 6px 0 0;
  }

  .toolbar { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; margin: 12px 0 16px; }
  .toolbar-left { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; flex: 1; }
  .toolbar input, .toolbar select { padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; background: #fff; }
  .toolbar input { min-width: 240px; }

  .btn-sm { padding: 5px 10px; font-size: 12px; border-radius: 6px; border: 1px solid #d1d5db; background: #fff; cursor: pointer; }
  .btn-sm:hover { background: #f3f4f6; }
  .btn-danger-sm { color: #b91c1c; border-color: #fecaca; background: #fef2f2; }
  .btn-danger-sm:hover { background: #fee2e2; }
  .action-group { display: flex; gap: 6px; flex-wrap: wrap; }

  .pagination-bar { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; margin-top: 14px; }
  .page-btns { display: flex; gap: 6px; align-items: center; flex-wrap: wrap; }
  .page-btn { padding: 6px 11px; border: 1px solid #d1d5db; border-radius: 6px; background: #fff; font-size: 13px; cursor: pointer; }
  .page-btn.active { background: #2563eb; color: #fff; border-color: #2563eb; }
  .page-btn:disabled { opacity: .45; cursor: not-allowed; }
</style>

<div id="toastBox" class="toast-box" role="status" aria-live="polite"></div>

<?php if ($activeTab === 'danhmuc'): ?>
  <div class="stat-grid">
    <div class="stat-card"><span>Tổng danh mục</span><strong id="statTongDM"><?= $tongDM ?></strong></div>
    <div class="stat-card"><span>Đang hoạt động</span><strong id="statDangHD"><?= $dangHD ?></strong></div>
    <div class="stat-card"><span>Ngừng hoạt động</span><strong id="statNgungHD"><?= $ngungHD ?></strong></div>
    <div class="stat-card"><span>Tổng mặt hàng</span><strong id="statTongMH"><?= $tongMH ?></strong></div>
  </div>

  <div class="card" id="panel-danhmuc">
    <div class="section-head">
      <div>
        <h2>Danh mục hàng hóa</h2>
        <p>Thêm, sửa, đổi trạng thái, xóa và phân trang danh mục tại chỗ.</p>
      </div>
      <button class="btn btn-primary" type="button" onclick="openAddModal()">+ Thêm danh mục</button>
    </div>

    <div class="toolbar">
      <div class="toolbar-left">
        <input type="text" id="searchInput" placeholder="Tìm theo mã hoặc tên danh mục..." oninput="onFilterChange()">
        <select id="statusFilter" onchange="onFilterChange()">
          <option value="">Tất cả trạng thái</option>
          <option value="Hoạt động">Hoạt động</option>
          <option value="Ngừng hoạt động">Ngừng hoạt động</option>
        </select>
        <select id="pageSizeSelect" onchange="onFilterChange()">
          <option value="5" selected>5 dòng / trang</option>
          <option value="10">10 dòng / trang</option>
          <option value="20">20 dòng / trang</option>
        </select>
      </div>
      <span class="text-muted" id="countLabel"></span>
    </div>

    <div class="table-wrap">
      <table id="dmTable">
        <thead>
          <tr>
            <th>Mã danh mục</th><th>Tên/Chủng loại</th><th>Mô tả</th><th>Số mặt hàng</th><th>Trạng thái</th><th>Thao tác</th>
          </tr>
        </thead>
        <tbody id="dmTbody"></tbody>
      </table>
    </div>

    <div class="pagination-bar">
      <span class="text-muted" id="pageInfo"></span>
      <div class="page-btns" id="pageBtns"></div>
    </div>
  </div>

  <div class="modal-backdrop" id="catModal">
    <div class="modal">
      <div class="modal-head">
        <div><h2>Thêm danh mục hàng hóa</h2><p class="text-muted">Các trường có dấu * là bắt buộc.</p></div>
        <button class="modal-close" type="button" onclick="closeModal('catModal')">×</button>
      </div>
      <form id="addForm" class="stack-form" novalidate>
        <input type="hidden" name="uc_action" value="add_category">
        <div class="form-grid">
          <div class="field"><label>Mã danh mục *</label><input name="MaDanhMuc" id="addMaDM" value="<?= e($nextCode) ?>" required></div>
          <div class="field"><label>Tên danh mục *</label><input name="ChungLoai" required placeholder="VD: Sữa cho trẻ 0-6 tháng"></div>
        </div>
        <div class="field"><label>Mô tả</label><textarea name="MoTa" placeholder="Mô tả danh mục..."></textarea></div>
        <div class="field"><label>Trạng thái</label><select name="TrangThai"><option>Hoạt động</option><option>Ngừng hoạt động</option></select></div>
        <div class="actions">
          <button type="button" class="btn btn-light" onclick="closeModal('catModal')">Hủy</button>
          <button type="submit" class="btn btn-primary">Lưu danh mục</button>
        </div>
      </form>
    </div>
  </div>

  <div class="modal-backdrop" id="editModal">
    <div class="modal">
      <div class="modal-head">
        <div><h2>Cập nhật danh mục</h2><p class="text-muted">Chỉnh sửa thông tin danh mục hàng hóa.</p></div>
        <button class="modal-close" type="button" onclick="closeModal('editModal')">×</button>
      </div>
      <form id="editForm" class="stack-form" novalidate>
        <input type="hidden" name="uc_action" value="edit_category">
        <div class="form-grid">
          <div class="field"><label>Mã danh mục</label><input name="MaDanhMuc" id="editMaDM" readonly></div>
          <div class="field"><label>Tên danh mục *</label><input name="ChungLoai" id="editChungLoai" required></div>
        </div>
        <div class="field"><label>Mô tả</label><textarea name="MoTa" id="editMoTa"></textarea></div>
        <div class="field"><label>Trạng thái</label><select name="TrangThai" id="editTrangThai"><option>Hoạt động</option><option>Ngừng hoạt động</option></select></div>
        <div class="actions">
          <button type="button" class="btn btn-light" onclick="closeModal('editModal')">Hủy</button>
          <button type="submit" class="btn btn-primary">Cập nhật</button>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>

<?php if ($activeTab === 'timkiem'): ?>
  <div class="card" id="panel-timkiem">
    <div class="section-head">
      <div><h2>Tìm kiếm công nợ</h2><p>Tra cứu công nợ theo mã đơn, mã/tên khách hàng hoặc khoảng thời gian.</p></div>
    </div>
    <form method="get" class="stack-form" style="margin-bottom:14px;" novalidate>
      <input type="hidden" name="page" value="<?= e($currentPage) ?>">
      <input type="hidden" name="tab" value="timkiem">
      <div class="form-grid">
        <div class="field"><label>Mã đơn / Mã hoặc Tên KH *</label><input name="ma_kh" value="<?= e($_GET['ma_kh'] ?? '') ?>" placeholder="VD: DH000001 hoặc KH001"></div>
        <div class="field"><label>Từ ngày</label><input type="date" name="tu_ngay" value="<?= e($_GET['tu_ngay'] ?? '') ?>"></div>
        <div class="field"><label>Đến ngày</label><input type="date" name="den_ngay" value="<?= e($_GET['den_ngay'] ?? '') ?>"></div>
      </div>
      <div class="actions">
        <a class="btn btn-light" href="?page=<?= e($currentPage) ?>&tab=timkiem">Xóa lọc</a>
        <button type="submit" class="btn btn-primary">Tìm kiếm</button>
      </div>
    </form>
    <?php if (!$cnRes['ok']): ?><div class="alert alert-error"><?= e($cnRes['message']) ?></div>
    <?php elseif ($cnRes['message'] !== ''): ?><div class="alert alert-info"><?= e($cnRes['message']) ?></div><?php endif; ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Số đơn hàng</th><th>Khách hàng</th><th>Ngày lập</th><th>Trạng thái</th><th>Tổng tiền</th><th>Đã thanh toán</th><th>Còn nợ</th></tr>
        </thead>
        <tbody>
          <?php foreach ($cnRes['rows'] as $r): ?>
            <tr>
              <td class="text-blue"><?= e($r['SoDonHang']) ?></td>
              <td><b><?= e($r['TenKH']) ?></b> (<?= e($r['MaKH']) ?>)</td>
              <td><?= e($r['NgayLap']) ?></td>
              <td><?= e($r['TrangThai']) ?></td>
              <td><?= money($r['TongTien']) ?></td>
              <td><?= money($r['DaThanhToan']) ?></td>
              <td><b><?= money($r['ConNo']) ?></b></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php if ($activeTab === 'baocao'): ?>
  <div class="card" id="panel-baocao">
    <div class="section-head">
      <div><h2>Báo cáo công nợ</h2><p>Tổng hợp phát sinh, đã thanh toán, dư nợ và biểu đồ theo tháng.</p></div>
      <button type="button" class="btn btn-light" onclick="window.print()">In báo cáo</button>
    </div>
    <form method="get" class="stack-form" style="margin-bottom:14px;" novalidate>
      <input type="hidden" name="page" value="<?= e($currentPage) ?>">
      <input type="hidden" name="tab" value="baocao">
      <div class="form-grid">
        <div class="field"><label>Từ ngày</label><input type="date" name="tu_ngay" value="<?= e($_GET['tu_ngay'] ?? '') ?>"></div>
        <div class="field"><label>Đến ngày</label><input type="date" name="den_ngay" value="<?= e($_GET['den_ngay'] ?? '') ?>"></div>
        <div class="field">
          <label>Khách hàng</label>
          <select name="ma_kh">
            <option value="Tất cả">Tất cả khách hàng</option>
            <?php foreach ($khachHang as $kh): ?>
              <option value="<?= e($kh['MaKH']) ?>" <?= (($_GET['ma_kh'] ?? '') === $kh['MaKH']) ? 'selected' : '' ?>><?= e($kh['TenKH']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label>Trạng thái thanh toán</label>
          <select name="trang_thai">
            <?php foreach (['Tất cả', 'Còn nợ', 'Đã thanh toán'] as $st): ?>
              <option value="<?= e($st) ?>" <?= (($_GET['trang_thai'] ?? 'Tất cả') === $st) ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="actions"><button type="submit" class="btn btn-primary">Xem báo cáo</button></div>
    </form>
    <?php if (!$repRes['ok']): ?><div class="alert alert-error"><?= e($repRes['message']) ?></div>
    <?php elseif ($repRes['message'] !== ''): ?><div class="alert alert-info"><?= e($repRes['message']) ?></div><?php endif; ?>

    <div class="stat-grid" style="margin-bottom:14px;">
      <div class="stat-card"><span>Tổng phát sinh</span><strong><?= money($rep['tongPhatSinh']) ?></strong></div>
      <div class="stat-card"><span>Đã thanh toán</span><strong><?= money($rep['daThanhToan']) ?></strong></div>
      <div class="stat-card"><span>Còn nợ</span><strong><?= money($rep['conNo']) ?></strong></div>
      <div class="stat-card"><span>Khách còn nợ</span><strong><?= (int)$rep['soKhachConNo'] ?></strong></div>
    </div>

    <?php if (!empty($rep['theoThang'])): $maxB = max(1, max($rep['theoThang'])); ?>
      <div class="chart-bars">
        <?php foreach ($rep['theoThang'] as $m => $v): $h = max(8, round(($v / $maxB) * 90)); ?>
          <div class="chart-col">
            <small><?= money($v) ?></small>
            <div class="chart-bar" style="height:<?= $h ?>px;"></div>
            <small><?= e($m) ?></small>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Số đơn hàng</th><th>Khách hàng</th><th>Ngày lập</th><th>Trạng thái</th><th>Tổng tiền</th><th>Đã thanh toán</th><th>Còn nợ</th></tr>
        </thead>
        <tbody>
          <?php foreach ($rep['rows'] as $r): ?>
            <tr>
              <td class="text-blue"><?= e($r['SoDonHang']) ?></td>
              <td><b><?= e($r['TenKH']) ?></b></td>
              <td><?= e($r['NgayLap']) ?></td>
              <td><?= e($r['TrangThai']) ?></td>
              <td><?= money($r['TongTien']) ?></td>
              <td><?= money($r['DaThanhToan']) ?></td>
              <td><b><?= money($r['ConNo']) ?></b></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php if ($activeTab === 'thanhtoan'): ?>
  <div class="card" id="panel-thanhtoan">
    <div class="section-head">
      <div><h2>Ghi nhận thanh toán</h2><p>Lập phiếu thu và cập nhật dư nợ hóa đơn.</p></div>
    </div>
    <form id="payForm" class="stack-form" style="margin-bottom:20px;" novalidate>
      <input type="hidden" name="uc_action" value="pay_invoice">
      <div class="form-grid">
        <div class="field">
          <label>Hóa đơn cần thanh toán *</label>
          <select name="SoDonHang" id="soDonHang" onchange="syncInvoiceInfo()" required>
            <option value="">-- Chọn hóa đơn --</option>
            <?php foreach ($invoices as $inv): ?>
              <option value="<?= e($inv['SoDonHang']) ?>" data-tong="<?= (float)$inv['TongTien'] ?>" data-datra="<?= (float)$inv['DaThanhToan'] ?>" data-conno="<?= (float)$inv['ConNo'] ?>">
                <?= e($inv['SoDonHang']) ?> - <?= e($inv['TenKH']) ?> (Còn nợ: <?= money($inv['ConNo']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field"><label>Ngày thanh toán *</label><input type="date" name="NgayThanhToan" value="<?= e(date('Y-m-d')) ?>"></div>
      </div>
      <div class="form-grid">
        <div class="field"><label>Tổng tiền hóa đơn</label><input type="text" id="infoTongTien" readonly value="0 ₫"></div>
        <div class="field"><label>Đã thanh toán</label><input type="text" id="infoDaTra" readonly value="0 ₫"></div>
        <div class="field"><label>Còn nợ</label><input type="text" id="infoConNo" readonly value="0 ₫"></div>
      </div>
      <div class="form-grid">
        <div class="field"><label>Số tiền thanh toán *</label><input type="number" step="0.01" min="0.01" name="SoTienThu" required placeholder="Nhập số tiền"></div>
        <div class="field"><label>Phương thức thanh toán</label><select name="PhuongThuc"><option>Tiền mặt</option><option>Chuyển khoản</option></select></div>
      </div>
      <div class="field"><label>Ghi chú</label><input name="NoiDung" placeholder="Ghi chú (nếu có)"></div>
      <div class="actions">
        <button type="button" class="btn btn-light" onclick="document.getElementById('payForm').reset();syncInvoiceInfo();">Hủy</button>
        <button type="submit" class="btn btn-primary">Ghi nhận thanh toán</button>
      </div>
    </form>

    <div class="section-head" style="margin-top:8px;">
      <div><h2>Phiếu thu đã ghi nhận gần đây</h2><p>Dữ liệu này được cộng dồn vào Tìm kiếm công nợ và Báo cáo công nợ.</p></div>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Mã phiếu</th><th>Số đơn hàng</th><th>Khách hàng</th><th>Ngày thu</th><th>Phương thức</th><th>Số tiền thu</th><th>Ghi chú</th></tr>
        </thead>
        <tbody id="paymentHistoryTbody">
          <?php if (empty($payments)): ?>
            <tr><td colspan="7" class="text-muted">Chưa có phiếu thu nào.</td></tr>
          <?php else: ?>
            <?php foreach ($payments as $pt): ?>
              <tr>
                <td>#<?= (int)$pt['MaThanhToan'] ?></td>
                <td class="text-blue"><?= e($pt['SoDonHang']) ?></td>
                <td><b><?= e($pt['TenKH']) ?></b></td>
                <td><?= e($pt['NgayThanhToan']) ?></td>
                <td><?= e($pt['PhuongThuc']) ?></td>
                <td><b><?= money($pt['SoTienThu']) ?></b></td>
                <td><?= e($pt['NoiDung']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<script>
let allRows = <?= json_encode($rows, JSON_UNESCAPED_UNICODE) ?>;
let nextCode = <?= json_encode($nextCode, JSON_UNESCAPED_UNICODE) ?>;
let currentPage = 1;
let toastTimer = null;

function fmtVnd(n) { return Number(n || 0).toLocaleString('vi-VN') + ' ₫'; }

function showToast(msg, ok = true) {
  const box = document.getElementById('toastBox');
  if (!box) return;
  box.textContent = msg;
  box.className = 'toast-box ' + (ok ? 'toast-success' : 'toast-error') + ' show';
  if (toastTimer) clearTimeout(toastTimer);
  toastTimer = setTimeout(() => box.classList.remove('show'), 5000);
}

function escapeHtml(s) {
  return String(s ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;' }[m]));
}

function closeModal(id) { document.getElementById(id)?.classList.remove('show'); }
function openAddModal() {
  const inp = document.getElementById('addMaDM');
  if (inp) inp.value = nextCode;
  document.getElementById('catModal')?.classList.add('show');
}
function openEditModal(ma) {
  const it = allRows.find(x => String(x.MaDanhMuc) === String(ma));
  if (!it) return;
  document.getElementById('editMaDM').value = it.MaDanhMuc;
  document.getElementById('editChungLoai').value = it.ChungLoai;
  document.getElementById('editMoTa').value = it.MoTa || '';
  document.getElementById('editTrangThai').value = it.TrangThai;
  document.getElementById('editModal')?.classList.add('show');
}

function updateStats(st) {
  if (!st || !document.getElementById('statTongDM')) return;
  document.getElementById('statTongDM').textContent = st.tongDM;
  document.getElementById('statDangHD').textContent = st.dangHD;
  document.getElementById('statNgungHD').textContent = st.ngungHD;
  document.getElementById('statTongMH').textContent = st.tongMH;
}

function getFilteredRows() {
  const q = (document.getElementById('searchInput')?.value || '').trim().toLowerCase();
  const st = document.getElementById('statusFilter')?.value || '';
  return allRows.filter(r => {
    const matchText = !q || String(r.MaDanhMuc || '').toLowerCase().includes(q) || String(r.ChungLoai || '').toLowerCase().includes(q);
    const matchSt = !st || r.TrangThai === st;
    return matchText && matchSt;
  });
}

function onFilterChange() { currentPage = 1; renderTable(); }
function goToPage(p) { currentPage = p; renderTable(); }

function renderTable() {
  const tbody = document.getElementById('dmTbody');
  if (!tbody) return;
  const filtered = getFilteredRows();
  const pageSize = parseInt(document.getElementById('pageSizeSelect')?.value || '5', 10) || 5;
  const totalPages = Math.max(1, Math.ceil(filtered.length / pageSize));
  if (currentPage > totalPages) currentPage = totalPages;
  const start = (currentPage - 1) * pageSize;
  const pageRows = filtered.slice(start, start + pageSize);

  tbody.innerHTML = pageRows.length === 0
    ? '<tr><td colspan="6" class="text-muted">Không có danh mục phù hợp.</td></tr>'
    : pageRows.map(r => {
        const active = r.TrangThai === 'Hoạt động';
        return `<tr>
          <td class="text-blue">${escapeHtml(r.MaDanhMuc)}</td>
          <td><b>${escapeHtml(r.ChungLoai)}</b></td>
          <td>${escapeHtml(r.MoTa)}</td>
          <td>${parseInt(r.SoMatHang || 0, 10)}</td>
          <td><span class="badge ${active ? 'badge-green' : 'badge-gray'}">${escapeHtml(r.TrangThai)}</span></td>
          <td><div class="action-group">
            <button type="button" class="btn-sm" onclick="openEditModal('${escapeHtml(r.MaDanhMuc)}')">Sửa</button>
            <button type="button" class="btn-sm" onclick="quickAction('toggle_status','${escapeHtml(r.MaDanhMuc)}')">${active ? 'Ngừng' : 'Kích hoạt'}</button>
            <button type="button" class="btn-sm btn-danger-sm" onclick="confirmDelete('${escapeHtml(r.MaDanhMuc)}')">Xóa</button>
          </div></td>
        </tr>`;
      }).join('');

  document.getElementById('countLabel').textContent = `Hiển thị ${filtered.length} / ${allRows.length} danh mục`;
  document.getElementById('pageInfo').textContent = filtered.length === 0 ? 'Trang 0 / 0' : `Trang ${currentPage} / ${totalPages}`;

  let btns = `<button type="button" class="page-btn" onclick="goToPage(${currentPage - 1})" ${currentPage <= 1 ? 'disabled' : ''}>Trước</button>`;
  for (let i = 1; i <= totalPages; i++) btns += `<button type="button" class="page-btn ${i === currentPage ? 'active' : ''}" onclick="goToPage(${i})">${i}</button>`;
  btns += `<button type="button" class="page-btn" onclick="goToPage(${currentPage + 1})" ${currentPage >= totalPages ? 'disabled' : ''}>Sau</button>`;
  document.getElementById('pageBtns').innerHTML = btns;
}

async function sendAjax(fd) {
  fd.append('ajax', '1');
  const res = await fetch(window.location.href, { method: 'POST', body: fd });
  return await res.json();
}

function refreshInvoicesSelect(list) {
  if (!Array.isArray(list)) return;
  const sel = document.getElementById('soDonHang');
  if (!sel) return;
  sel.innerHTML = '<option value="">-- Chọn hóa đơn --</option>' + list.map(inv =>
    `<option value="${escapeHtml(inv.SoDonHang)}" data-tong="${inv.TongTien}" data-datra="${inv.DaThanhToan}" data-conno="${inv.ConNo}">${escapeHtml(inv.SoDonHang)} - ${escapeHtml(inv.TenKH)} (Còn nợ: ${escapeHtml(fmtVnd(inv.ConNo))})</option>`
  ).join('');
  syncInvoiceInfo();
}

function renderPaymentHistory(list) {
  const tbody = document.getElementById('paymentHistoryTbody');
  if (!tbody || !Array.isArray(list)) return;
  tbody.innerHTML = list.length === 0
    ? '<tr><td colspan="7" class="text-muted">Chưa có phiếu thu nào.</td></tr>'
    : list.map(pt => `<tr>
        <td>#${parseInt(pt.MaThanhToan || 0, 10)}</td>
        <td class="text-blue">${escapeHtml(pt.SoDonHang)}</td>
        <td><b>${escapeHtml(pt.TenKH)}</b></td>
        <td>${escapeHtml(pt.NgayThanhToan)}</td>
        <td>${escapeHtml(pt.PhuongThuc)}</td>
        <td><b>${escapeHtml(fmtVnd(pt.SoTienThu))}</b></td>
        <td>${escapeHtml(pt.NoiDung)}</td>
      </tr>`).join('');
}

async function quickAction(action, maDM) {
  try {
    const fd = new FormData();
    fd.append('uc_action', action);
    fd.append('MaDanhMuc', maDM);
    const data = await sendAjax(fd);
    if (Array.isArray(data.rows)) { allRows = data.rows; nextCode = data.nextCode || nextCode; updateStats(data.stats); renderTable(); }
    showToast(data.message || 'Thao tác hoàn tất.', !!data.ok);
  } catch (e) { showToast('Lỗi kết nối máy chủ.', false); }
}

function confirmDelete(maDM) {
  if (confirm(`Xóa danh mục ${maDM}?`)) quickAction('delete_category', maDM);
}

function isValidYearRange(dateStr) {
  if (!dateStr) return true;
  const y = parseInt(dateStr.slice(0, 4), 10);
  return !Number.isNaN(y) && y >= 1900 && y <= 2100;
}

function validateDateRange(fromVal, toVal) {
  if (!isValidYearRange(fromVal) || !isValidYearRange(toVal)) {
    showToast('Năm ngày tháng phải nằm trong khoảng 1900 - 2100.', false);
    return false;
  }
  if (fromVal && toVal && fromVal > toVal) {
    showToast('Từ ngày không được lớn hơn Đến ngày.', false);
    return false;
  }
  return true;
}

document.querySelector('#panel-timkiem form')?.addEventListener('submit', function(e) {
  const maKH = (this.querySelector('[name="ma_kh"]')?.value || '').trim();
  const tu = (this.querySelector('[name="tu_ngay"]')?.value || '').trim();
  const den = (this.querySelector('[name="den_ngay"]')?.value || '').trim();

  if (!maKH && !tu && !den) {
    e.preventDefault();
    showToast('Vui lòng nhập ít nhất một điều kiện tìm kiếm (Mã/Tên KH, Từ ngày hoặc Đến ngày).', false);
    return;
  }
  if (maKH.length > 50) {
    e.preventDefault();
    showToast('Từ khóa tìm kiếm không được vượt quá 50 ký tự.', false);
    return;
  }
  if (!validateDateRange(tu, den)) {
    e.preventDefault();
  }
});

document.querySelector('#panel-baocao form')?.addEventListener('submit', function(e) {
  const tu = (this.querySelector('[name="tu_ngay"]')?.value || '').trim();
  const den = (this.querySelector('[name="den_ngay"]')?.value || '').trim();
  const st = this.querySelector('[name="trang_thai"]')?.value || 'Tất cả';

  if (!['Tất cả', 'Còn nợ', 'Đã thanh toán'].includes(st)) {
    e.preventDefault();
    showToast('Trạng thái thanh toán không hợp lệ.', false);
    return;
  }
  if (!validateDateRange(tu, den)) {
    e.preventDefault();
  }
});

document.getElementById('addForm')?.addEventListener('submit', async function(e) {
  e.preventDefault();
  const ma = (this.querySelector('[name="MaDanhMuc"]')?.value || '').trim();
  const ten = (this.querySelector('[name="ChungLoai"]')?.value || '').trim();
  if (!ma) { showToast('Mã danh mục không được để trống.', false); return; }
  if (!ten) { showToast('Tên danh mục không được để trống.', false); return; }

  try {
    const data = await sendAjax(new FormData(this));
    if (data.ok) {
      allRows = data.rows || allRows; nextCode = data.nextCode || nextCode; updateStats(data.stats);
      this.reset(); document.getElementById('addMaDM').value = nextCode; closeModal('catModal'); renderTable();
    }
    showToast(data.message || 'Có lỗi xảy ra.', !!data.ok);
  } catch (err) { showToast('Lỗi kết nối máy chủ.', false); }
});

document.getElementById('editForm')?.addEventListener('submit', async function(e) {
  e.preventDefault();
  const ten = (this.querySelector('[name="ChungLoai"]')?.value || '').trim();
  if (!ten) { showToast('Tên danh mục không được để trống.', false); return; }

  try {
    const data = await sendAjax(new FormData(this));
    if (data.ok) { allRows = data.rows || allRows; updateStats(data.stats); closeModal('editModal'); renderTable(); }
    showToast(data.message || 'Có lỗi xảy ra.', !!data.ok);
  } catch (err) { showToast('Lỗi kết nối máy chủ.', false); }
});

function syncInvoiceInfo() {
  const sel = document.getElementById('soDonHang');
  if (!sel) return;
  const opt = sel.selectedOptions[0];
  document.getElementById('infoTongTien').value = fmtVnd(opt?.dataset.tong);
  document.getElementById('infoDaTra').value = fmtVnd(opt?.dataset.datra);
  document.getElementById('infoConNo').value = fmtVnd(opt?.dataset.conno);
}

document.getElementById('payForm')?.addEventListener('submit', async function(e) {
  e.preventDefault();
  const hd = (this.querySelector('[name="SoDonHang"]')?.value || '').trim();
  const tienRaw = (this.querySelector('[name="SoTienThu"]')?.value || '').trim();
  const ngay = (this.querySelector('[name="NgayThanhToan"]')?.value || '').trim();
  const opt = document.getElementById('soDonHang')?.selectedOptions[0];
  const conNo = parseFloat(opt?.dataset.conno || '0');
  const tien = parseFloat(tienRaw);

  if (!hd) { showToast('Vui lòng chọn hóa đơn cần thanh toán.', false); return; }
  if (!ngay) { showToast('Vui lòng chọn ngày thanh toán.', false); return; }
  if (tienRaw === '' || Number.isNaN(tien) || tien <= 0) {
    showToast('Số tiền thanh toán phải lớn hơn 0 ₫.', false);
    return;
  }
  if (conNo > 0 && tien > conNo + 0.001) {
    showToast('Số tiền thanh toán vượt quá dư nợ hiện tại (' + fmtVnd(conNo) + ').', false);
    return;
  }

  try {
    const data = await sendAjax(new FormData(this));
    if (data.ok) {
      this.reset();
      refreshInvoicesSelect(data.invoices);
      renderPaymentHistory(data.payments);
    }
    showToast(data.message || 'Có lỗi xảy ra.', !!data.ok);
  } catch (err) { showToast('Lỗi kết nối máy chủ.', false); }
});

syncInvoiceInfo();
renderTable();
</script>