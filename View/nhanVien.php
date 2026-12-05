<?php
if (!defined('APP_ENTRY')) exit;
require_once __DIR__ . '/../Model/mNhanVien.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['suggest'] ?? '') === '1') {
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    try {
        $db = (new clsKetnoi())->moketnoi();
        requireOwner($db, (int)$_SESSION['user_id']);
        $result = ['code' => (new NhanVien($db))->suggestCode()];
    } catch (DomainException $failure) {
        http_response_code(403);
        $result = ['message' => $failure->getMessage()];
    } catch (Throwable $failure) {
        http_response_code(503);
        $result = ['message' => 'Không lấy được mã gợi ý. Bạn có thể tự nhập mã.'];
    }
    echo json_encode($result, JSON_UNESCAPED_UNICODE);
    exit;
}

$_SESSION['nhanvien_token'] ??= bin2hex(random_bytes(24));
$action = $_POST['action'] ?? $_GET['action'] ?? '';
$search = isset($_GET['search']);
$keyword = trim((string)($_GET['q'] ?? ''));
$state = (string)($_GET['state'] ?? '');
$values = $_POST + ['MaNV'=>'', 'HoTen'=>'', 'DiaChi'=>'', 'LuongCoBan'=>'', 'TrangThai'=>NhanVien::STATES[0]];
$rows = [];
$error = '';
try {
    $db = (new clsKetnoi())->moketnoi();
    $user = (int)$_SESSION['user_id'];
    requireOwner($db, $user);
    $staff = new NhanVien($db);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!in_array($action, ['add', 'edit', 'delete'], true)
            || !hash_equals($_SESSION['nhanvien_token'], (string)($_POST['token'] ?? ''))) {
            throw new DomainException('Yêu cầu không hợp lệ');
        }
        foreach ($_POST as $value) {
            if (!is_string($value)) throw new DomainException('Thông tin nhân viên không hợp lệ');
        }
        if ($action === 'edit' && !hash_equals(
            hash_hmac('sha256', ($_POST['original'] ?? '') . ':' . ($_POST['PhienBan'] ?? ''), $_SESSION['nhanvien_token']),
            $_POST['edit_token'] ?? ''
        )) {
            throw new DomainException('Thông tin cập nhật không hợp lệ');
        }
        $staff->save($action, $_POST, $user);
        setFlash('success', ['add'=>'Thêm', 'edit'=>'Cập nhật', 'delete'=>'Xóa'][$action] . ' nhân viên thành công');
        header('Location: ?page=nhanvien');
        exit;
    }
    if ($action === 'edit') {
        $values = $staff->find((string)($_GET['id'] ?? ''));
        $values['original'] = $values['MaNV'];
    }
    if ($search && (($keyword === '' && $state === '') || mb_strlen($keyword) > 255
        || ($state !== '' && !in_array($state, NhanVien::STATES, true)))) {
        throw new DomainException('Tiêu chí tìm kiếm nhân viên không hợp lệ');
    }
    $rows = $staff->search($keyword, $state);
} catch (Throwable $failure) {
    $error = $failure instanceof DomainException ? $failure->getMessage() : match ($action) {
        'add' => 'Không thể lưu nhân viên. Vui lòng thử lại',
        'edit' => 'Không thể cập nhật nhân viên. Vui lòng thử lại',
        'delete' => 'Không thể xóa nhân viên. Vui lòng thử lại',
        default => 'Không thể tìm kiếm nhân viên. Vui lòng thử lại',
    };
    if ($error === 'Bạn không có quyền thực hiện chức năng này') {
        http_response_code(403);
        echo '<div class="alert alert-error">' . e($error) . '</div>';
        return;
    }
    if ($error === 'Không tìm thấy nhân viên') $action = '';
    if (isset($staff) && !$search) {
        try { $rows = $staff->search('', ''); } catch (mysqli_sql_exception) {}
    }
}
?>
<?php if ($error): ?><div class="alert alert-error"><?=e($error)?></div><?php endif; ?>
<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="card">
<h2><?=$action === 'add' ? 'Thêm nhân viên' : 'Sửa nhân viên'?></h2>
<?php
$addressPending = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? ($_POST['BoSungDiaChiSau'] ?? '') === '1'
    : $action === 'edit' && trim($values['DiaChi'] ?? '') === '';
