(() => {
    const { stock, waiting, rows, submitted } = JSON.parse(document.getElementById('purchaseData').textContent);
    const form = document.getElementById('frmPurchase');
    const lines = document.getElementById('dnLines');
    const template = document.getElementById('purchaseLineTemplate');
    const warehouse = document.getElementById('dnKho');
    const vendor = document.getElementById('dnVendor');
    const catalogStatus = document.getElementById('dnCatalogStatus');
    const suggestionStatus = document.getElementById('dnSuggestionStatus');
    const mergeStatus = document.getElementById('dnMergeStatus');
    const payment = document.getElementById('dnPayment');
    const discount = document.getElementById('dnDiscount');
    const tax = document.getElementById('dnTax');
    const empty = document.getElementById('dnEmpty');
    const lineError = document.getElementById('dnLineError');
    const updateLine = new Map();
    const number = new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 2 });
    const currency = value => number.format(value) + ' ₫';
    const round = value => Math.round((value + Number.EPSILON) * 100) / 100;
    let savedDiscount = discount.readOnly ? discount.dataset.immediateDefault : discount.value;

    function updateTotals() {
        const goods = [...updateLine.values()].reduce((total, line) => total + line.amount(), 0);
        const discountValue = round(goods * Number(discount.value) / 100);
        const taxValue = round((goods - discountValue) * Number(tax.value) / 100);
        document.getElementById('dnGoods').textContent = currency(goods);
        document.getElementById('dnDiscountAmount').textContent = currency(-discountValue);
        document.getElementById('dnTaxAmount').textContent = currency(taxValue);
        document.getElementById('dnTotal').textContent = currency(goods - discountValue + taxValue);
        empty.hidden = updateLine.size > 0;
        suggestionStatus.hidden = ![...updateLine.values()].some(line => line.hasSuggestion());
    }

    function parsePrice(value) {
        const text = value.trim();
        if (/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/.test(text)) {
            return text.replaceAll('.', '').replace(',', '.');
        }
        return /^\d+([.,]\d{1,2})?$/.test(text) ? text.replace(',', '.') : '';
    }

    function addLine(data = {}) {
        const line = template.content.firstElementChild.cloneNode(true);
        const product = line.querySelector('[name="MaHang[]"]');
        const demand = line.querySelector('[name="NhuCau[]"]');
        const quantity = line.querySelector('[name="SoLuongDat[]"]');
        const price = line.querySelector('[name="GiaDuKien[]"]');
        const priceInput = line.querySelector('[data-price-input]');
        const reason = line.querySelector('[name="LyDoDat[]"]');
        const shortageNotice = line.querySelector('[data-shortage]');
        const reasonField = line.querySelector('[data-reason]');
        const useSuggested = line.querySelector('[data-use-suggested]');
        let manual = Boolean(data.MaHang);
        let suggested = null;

        product.value = data.MaHang || '';
        demand.value = data.NhuCau ?? '';
        quantity.value = data.SoLuongDat ?? '';
        function setPrice(value, formatDisplay) {
            const parsed = parsePrice(value);
            const amount = Number(parsed);
            const valid = parsed !== '' && Number.isFinite(amount) && amount > 0;
            price.value = valid ? parsed : '';
            priceInput.setCustomValidity(!value || valid ? '' : 'Nhập đơn giá lớn hơn 0, tối đa 2 chữ số thập phân.');
            if (formatDisplay) priceInput.value = valid ? number.format(amount) : value;
        }

        setPrice(data.GiaDuKien ?? '', true);
        reason.value = data.LyDoDat ?? '';
        if (data.MaHang && !product.value) {
            product.setCustomValidity('Mặt hàng không còn hợp lệ. Vui lòng chọn lại.');
        }

        function amount() {
            return product.value ? round(Number(quantity.value) * Number(price.value)) : 0;
        }

        function refresh() {
            const stockKnown = Boolean(product.value && warehouse.value);
            const available = Number(stock[warehouse.value]?.[product.value] ?? 0);
            const incoming = Number(waiting[warehouse.value]?.[product.value] ?? 0);
            const unit = product.selectedOptions[0]?.dataset.unit;
            const quantityText = value => unit ? number.format(value) + ' ' + unit : number.format(value);
            suggested = stockKnown && demand.validity.valid
                ? Math.ceil(Math.max(0, round(Number(demand.value) - available - incoming)))
                : null;
            if (!manual) quantity.value = suggested > 0 ? suggested : '';
            quantity.placeholder = suggested === 0 ? 'Nhập nếu vẫn đặt' : 'Số lượng';
            line.querySelector('[data-stock]').textContent = stockKnown ? quantityText(available) : '—';
            line.querySelector('[data-waiting]').textContent = stockKnown ? quantityText(incoming) : '—';
            line.querySelector('[data-suggested]').textContent = suggested === null ? '–' : quantityText(suggested);
            useSuggested.hidden = !(suggested > 0 && Number(quantity.value) !== suggested);
            const remaining = suggested !== null && quantity.validity.valid
                ? round(Number(demand.value) - available - incoming - Number(quantity.value))
                : 0;
            shortageNotice.hidden = remaining <= 0;
            shortageNotice.textContent = remaining > 0
                ? 'Còn thiếu ' + quantityText(remaining) + '. Đặt ' + quantityText(suggested) + ' để đủ nhu cầu.'
                : '';
            reason.required = suggested === 0 && Number(quantity.value) > 0;
            reasonField.hidden = !reason.required;
            if (!reason.required) {
                reason.value = '';
                reason.setCustomValidity('');
            }
            else reason.setCustomValidity(reason.value.trim() ? '' : 'Vui lòng nhập lý do đặt thêm.');
            line.querySelector('[data-line-total]').textContent = currency(amount());
        }

        product.addEventListener('change', () => {
            product.setCustomValidity('');
            setPrice(product.selectedOptions[0].dataset.price ?? '', true);
            reason.value = '';
            manual = false;
            refresh();
            updateTotals();
        });
        quantity.addEventListener('input', () => {
            manual = true;
            refresh();
            updateTotals();
        });
        quantity.addEventListener('blur', () => {
            const matching = [...updateLine.entries()].find(([other, item]) =>
                other !== line && product.value && item.product.value === product.value &&
                Number(item.price.value) === Number(price.value) && item.priceInput.validity.valid && item.quantity.validity.valid &&
                item.demand.validity.valid && item.reason.validity.valid
            );
            if (!matching || !priceInput.validity.valid || !quantity.validity.valid || !demand.validity.valid || !reason.validity.valid) return;
            const [, item] = matching;
            item.quantity.value = round(Number(item.quantity.value) + Number(quantity.value));
            item.demand.value = Math.max(Number(item.demand.value), Number(demand.value));
            item.reason.value ||= reason.value;
            item.quantity.dispatchEvent(new Event('input'));
            updateLine.delete(line);
            line.remove();
            mergeStatus.textContent = 'Đã gộp ' + product.value + ' vào một dòng, số lượng đặt ' + item.quantity.value + '.';
            mergeStatus.hidden = false;
            updateTotals();
        });
        priceInput.addEventListener('input', () => {
            setPrice(priceInput.value, false);
            refresh();
            updateTotals();
        });
        priceInput.addEventListener('blur', () => setPrice(priceInput.value, true));
        for (const field of [demand, reason]) {
            field.addEventListener('input', () => {
                refresh();
                updateTotals();
            });
        }
        useSuggested.addEventListener('click', () => {
            manual = false;
            refresh();
            updateTotals();
            quantity.focus();
        });
        line.querySelector('[data-remove]').addEventListener('click', () => {
            const next = line.nextElementSibling ?? line.previousElementSibling;
            updateLine.delete(line);
            line.remove();
            updateTotals();
            (next?.querySelector('select') ?? document.getElementById('dnAdd')).focus();
        });

        updateLine.set(line, { refresh, amount, product, quantity, demand, price, priceInput, reason, hasSuggestion: () => suggested !== null });
        lines.appendChild(line);
        lineError.hidden = true;
        refresh();
        updateTotals();
        return product;
    }

    document.getElementById('dnAdd').addEventListener('click', () => addLine().focus());
    const updateCatalogStatus = () => { catalogStatus.hidden = !vendor.value || !warehouse.value; };
    vendor.addEventListener('change', updateCatalogStatus);
    warehouse.addEventListener('change', () => {
        updateCatalogStatus();
        updateLine.forEach(line => line.refresh());
        updateTotals();
    });
    payment.addEventListener('change', () => {
        const canEditDiscount = payment.value === 'Trả ngay';
        if (!canEditDiscount && !discount.readOnly) savedDiscount = discount.value;
        if (canEditDiscount && discount.readOnly) discount.value = savedDiscount;
        discount.readOnly = !canEditDiscount;
        if (!canEditDiscount) discount.value = '0';
        document.getElementById('dnDiscountNote').hidden = canEditDiscount;
        updateTotals();
    });
    discount.addEventListener('input', updateTotals);
    tax.addEventListener('input', updateTotals);
    form.addEventListener('submit', event => {
        if (updateLine.size > 0) return;
        event.preventDefault();
        lineError.textContent = 'Đơn đặt nhập phải có ít nhất một mặt hàng.';
        lineError.hidden = false;
        document.getElementById('dnAdd').focus();
    });

    if (rows.length > 0) rows.forEach(addLine);
    else if (!submitted) addLine();
    updateCatalogStatus();
    payment.dispatchEvent(new Event('change'));
})();
