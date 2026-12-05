<?php
if (!defined('APP_ENTRY')) { http_response_code(403); exit; }
require_once __DIR__ . '/../Controller/cKhachHang.php';
$_SESSION['csrf_them_kh'] ??= bin2hex(random_bytes(32));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_them_kh'], $token)) {
        http_response_code(403);
        $error = 'Phiên gửi biểu mẫu không hợp lệ. Vui lòng thử lại.';
    } else {
        $res = (new clsCKhachHang())->themKhachHang($_POST);
        if ($res['ok']) {
            unset($_SESSION['csrf_them_kh']);
            setFlash('success', $res['message']);
            header('Location: index.php?page=donban&kh='.rawurlencode($res['ma']), true, 303);
            exit;
        }
        $error = $res['message'];
    }
}
$old = static function ($key, $default = '') {
    return e(is_string($_POST[$key] ?? null) ? $_POST[$key] : $default);
};
?>
<?php if ($error): ?>
<div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>
<div class="card">
    <div class="section-head">
        <div><h2>Thông tin khách hàng mới</h2><p>Mã khách hàng tự sinh khi lưu.</p></div>
        <a class="btn btn-light" href="index.php?page=donban">← Quay lại</a>
    </div>
    <form method="post" action="index.php?page=themkhachhang">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_them_kh']) ?>">
        <div class="form-grid">
            <div class="field">
                <label>Mã khách hàng</label>
                <input class="code-input" value="Tự động sinh" readonly>
            </div>
            <div class="field">
                <label for="LoaiKH">Loại khách hàng *</label>
                <select id="LoaiKH" name="LoaiKH" required>
                    <option value="">-- Chọn loại khách hàng --</option>
                    <?php foreach (clsCKhachHang::CHINH_SACH_NO as $loai => $cs): ?>
                        <option value="<?= e($loai) ?>"
                            data-han-no="<?= e((string)$cs['HanNo']) ?>"
                            data-han-muc-no="<?= e($cs['HanMucNo']) ?>"
                            <?= ($_POST['LoaiKH'] ?? '') === $loai ? 'selected' : '' ?>>
                            <?= e($loai) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="TenKH">Tên khách hàng *</label>
                <input id="TenKH" name="TenKH" type="text" maxlength="141"
                       placeholder="VD: An Phát, Đại An"
                       value="<?= $old('TenKH') ?>" required>
            </div>
            <div class="field">
                <label for="DienThoai">Điện thoại *</label>
                <input id="DienThoai" name="DienThoai" type="tel" inputmode="numeric" maxlength="10" minlength="10"
                       pattern="0[0-9]{9}" title="Bắt đầu bằng 0 và có đúng 10 chữ số"
                       placeholder="VD: 0901234567"
                       value="<?= $old('DienThoai') ?>" required>
            </div>
            <div class="field" style="grid-column: 1 / -1;">
                <label for="DiaChi">Địa chỉ *</label>
                <input id="DiaChi" name="DiaChi" maxlength="255"
                       value="<?= $old('DiaChi') ?>" required>
            </div>
            <div class="field">
                <label for="HanNo">Hạn nợ (ngày)</label>
                <input id="HanNo" type="text" readonly placeholder="Chọn loại khách hàng">
            </div>
            <div class="field">
                <label for="HanMucNo">Hạn mức nợ (VNĐ)</label>
                <input id="HanMucNo" type="text" readonly placeholder="Chọn loại khách hàng">
            </div>
        </div>
        <p style="color:#64748b; font-size:13px;">Hạn nợ và hạn mức nợ được tự động áp dụng theo loại khách hàng.</p>
        <div class="actions">
            <a class="btn btn-light" href="index.php?page=donban">Hủy bỏ</a>
            <button type="submit" class="btn btn-primary">Lưu khách hàng</button>
        </div>
    </form>
</div>

<script>
(function () {
    const loaiKH = document.getElementById('LoaiKH');
    const hanNo = document.getElementById('HanNo');
    const hanMucNo = document.getElementById('HanMucNo');
    const formatVND = new Intl.NumberFormat('vi-VN');

    function capNhatChinhSachNo() {
        const option = loaiKH.options[loaiKH.selectedIndex];
        hanNo.value = option?.dataset.hanNo ?? '';
        const muc = option?.dataset.hanMucNo;
        hanMucNo.value = muc ? formatVND.format(Number(muc)) : '';
    }

    loaiKH.addEventListener('change', capNhatChinhSachNo);
    capNhatChinhSachNo();
})();
</script>
