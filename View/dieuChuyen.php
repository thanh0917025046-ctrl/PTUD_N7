
<?php
if (!defined('APP_ENTRY')) {
    http_response_code(403);
    exit;
}

include_once __DIR__ . '/../Controller/cDieuChuyen.php';

$c = new clsCDieuChuyen();

$error = '';
$posted = $_SERVER['REQUEST_METHOD'] === 'POST';

// ==========================================
// 1. XỬ LÝ LƯU PHIẾU
// ==========================================

if ($posted && ($_POST['uc_action'] ?? '') === 'save_transfer') {

    $res = $c->luuPhieu($_POST);

    if (!empty($res['ok'])) {
        setFlash('success', $res['message']);
        header('Location: index.php?page=dieuchuyen');
        exit;
    }

    $error = $res['message'];
}

// ==========================================
// 2. KHÔI PHỤC DỮ LIỆU ĐÃ NHẬP
// ==========================================

$values = [];

foreach (['MaPhieuDC', 'MaKhoXuat', 'MaKhoNhap', 'GhiChu'] as $key) {
    $values[$key] = is_string($_POST[$key] ?? null)
        ? $_POST[$key]
        : '';
}

$dcPost = [];

if (is_array($_POST['MaHang'] ?? null)) {

    foreach (array_slice($_POST['MaHang'], 0, 200, true) as $i => $id) {

        $q = is_array($_POST['SoLuong'] ?? null)
            ? ($_POST['SoLuong'][$i] ?? '')
            : '';

        $price = is_array($_POST['DonGia'] ?? null)
            ? ($_POST['DonGia'][$i] ?? '')
            : '';

        if (is_string($id)) {
            $dcPost[] = [
                'MaHang' => $id,
                'SoLuong' => is_string($q) ? $q : '',
                'DonGia' => is_string($price) ? $price : ''
            ];
        }
    }
}

// ==========================================
// 3. LẤY DỮ LIỆU TỪ DATABASE
// ==========================================

$warehouses = [];
$raw = [];
$recent = [];
$preview = '';

try {

    $warehouses = $c->layKho();
    $raw = $c->layHangVaTon();
    $recent = $c->layPhieuGanDay();
    $preview = $c->taoMaPreview();

} catch (Throwable $e) {

    error_log('DieuChuyen catalog: ' . $e->getMessage());

    $error = $error ?: 'Không tải được danh mục kho/hàng. Vui lòng kiểm tra kết nối và thử lại.';
}

// ==========================================
// 4. TẠO TOKEN PHIÊN LẬP PHIẾU
// ==========================================

$token = is_string($_POST['dc_token'] ?? null)
    ? $_POST['dc_token']
    : '';

if (
    $token === '' ||
    !isset($_SESSION['dc_drafts'][$token])
) {

    $token = bin2hex(random_bytes(32));

    $_SESSION['dc_drafts'] = array_slice(
        $_SESSION['dc_drafts'] ?? [],
        -19,
        null,
        true
    );

    $_SESSION['dc_drafts'][$token] = true;
}

// ==========================================
// 5. XỬ LÝ DANH SÁCH HÀNG HÓA VÀ TỒN KHO
// ==========================================

$products = [];
$stocks = [];

foreach ($raw as $r) {

    $products[$r['MaHang']] = [
        'MaHang' => $r['MaHang'],
        'TenHang' => $r['TenHang'],
        'DonViTinh' => $r['DonViTinh'],
        'GiaNhapMacDinh' => $r['GiaNhapMacDinh']
    ];

    if ($r['MaKho'] !== null) {

        $stocks[$r['MaKho']][$r['MaHang']] =
            (float)$r['SoLuongTon'];
    }
}

$products = array_values($products);

// Kho mặc định.

$source = $posted
    ? $values['MaKhoXuat']
    : ($warehouses[0]['MaKho'] ?? '');

