    </main>

    <footer class="footer">
        <div class="container footer-grid">
            <div>
                <a class="brand footer-brand" href="<?= e(url('index.php')) ?>">
                    <span class="brand-mark">L</span>
                    <span>LAPTECH</span>
                </a>
                <p>Website demo bán Laptop và phụ kiện máy tính.</p>
            </div>

            <div>
                <h4>Khách hàng</h4>
                <p>COD • Giỏ khách trên trình duyệt • Giỏ tài khoản trên MySQL • OTP demo</p>
            </div>

            <div>
                <h4>Quản trị</h4>
                <p>Danh mục • Sản phẩm/quy cách • Khuyến mãi • Đơn hàng • Đánh giá • Tài khoản</p>
            </div>
        </div>
    </footer>

    <div id="toast" class="toast" aria-live="polite"></div>

    <script>
        window.BASE_URL = <?= json_encode(rtrim(BASE_URL, '/')) ?>;
    </script>
    <script>
        window.CART_CONTEXT = <?= json_encode(
            [
                'loggedIn' => (bool) current_user(),
                'admin' => is_admin(),
                'pending' => !empty($_SESSION['cart_choice_pending']),
                'csrf' => csrf_token(),
            ],
            JSON_UNESCAPED_UNICODE
        ) ?>;
    </script>
    <script src="<?= e(url('js/cart.js')) ?>"></script>
</body>
</html>
