<?php

require_once __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect_to('');
}

$errorKey = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        csrf_fail_redirect('register.php');
    }
    $errorKey = register_public_user(
        (string) ($_POST['username'] ?? ''),
        (string) ($_POST['email'] ?? ''),
        (string) ($_POST['password'] ?? ''),
        (string) ($_POST['password_confirm'] ?? '')
    ) ?? '';

    if ($errorKey === '') {
        flash('success', 'register_success');
        redirect_to('login.php');
    }
}

$pageTitle = t('page_register');
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
    <div class="card">
        <h2><?= e(t('register')) ?></h2>
        <?php if ($errorKey): ?><div class="alert alert-error"><?= e(t($errorKey)) ?></div><?php endif; ?>
        <p class="field-hint" style="margin-bottom:1rem;"><?= e(t('register_intro')) ?></p>
        <form method="post" autocomplete="on">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="username"><?= e(t('username')) ?></label>
                <input type="text" id="username" name="username" required maxlength="50"
                    value="<?= e($_POST['username'] ?? '') ?>" autocomplete="username">
            </div>
            <div class="form-group">
                <label for="email"><?= e(t('email')) ?></label>
                <input type="email" id="email" name="email" required maxlength="100"
                    value="<?= e($_POST['email'] ?? '') ?>" autocomplete="email">
            </div>
            <div class="form-group">
                <label for="password"><?= e(t('password')) ?></label>
                <div class="password-wrap">
                    <input type="password" id="password" name="password" required minlength="6" autocomplete="new-password">
                    <button type="button" class="toggle-pwd" data-toggle-password="password"><?= e(t('show_password')) ?></button>
                </div>
            </div>
            <div class="form-group">
                <label for="password_confirm"><?= e(t('confirm_password')) ?></label>
                <div class="password-wrap">
                    <input type="password" id="password_confirm" name="password_confirm" required minlength="6" autocomplete="new-password">
                    <button type="button" class="toggle-pwd" data-toggle-password="password_confirm"><?= e(t('show_password')) ?></button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%"><?= e(t('register')) ?></button>
        </form>
        <div class="auth-links">
            <a href="<?= e(app_url('login.php')) ?>"><?= e(t('back_login')) ?></a>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