$target = $posted
    ? $values['MaKhoNhap']
    : ($warehouses[1]['MaKho'] ?? '');

// Cờ mã hóa JSON an toàn.

$jsonFlags =
    JSON_UNESCAPED_UNICODE |
    JSON_HEX_TAG |
    JSON_HEX_AMP |
    JSON_HEX_APOS |
    JSON_HEX_QUOT;
?>

<!-- ======================================
     THÔNG BÁO LỖI
====================================== -->

<?php if ($error): ?>

    <div class="alert alert-error">
        <?= e($error) ?>
    </div>

<?php endif; ?>


<!-- ======================================
     FORM LẬP PHIẾU ĐIỀU CHUYỂN
====================================== -->

<form method="post" id="frmTransfer">

    <input
        type="hidden"
        name="uc_action"
        value="save_transfer"
    >

    <input
        type="hidden"
        name="dc_token"
        value="<?= e($token) ?>"
    >

    <!-- ==================================
         1. THÔNG TIN CHUNG
    =================================== -->

    <div class="card">

        <div class="section-head">

            <div>
                <h2>1. Thông tin chung phiếu điều chuyển</h2>

                <p>
                    Mã phiếu và ngày điều chuyển được hệ thống quản lý.
                </p>
            </div>

        </div>

        <div class="form-grid">

            <div class="field">

                <label>Mã phiếu điều chuyển</label>

                <input
                    class="code-input"
                    name="MaPhieuDC"
                    value="<?= e($values['MaPhieuDC'] ?: $preview) ?>"
                    readonly
                >

            </div>


            <div class="field">

                <label>Ngày điều chuyển</label>

                <input
                    value="<?= e((new DateTimeImmutable(
                        'now',
                        new DateTimeZone('Asia/Ho_Chi_Minh')
                    ))->format('Y-m-d')) ?>"
                    readonly
                >

            </div>


            <div class="field">

                <label>Kho xuất *</label>

                <select
                    name="MaKhoXuat"
                    id="dcSource"
                    required
                >

                    <option value="">-- Chọn kho xuất --</option>

                    <?php foreach ($warehouses as $k): ?>

                        <option
                            value="<?= e($k['MaKho']) ?>"
                            <?= $source === $k['MaKho'] ? 'selected' : '' ?>
                        >

                            <?= e($k['MaKho'] . ' - ' . $k['TenKho']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <div class="field">

                <label>Kho nhập *</label>

                <select
                    name="MaKhoNhap"
                    id="dcTarget"
                    required
                >

                    <option value="">-- Chọn kho nhập --</option>

                    <?php foreach ($warehouses as $k): ?>

                        <option
                            value="<?= e($k['MaKho']) ?>"
                            <?= $target === $k['MaKho'] ? 'selected' : '' ?>
                        >

                            <?= e($k['MaKho'] . ' - ' . $k['TenKho']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <div class="field" style="grid-column:1/-1">

                <label>Ghi chú</label>

                <textarea
                    maxlength="500"
                    name="GhiChu"
                    placeholder="Ghi chú điều chuyển (nếu có)"
                ><?= e($values['GhiChu']) ?></textarea>

            </div>

        </div>

    </div>


    <!-- ==================================
         2. CHI TIẾT HÀNG HÓA
    =================================== -->

    <div class="card">

        <div class="section-head">

            <div>

                <h2>2. Chi tiết hàng hóa xuất chuyển</h2>

                <p>
                    Số lượng phải là số nguyên dương và không vượt tồn kho.
                </p>

            </div>

            <button
                type="button"
                class="btn btn-primary"
                id="dcAdd"
            >
                + Thêm dòng
            </button>

        </div>


        <div class="table-wrap">

            <table>

                <thead>

                    <tr>
                        <th>STT</th>
                        <th>Mã hàng</th>
                        <th>ĐVT</th>
                        <th>Tồn kho xuất</th>
                        <th>Số lượng chuyển</th>
                        <th>Đơn giá</th>
                        <th class="text-right">Thành tiền</th>
                        <th></th>
                    </tr>

                </thead>

                <tbody id="dcBody"></tbody>

            </table>

        </div>


        <!-- TỔNG TIỀN -->

        <div class="finance-box">

            <div class="finance-total">

                <span>TỔNG GIÁ TRỊ PHIẾU CHUYỂN</span>

                <span id="dcTotal">0 ₫</span>

            </div>

        </div>


        <!-- NÚT CHỨC NĂNG -->

        <div class="actions">

            <button
                type="button"
                class="btn btn-light"
                onclick="if(confirmAction('Hủy thao tác lập phiếu?')) location.href='index.php?page=dieuchuyen'"
            >
                Hủy
            </button>


            <button
                type="submit"
                class="btn btn-primary"
                id="dcSave"
            >
                Xác nhận lưu phiếu
            </button>

        </div>

    </div>

</form>


<!-- ======================================
     3. DANH SÁCH PHIẾU GẦN ĐÂY
====================================== -->

<div class="card">

    <div class="section-head">

        <div>
            <h2>Phiếu điều chuyển gần đây</h2>
        </div>

    </div>


    <div class="table-wrap">

        <table>

            <thead>

                <tr>
                    <th>Mã phiếu</th>
                    <th>Ngày</th>
                    <th>Kho xuất</th>
                    <th>Kho nhập</th>
                    <th class="text-right">Tổng giá trị</th>
                    <th>Trạng thái</th>
                </tr>

            </thead>


            <tbody>

                <?php if (!$recent): ?>

                    <tr>

                        <td colspan="6" class="empty-state">
                            Chưa có phiếu điều chuyển.
                        </td>

                    </tr>

                <?php endif; ?>


                <?php foreach ($recent as $r): ?>

                    <tr>

                        <td class="text-blue">
                            <?= e($r['MaPhieuDC']) ?>
                        </td>

                        <td>
                            <?= e($r['NgayDieuChuyen']) ?>
                        </td>

                        <td>
                            <?= e($r['KhoXuat']) ?>
                        </td>

                        <td>
                            <?= e($r['KhoNhap']) ?>
                        </td>

                        <td class="text-right">
                            <b><?= money($r['TongGiaTri']) ?></b>
                        </td>

                        <td>
                            <span class="badge badge-green">
                                <?= e($r['TrangThai']) ?>
                            </span>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</div>


<!-- ======================================
     4. JAVASCRIPT XỬ LÝ HÀNG HÓA
====================================== -->

<script>

// Dữ liệu hàng hóa từ PHP.

const DC_PRODUCTS = <?= json_encode($products, $jsonFlags) ?>;

const DC_STOCKS = <?= json_encode($stocks, $jsonFlags) ?>;

const DC_POST = <?= json_encode($dcPost, $jsonFlags) ?>;


// Danh sách dòng hàng hiện tại.

let dcRows = DC_POST.map(x => ({ ...x }));


const dcBody = document.getElementById('dcBody');

const dcSource = document.getElementById('dcSource');

const dcTarget = document.getElementById('dcTarget');

const dcTotal = document.getElementById('dcTotal');


// ==========================================
// 4.1. LẤY TỒN KHO
// ==========================================

function dcStock(maHang) {

    const maKho = dcSource.value;

    return Number(
        DC_STOCKS[maKho]?.[maHang] || 0
    );
}


// ==========================================
// 4.2. TÌM HÀNG HÓA CÓ TỒN KHO
// ==========================================

function firstStockProduct() {

    return DC_PRODUCTS.find(p => {

        return dcStock(p.MaHang) > 0 &&
            !dcRows.some(r => r.MaHang === p.MaHang);

    });

}


// ==========================================
// 4.3. TÍNH THÀNH TIỀN
// ==========================================

function dcAmount(row) {

    const quantity = Number(row.SoLuong);

    const price = Number(row.DonGia);

    if (
        !Number.isFinite(quantity) ||
        !Number.isFinite(price)
    ) {
        return 0;
    }

    return quantity * Math.round(price * 100);
}


// ==========================================
// 4.4. TÍNH TỔNG GIÁ TRỊ
// ==========================================

function dcTotals() {

    let total = 0;

    dcRows.forEach((row, index) => {

        const amount = dcAmount(row);

        total += amount;

        const cell = dcBody.children[index]
            ?.querySelector('[data-amount]');

        if (cell) {
            cell.textContent = formatMoney(amount / 100);
        }

    });

    dcTotal.textContent = formatMoney(total / 100);

}


// ==========================================
// 4.5. HIỂN THỊ DANH SÁCH HÀNG HÓA
// ==========================================

function renderDc() {

    dcBody.innerHTML = '';

    if (dcRows.length === 0) {

        dcBody.innerHTML = `
            <tr>
                <td colspan="8" class="empty-state">
                    Chưa có mặt hàng.
                    Nhấn Thêm dòng để chọn hàng có tồn tại kho xuất.
                </td>
            </tr>
        `;

    }


    dcRows.forEach((row, index) => {

        const available = DC_PRODUCTS.filter(product => {

            return dcStock(product.MaHang) > 0 ||
                product.MaHang === row.MaHang;

        });


        let options = available.map(product => {

            return `
                <option
                    value="${escapeHtml(product.MaHang)}"
                    ${product.MaHang === row.MaHang ? 'selected' : ''}
                >
                    ${escapeHtml(product.MaHang + ' - ' + product.TenHang)}
                </option>
            `;

        }).join('');


        if (!available.some(p => p.MaHang === row.MaHang)) {

            options = `
                <option value="${escapeHtml(row.MaHang)}" selected>
                    ${escapeHtml(row.MaHang)} (không còn khả dụng)
                </option>
            ` + options;

        }


        const product = DC_PRODUCTS.find(
            p => p.MaHang === row.MaHang
        );

        const stock = dcStock(row.MaHang);


        dcBody.insertAdjacentHTML('beforeend', `

            <tr>

                <td class="text-center">
                    ${index + 1}
                </td>


                <td>

                    <select
                        class="table-input select-wide"
                        name="MaHang[]"
                        onchange="dcField(${index}, 'MaHang', this.value, true)"
                        required
                    >

                        <option value="">
                            -- Chọn hàng hóa --
                        </option>

                        ${options}

                    </select>

                </td>


                <td>
                    ${escapeHtml(product?.DonViTinh || '')}
                </td>


                <td class="text-center">

                    <span class="badge ${stock > 0 ? 'badge-blue' : 'badge-red'}">
                        ${stock}
                    </span>

                </td>


                <td>

                    <input
                        required
                        class="table-input"
                        type="number"
                        min="1"
                        step="1"
                        max="${Math.min(stock, 999999999)}"
                        name="SoLuong[]"
                        value="${escapeHtml(row.SoLuong)}"
                        oninput="dcField(${index}, 'SoLuong', this.value)"
                    >

                </td>


                <td>

                    <input
                        required
                        class="table-input"
                        type="number"
                        min="0"
                        max="999999999999.99"
                        step="0.01"
                        name="DonGia[]"
                        value="${escapeHtml(row.DonGia)}"
                        oninput="dcField(${index}, 'DonGia', this.value)"
                    >

                </td>


                <td class="text-right text-blue" data-amount></td>


                <td>

                    <button
                        type="button"
                        class="btn btn-danger btn-sm"
                        onclick="dcDelete(${index})"
                    >
                        Xóa
                    </button>

                </td>

            </tr>

        `);

    });


    dcTotals();

}


// ==========================================
// 4.6. CẬP NHẬT DỮ LIỆU DÒNG HÀNG
// ==========================================

function dcField(index, field, value, productChanged = false) {

    dcRows[index][field] = value;

    if (productChanged) {

        const product = DC_PRODUCTS.find(
            p => p.MaHang === value
        );

        if (product) {

            dcRows[index].DonGia =
                product.GiaNhapMacDinh ?? '';

            dcRows[index].SoLuong = 1;

        }

        renderDc();

    } else {

        dcTotals();

    }

}


// ==========================================
// 4.7. XÓA DÒNG HÀNG
// ==========================================

function dcDelete(index) {

    dcRows.splice(index, 1);

    renderDc();

}


// ==========================================
// 4.8. THÊM DÒNG HÀNG
// ==========================================

function addDc() {

    if (dcRows.length >= 200) {

        alert('Tối đa 200 dòng hàng.');

        return;

    }


    const product = firstStockProduct();

    if (!product) {

        alert(
            'Không còn mặt hàng có tồn chưa được thêm tại kho xuất.'
        );

        return;

    }


    dcRows.push({

        MaHang: product.MaHang,

        SoLuong: 1,

        DonGia: product.GiaNhapMacDinh ?? ''

    });


    renderDc();

}


// ==========================================
// 4.9. SỰ KIỆN NÚT THÊM DÒNG
// ==========================================

document.getElementById('dcAdd')
    .addEventListener('click', addDc);


// ==========================================
// 4.10. ĐỔI KHO XUẤT
// ==========================================

let dcPreviousSource = dcSource.value;


dcSource.addEventListener('change', event => {

    if (
        dcRows.length > 0 &&
        !confirmAction(
            'Đổi kho xuất sẽ xóa các dòng hàng đang nhập. Tiếp tục?'
        )
    ) {

        event.target.value = dcPreviousSource;

        return;

    }


    dcPreviousSource = event.target.value;

    dcRows = [];

    renderDc();

});


// ==========================================
// 4.11. KIỂM TRA KHO TRƯỚC KHI LƯU
// ==========================================

document.getElementById('frmTransfer')
    .addEventListener('submit', event => {

        let error = '';

        const seen = new Set();


        if (dcRows.length === 0) {

            error = 'Vui lòng thêm ít nhất một mặt hàng.';

        }


        if (
            dcSource.value === '' ||
            dcTarget.value === ''
        ) {

            error = 'Vui lòng chọn kho xuất và kho nhập.';

        }


        if (dcSource.value === dcTarget.value) {

            error = 'Kho xuất và kho nhập không được trùng nhau.';

        }


        for (const row of dcRows) {

            if (seen.has(row.MaHang)) {

                error = 'Mặt hàng bị thêm trùng.';

            }

            seen.add(row.MaHang);


            if (
                !/^[0-9]{1,9}$/.test(String(row.SoLuong)) ||
                Number(row.SoLuong) <= 0
            ) {

                error = 'Số lượng phải là số nguyên dương, tối đa 9 chữ số.';

            }


            if (Number(row.SoLuong) > dcStock(row.MaHang)) {

                error = 'Số lượng xuất vượt quá tồn kho hiện tại: ' + row.MaHang;

            }


            if (
                !/^[0-9]{1,12}(\.[0-9]{1,2})?$/.test(String(row.DonGia))
            ) {

                error = 'Đơn giá không hợp lệ (tối đa 2 số lẻ).';

            }

        }


        const total = dcRows.reduce(
            (sum, row) => sum + dcAmount(row),
            0
        );


        if (total > 9000000000000000) {

            error = 'Tổng giá trị phiếu vượt giới hạn cho phép.';

        }


        if (error !== '') {

            event.preventDefault();

            alert(error);

            return;

        }


        // Tránh nhấn lưu nhiều lần.

        const saveButton = document.getElementById('dcSave');

        saveButton.disabled = true;

        saveButton.textContent = 'Đang lưu phiếu...';

    });


// ==========================================
// 4.12. KHỞI TẠO GIAO DIỆN
// ==========================================

renderDc();

</script>
