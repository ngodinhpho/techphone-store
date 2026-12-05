<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/_respond.php';
require_post();

$action = input('action');

switch ($action) {
    case 'add':
        [$ok, $msg] = cart_add((int) input('product_id'), (string) input('color'), (string) input('storage'), max(1, (int) input('qty', 1)));
        if (!$ok) { respond(false, $msg); }
        respond(true, $msg, '', ['count' => cart_count()]);

    case 'buy_now':
        [$ok, $msg] = cart_add((int) input('product_id'), (string) input('color'), (string) input('storage'), max(1, (int) input('qty', 1)), 'buy_now');
        if (!$ok) { respond(false, $msg); }
        respond(true, '', 'checkout.php?mode=buynow', ['redirect' => url('checkout.php?mode=buynow')]);

    case 'update':
        [$ok, $msg] = cart_update((string) input('key'), (int) input('qty'));
        respond($ok, $msg, 'cart.php');

    case 'remove':
        cart_remove((string) input('key'));
        respond(true, 'Đã xoá sản phẩm khỏi giỏ hàng.', 'cart.php');

    case 'clear':
        cart_clear();
        respond(true, 'Đã làm trống giỏ hàng.', 'cart.php');

    default:
        abort(404);
}
