'use strict';
// Category/need/brand links use GET and work without JS. Advanced choices submit together.
const sortForm = document.getElementById('catalog-sort-form');
if (sortForm) {
    sortForm.addEventListener('change', event => {
        if (event.target.name === 'sort') sortForm.requestSubmit();
    });
}
const advancedFilter = document.getElementById('catalog-advanced');
if (advancedFilter) {
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && advancedFilter.open) {
            advancedFilter.open = false;
            advancedFilter.querySelector('summary').focus();
        }
    });
}

// The two thumbs and text inputs share a single draft range. PHP validates again on GET.
const priceDetails = document.getElementById('catalog-price');
const priceForm = document.getElementById('catalog-price-form');
if (priceDetails && priceForm) {
    const minField = document.getElementById('price-min');
    const maxField = document.getElementById('price-max');
    const minRange = document.getElementById('price-range-min');
    const maxRange = document.getElementById('price-range-max');
    const slider = document.getElementById('catalog-price-slider');
    const fill = document.getElementById('catalog-price-fill');
    const close = document.getElementById('catalog-price-close');
    const baseCap = Number(priceForm.dataset.cap);
    const limit = 9999999999999;
    const parsePrice = value => {
        const text = String(value).trim();
        if (!/^(?:\d{1,13}|\d{1,3}(?:\.\d{3}){1,4})$/.test(text)) return null;
        const number = Number(text.replace(/\./g, ''));
        return Number.isSafeInteger(number) && number <= limit ? number : null;
    };
    const format = value => value.toLocaleString('vi-VN', {maximumFractionDigits:0});
    let low = parsePrice(minField.value) ?? 0;
    let high = parsePrice(maxField.value) ?? baseCap;
    const initial = [low, high];
    function render(updateFields = true) {
        const cap = Math.max(1, baseCap, high, low);
        minRange.max = maxRange.max = String(cap);
        minRange.value = String(low); maxRange.value = String(high);
        fill.style.left = `${100 * low / cap}%`;
        fill.style.width = `${100 * (high-low) / cap}%`;
        // If both thumbs overlap, either can still be adjusted with keyboard or fields.
        minRange.style.zIndex = low === cap ? '3' : '1';
        maxRange.style.zIndex = '2';
        minRange.setAttribute('aria-valuetext', `${format(low)} đồng`);
        maxRange.setAttribute('aria-valuetext', `${format(high)} đồng`);
        if (updateFields) { minField.value = format(low); maxField.value = format(high); }
    }
    function readFields() {
        let a = minField.value.trim() === '' ? 0 : parsePrice(minField.value);
        let b = maxField.value.trim() === '' ? Math.max(baseCap, a ?? 0) : parsePrice(maxField.value);
        minField.setCustomValidity(a === null ? 'Nhập số tiền nguyên hợp lệ.' : '');
        maxField.setCustomValidity(b === null ? 'Nhập số tiền nguyên hợp lệ.' : '');
        if (a === null || b === null) return false;
        // Keep both endpoints valid even when manually entered in reverse order.
        [low, high] = a <= b ? [a, b] : [b, a];
        return true;
    }
    function restore() {
        [low, high] = initial;
        minField.setCustomValidity(''); maxField.setCustomValidity('');
        render();
    }
    function dismiss(focus = false) {
        priceDetails.open = false; restore();
        if (focus) priceDetails.querySelector('summary').focus();
    }
    minRange.addEventListener('input', () => {
        low = Math.min(Number(minRange.value), high); minField.setCustomValidity(''); maxField.setCustomValidity(''); render();
    });
    maxRange.addEventListener('input', () => {
        high = Math.max(Number(maxRange.value), low); minField.setCustomValidity(''); maxField.setCustomValidity(''); render();
    });
    [minField,maxField].forEach(field => {
        field.addEventListener('input', () => { if (readFields()) render(false); });
        field.addEventListener('change', () => { if (readFields()) render(); });
    });
    priceForm.addEventListener('submit', event => {
        if (!readFields()) { event.preventDefault(); priceForm.reportValidity(); return; }
        // Send plain integers to the server (native form also accepts formatted values).
        minField.value = String(low); maxField.value = String(high);
    });
    close.addEventListener('click', () => dismiss(true));
    priceDetails.addEventListener('toggle', () => { if (!priceDetails.open) restore(); });
    document.addEventListener('pointerdown', event => { if (priceDetails.open && !priceDetails.contains(event.target)) dismiss(); });
    document.addEventListener('keydown', event => { if (event.key === 'Escape' && priceDetails.open) dismiss(true); });
    slider.hidden = false; close.hidden = false; render();
}
