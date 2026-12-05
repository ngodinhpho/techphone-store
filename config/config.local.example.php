<?php
/**
 * Sao chép file này thành config.local.php và chỉnh theo máy của bạn.
 * File config.local.php đã được .gitignore để không lộ mật khẩu.
 */
return [
    'db' => [
        'user' => 'root',
        'pass' => '',
        'name' => 'techphone',
    ],
    'mail' => [
        'enabled'    => false,
        'username'   => 'your-email@gmail.com',
        'password'   => 'xxxx xxxx xxxx xxxx',
        'from_email' => 'your-email@gmail.com',
    ],
    'bank' => [
        'bank_name'    => 'Vietcombank',
        'account_no'   => '0123456789',
        'account_name' => 'NGUYEN VAN A',
    ],
];
