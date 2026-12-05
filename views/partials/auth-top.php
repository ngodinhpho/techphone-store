<?php /** Đã đăng nhập thì không cần vào trang xác thực. */ if (is_logged_in()) redirect('index.php');
