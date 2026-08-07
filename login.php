<?php

require_once __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect_to('');
}

$errorKey = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        csrf_fail_redirect('login.php');
    }
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login === '' || $password === '') {
        $errorKey = 'fill_login';
    } else {
        $stmt = db()->prepare(
            'SELECT id, password_hash, role FROM users WHERE username = ? OR email = ? LIMIT 1'
        );
        $stmt->execute([$login, $login]);
        $row = $stmt->fetch();

        if ($row && password_verify($password, $row['password_hash'])) {
            login_user((int) $row['id']);
            redirect_to($row['role'] === 'admin' ? 'admin/' : 'user/');
        }
        $errorKey = 'login_failed';
    }
}

$pageTitle = t('page_login');
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
    <div class="card">
        <h2><?= e(t('login')) ?></h2>
        <?php if ($errorKey): ?><div class="alert alert-error"><?= e(t($errorKey)) ?></div><?php endif; ?>
        <?php if ($msg = flash('success')): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
        <?php if ($msg = flash('error')): ?><div class="alert alert-error"><?= e($msg) ?></div><?php endif; ?>
        <form method="post" autocomplete="on">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="login"><?= e(t('login_or_email')) ?></label>
                <input type="text" id="login" name="login" required value="<?= e($_POST['login'] ?? 'admin') ?>">
            </div>
            <div class="form-group">
                <label for="password"><?= e(t('password')) ?></label>
                <div class="password-wrap">
                    <input type="password" id="password" name="password" required value="<?= e($_POST['password'] ?? 'admin123') ?>">
                    <button type="button" class="toggle-pwd" data-toggle-password="password"><?= e(t('show_password')) ?></button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%"><?= e(t('login')) ?></button>
        </form>
        <div class="auth-links">
            <a href="<?= e(app_url('forgot-password.php')) ?>"><?= e(t('forgot_password')) ?></a>
            <a href="<?= e(app_url('register.php')) ?>"><?= e(t('register')) ?></a>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
