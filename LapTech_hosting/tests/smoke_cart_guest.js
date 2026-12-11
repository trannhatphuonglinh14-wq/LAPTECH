'use strict';

// Test giỏ khách mà không cần trình duyệt/WAMP/MySQL.
const fs = require('fs');
const path = require('path');
const vm = require('vm');
const assert = require('assert').strict;

const storage = new Map();
const localStorage = {
    getItem(key) { return storage.has(key) ? storage.get(key) : null; },
    setItem(key, value) { storage.set(key, String(value)); },
    removeItem(key) { storage.delete(key); }
};

const sandbox = {
    window: {
        BASE_URL: '',
        CART_CONTEXT: { loggedIn: false, admin: false, pending: false, csrf: 'test' },
        addEventListener() {}
    },
    localStorage,
    document: {
        addEventListener() {},
        querySelectorAll() { return []; },
        getElementById() { return null; }
    },
    console,
    Intl,
    JSON,
    Number,
    Math,
    setTimeout,
    clearTimeout
};
vm.createContext(sandbox);
const script = fs.readFileSync(path.join(__dirname, '..', 'js', 'cart.js'), 'utf8');
vm.runInContext(script, sandbox, { filename: 'cart.js' });

(async () => {
    const item = {
        variantId: 12, productId: 5, name: 'Demo', variantName: 'Màu đen',
        color: 'Đen', image: 'images/laptop.svg', basePrice: 100000,
        salePrice: 95000, stock: 5, quantity: 1
    };
    await vm.runInContext('addToCart', sandbox)(item);
    let cart = JSON.parse(localStorage.getItem('laptop_store_cart_v1'));
    assert.equal(cart.length, 1);
    assert.equal(cart[0].quantity, 1);

    await vm.runInContext('addToCart', sandbox)(item);
    cart = JSON.parse(localStorage.getItem('laptop_store_cart_v1'));
    assert.equal(cart.length, 1, 'Trùng quy cách phải gộp dòng');
    assert.equal(cart[0].quantity, 2);

    await vm.runInContext('addToCart', sandbox)({ ...item, variantId: 13, color: 'Trắng' });
    cart = JSON.parse(localStorage.getItem('laptop_store_cart_v1'));
    assert.equal(cart.length, 2, 'Hai màu khác quy cách giữ thành hai dòng');

    await vm.runInContext('addToCart', sandbox)({ ...item, quantity: 10 });
    cart = JSON.parse(localStorage.getItem('laptop_store_cart_v1'));
    assert.equal(cart[0].quantity, 2, 'Không vượt tồn kho');

    await vm.runInContext('addToCart', sandbox)({ ...item, quantity: 0 });
    cart = JSON.parse(localStorage.getItem('laptop_store_cart_v1'));
    assert.equal(cart[0].quantity, 2, 'Số lượng 0 không được thêm');

    console.log('PASS: Giỏ khách giữ riêng, gộp đúng MaQuyCach, phân biệt màu và chặn vượt tồn.');
})().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
