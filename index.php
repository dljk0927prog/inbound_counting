<?php

require_once __DIR__ . '/includes/bootstrap.php';

$user = current_user();
if ($user) {
    redirect_to($user['role'] === 'admin' ? 'admin/' : 'user/');
}
redirect_to('login.php');
