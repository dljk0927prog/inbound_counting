<?php

require_once __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect_to('');
}

$email = $_SESSION['password_reset_email'] ?? '';
if ($email === '') {
    flash('error', 'reset_session_expired');
    redirect_to('forgot-password.php');
}

$errorKey = '';
$demoCode = $_SESSION['password_reset_demo_code'] ?? '';
$mailed = $_SESSION['password_reset_mailed'] ?? false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'reset';
    $postEmail = trim($_POST['email'] ?? '');

    if ($action === 'resend') {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$postEmail]);
        $user = $stmt->fetch();
        if ($user) {
            $code = generate_reset_code();
            $expires = date('Y-m-d H:i:s', time() + 600);
            $upd = db()->prepare(
                'UPDATE users SET reset_code = ?, reset_expires = ?, reset_token = NULL WHERE id = ?'
            );
            $upd->execute([$code, $expires, $user['id']]);
            $_SESSION['password_reset_email'] = $postEmail;
            $mailed = try_send_reset_code_email($postEmail, $code);
            $_SESSION['password_reset_mailed'] = $mailed;
            if (!$mailed) {
                $_SESSION['password_reset_demo_code'] = $code;
                $demoCode = $code;
            } else {
                unset($_SESSION['password_reset_demo_code']);
                $demoCode = '';
            }
            flash('success', $mailed ? 'code_sent_email' : 'code_sent_hint');
        }
        redirect_to('reset-password.php');
    }

    $code = trim($_POST['code'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $user = validate_reset_code($postEmail, $code);

    if (!$user) {
        $errorKey = 'code_invalid';
    } elseif (strlen($password) < 6) {
        $errorKey = 'password_min';
    } elseif ($password !== $confirm) {
        $errorKey = 'password_mismatch';
    } else {
        $upd = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $upd->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        clear_user_reset_credentials($user['id']);
        unset(
            $_SESSION['password_reset_email'],
            $_SESSION['password_reset_demo_code'],
            $_SESSION['password_reset_mailed']
        );
        flash('success', 'reset_success');
        redirect_to('login.php');
    }
}

$pageTitle = t('page_reset');
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
    <div class="card">
        <h2><?= e(t('reset_title')) ?></h2>
        <?php if ($msg = flash('success')): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
        <?php if ($errorKey): ?><div class="alert alert-error"><?= e(t($errorKey)) ?></div><?php endif; ?>

        <?php if ($demoCode !== ''): ?>
        <div class="reset-link-box">
            <p class="field-hint"><?= e(t('code_demo_hint')) ?></p>
            <p class="verify-code-display"><?= e($demoCode) ?></p>
        </div>
        <?php elseif ($mailed): ?>
        <p class="field-hint" style="margin-bottom:1rem;"><?= e(t('code_sent_check_inbox')) ?></p>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="action" value="reset">
            <div class="form-group">
                <label for="email"><?= e(t('registered_email')) ?></label>
                <input type="email" id="email" name="email" required readonly value="<?= e($email) ?>">
            </div>
            <div class="form-group">
                <label for="code"><?= e(t('verify_code')) ?></label>
                <input type="text" id="code" name="code" required maxlength="6" minlength="6"
                    pattern="\d{6}" inputmode="numeric" autocomplete="one-time-code"
                    placeholder="<?= e(t('verify_code_ph')) ?>" value="<?= e($_POST['code'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="password"><?= e(t('new_password')) ?></label>
                <div class="password-wrap">
                    <input type="password" id="password" name="password" required minlength="6" autocomplete="new-password">
                    <button type="button" class="toggle-pwd" data-toggle-password="password"><?= e(t('show_password')) ?></button>
                </div>
            </div>
            <div class="form-group">
                <label for="confirm_password"><?= e(t('confirm_password')) ?></label>
                <div class="password-wrap">
                    <input type="password" id="confirm_password" name="confirm_password" required autocomplete="new-password">
                    <button type="button" class="toggle-pwd" data-toggle-password="confirm_password"><?= e(t('show_password')) ?></button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%"><?= e(t('reset_password_btn')) ?></button>
        </form>

        <form method="post" style="margin-top:0.75rem">
            <input type="hidden" name="action" value="resend">
            <input type="hidden" name="email" value="<?= e($email) ?>">
            <button type="submit" class="btn btn-outline" style="width:100%"><?= e(t('resend_code')) ?></button>
        </form>

        <div class="auth-links" style="margin-top:1rem">
            <a href="<?= e(app_url('forgot-password.php')) ?>"><?= e(t('change_email')) ?></a>
            <a href="<?= e(app_url('login.php')) ?>"><?= e(t('back_login')) ?></a>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