?>
<form method="post" id="staff-form">
    <input type="hidden" name="token" value="<?=e($_SESSION['nhanvien_token'])?>">
    <input type="hidden" name="action" value="<?=e($action)?>">
    <?php if ($action === 'edit'): ?>
        <input type="hidden" name="original" value="<?=e($values['original'] ?? '')?>">
        <input type="hidden" name="edit_token" value="<?=e(hash_hmac('sha256', ($values['original'] ?? '') . ':' . ($values['PhienBan'] ?? ''), $_SESSION['nhanvien_token']))?>">
        <input type="hidden" name="PhienBan" value="<?=e($values['PhienBan'] ?? '')?>">
    <?php endif; ?>
    <div class="form-grid">
        <div class="field">
            <label class="field">Mã nhân viên<input name="MaNV" required pattern="[A-Za-z0-9_\-]{1,20}" maxlength="20" onchange="this.value=this.value.trim()" value="<?=e($values['MaNV'])?>" <?=$action === 'edit' ? 'readonly' : ''?>></label>
            <?php if ($action === 'add'): ?>
                <button type="button" class="btn btn-light btn-sm" id="suggest-staff-code" style="align-self:flex-start">Gợi ý mã</button>
                <small id="staff-code-status" role="status"></small>
            <?php endif; ?>
        </div>
        <label class="field">Họ tên<input name="HoTen" required maxlength="120" value="<?=e($values['HoTen'])?>"></label>
        <div class="field">
            <label for="staff-address">Địa chỉ</label>
            <input id="staff-address" name="DiaChi" maxlength="255" value="<?=e($values['DiaChi'])?>" <?=$addressPending ? '' : 'required'?>>
            <label class="staff-address-later">
                <input type="checkbox" name="BoSungDiaChiSau" value="1" <?=$addressPending ? 'checked' : ''?>>
                Bổ sung địa chỉ sau
            </label>
        </div>
        <label class="field">Lương cơ bản (₫/tháng)<input name="LuongCoBan" type="text" inputmode="decimal" maxlength="24" pattern="[0-9]{1,16}([.,][0-9]{1,2})?|[0-9]{1,3}(\.[0-9]{3})+(,[0-9]{1,2})?" required value="<?=e($values['LuongCoBan'])?>"></label>
        <label class="field">Trạng thái<select name="TrangThai" required>
            <?php foreach (NhanVien::STATES as $option): ?><option <?=$option === $values['TrangThai'] ? 'selected' : ''?>><?=e($option)?></option><?php endforeach; ?>
        </select></label>
    </div>
    <div class="actions"><a class="btn btn-light" href="?page=nhanvien" id="cancel-staff">Hủy</a>
        <button class="btn btn-primary"><?=$action === 'add' ? 'Lưu' : 'Lưu thay đổi'?></button></div>
</form></div>
<?php endif; ?>
<div class="card">
<div class="section-head"><h2>Danh sách nhân viên</h2><a class="btn btn-primary" href="?page=nhanvien&amp;action=add">Thêm nhân viên</a></div>
<form method="get" id="staff-search" class="form-grid">
    <input type="hidden" name="page" value="nhanvien"><input type="hidden" name="search" value="1">
    <label class="field">Mã, họ tên hoặc địa chỉ<input name="q" value="<?=e($keyword)?>" maxlength="255"></label>
    <label class="field">Trạng thái<select name="state"><option value="">Tất cả trạng thái</option>
        <?php foreach (NhanVien::STATES as $option): ?><option <?=$option === $state ? 'selected' : ''?>><?=e($option)?></option><?php endforeach; ?>
    </select></label>
    <div class="actions"><button class="btn btn-primary">Tìm kiếm</button><a class="btn btn-light" href="?page=nhanvien">Xóa bộ lọc</a></div>
