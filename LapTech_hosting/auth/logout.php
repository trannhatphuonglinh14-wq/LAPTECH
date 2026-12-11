<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

unset($_SESSION['user'], $_SESSION['cart_choice_pending']);
session_regenerate_id(true);
flash('success', 'Đã đăng xuất. Giỏ khách và giỏ tài khoản được lưu riêng.');
redirect('index.php');