</form>
<div id="staff-results">
<?php if ($search && !$error): ?><p><?=$rows ? 'Tìm thấy ' . count($rows) . ' nhân viên phù hợp' : 'Không tìm thấy nhân viên phù hợp'?></p><?php endif; ?>
<div class="table-wrap"><table>
<thead><tr><th>Mã nhân viên</th><th>Họ tên</th><th>Địa chỉ</th><th>Lương cơ bản (₫/tháng)</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
<tbody><?php foreach ($rows as $row): ?><tr>
    <td><?=e($row['MaNV'])?></td><td><?=e($row['HoTen'])?></td><td><?=trim($row['DiaChi'] ?? '') === '' ? 'Chưa bổ sung' : e($row['DiaChi'])?></td>
    <td><?=$row['LuongCoBan'] === null ? 'Chưa cập nhật' : e(rtrim(rtrim(number_format((float)$row['LuongCoBan'], 2, ',', '.'), '0'), ','))?></td><td><?=e($row['TrangThai'])?></td>
    <td><a class="btn btn-light btn-sm" href="?page=nhanvien&amp;action=edit&amp;id=<?=e(rawurlencode($row['MaNV']))?>">Sửa</a>
        <form method="post" style="display:inline" onsubmit="return confirm('Xác nhận xóa nhân viên này?')">
            <input type="hidden" name="action" value="delete"><input type="hidden" name="MaNV" value="<?=e($row['MaNV'])?>">
            <input type="hidden" name="token" value="<?=e($_SESSION['nhanvien_token'])?>">
            <button class="btn btn-danger btn-sm">Xóa</button>
        </form></td>
</tr><?php endforeach; ?></tbody></table></div></div></div>
<script>
const staffForm = document.getElementById('staff-form');
let staffChanged = false;
const salaryInput = staffForm?.elements.LuongCoBan;
function formatStaffSalary() {
    const raw = salaryInput.value.trim();
    const grouped = /^[0-9]{1,3}(\.[0-9]{3})+(,[0-9]{1,2})?$/.test(raw);
    const normalized = (grouped ? raw.replaceAll('.', '') : raw).replace(',', '.');
    if (!/^[0-9]{1,16}(\.[0-9]{1,2})?$/.test(normalized)) return;
    const [integer, decimal = ''] = normalized.split('.');
    const whole = BigInt(integer).toLocaleString('vi-VN');
    const fractional = decimal.replace(/0+$/, '');
    salaryInput.value = fractional ? whole + ',' + fractional : whole;
}
if (salaryInput) {
    formatStaffSalary();
    salaryInput.addEventListener('blur', formatStaffSalary);
}
const suggestStaffCode = document.getElementById('suggest-staff-code');
suggestStaffCode?.addEventListener('click', async () => {
    const field = staffForm.elements.MaNV;
    const status = document.getElementById('staff-code-status');
    const initialValue = field.value;
    suggestStaffCode.disabled = true;
    status.textContent = 'Đang lấy mã gợi ý…';
    try {
        const response = await fetch('?page=nhanvien&suggest=1', { cache: 'no-store' });
        const result = await response.json();
        if (!response.ok || !result.code) throw Error(result.message);
        if (field.value === initialValue) {
            field.value = result.code;
            staffChanged = true;
            field.focus();
            status.textContent = 'Mã gợi ý ' + result.code;
        } else {
            status.textContent = 'Mã gợi ý ' + result.code + '. Bạn có thể nhập mã này nếu muốn.';
        }
    } catch (failure) {
        status.textContent = 'Không lấy được mã gợi ý. Bạn có thể tự nhập mã.';
    } finally {
        suggestStaffCode.disabled = false;
    }
});
if (staffForm) {
    const address = staffForm.elements.DiaChi;
    const later = staffForm.elements.BoSungDiaChiSau;
    later.addEventListener('change', () => {
        address.required = !later.checked;
    });
    address.addEventListener('input', () => {
        if (address.value.trim() && later.checked) {
            later.checked = false;
            address.required = true;
        }
    });
    staffForm.addEventListener('input', () => { staffChanged = true; });
}
staffForm?.addEventListener('submit', event => {
    staffForm.elements.MaNV.value = staffForm.elements.MaNV.value.trim();
    staffForm.elements.HoTen.value = staffForm.elements.HoTen.value.trim();
    staffForm.elements.DiaChi.value = staffForm.elements.DiaChi.value.trim();
    if (!staffForm.reportValidity()) event.preventDefault();
});
document.getElementById('cancel-staff')?.addEventListener('click', event => {
    if (staffChanged && !confirm('Hủy thông tin đang nhập?')) event.preventDefault();
});
const staffSearch = document.getElementById('staff-search');
staffSearch.addEventListener('submit', event => {
    if (!staffSearch.elements.q.value.trim() && !staffSearch.elements.state.value) {
        event.preventDefault();
        document.getElementById('staff-results').textContent = 'Nhập từ khóa hoặc chọn trạng thái cụ thể.';
    }
});
</script>
