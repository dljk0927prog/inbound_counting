<?php

require_once __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect_to('');
}

$errorKey = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorKey = 'email_required';
    } else {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            $code = generate_reset_code();
            $expires = date('Y-m-d H:i:s', time() + 600);
            $upd = db()->prepare(
                'UPDATE users SET reset_code = ?, reset_expires = ?, reset_token = NULL WHERE id = ?'
            );
            $upd->execute([$code, $expires, $user['id']]);

            $_SESSION['password_reset_email'] = $email;
            $mailed = try_send_reset_code_email($email, $code);
            $_SESSION['password_reset_mailed'] = $mailed;
            if (!$mailed) {
                $_SESSION['password_reset_demo_code'] = $code;
            } else {
                unset($_SESSION['password_reset_demo_code']);
            }

            flash('success', $mailed ? 'code_sent_email' : 'code_sent_hint');
            redirect_to('reset-password.php');
        } else {
            flash('error', 'reset_email_not_found');
            redirect_to('forgot-password.php');
        }
    }
}

$pageTitle = t('page_forgot');
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
    <div class="card">
        <h2><?= e(t('forgot_title')) ?></h2>
        <?php if ($errorKey): ?><div class="alert alert-error"><?= e(t($errorKey)) ?></div><?php endif; ?>
        <?php if ($msg = flash('success')): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
        <?php if ($msg = flash('error')): ?><div class="alert alert-error"><?= e($msg) ?></div><?php endif; ?>

        <p class="field-hint" style="margin-bottom:1rem;"><?= e(t('forgot_code_intro')) ?></p>

        <form method="post">
            <div class="form-group">
                <label for="email"><?= e(t('registered_email')) ?></label>
                <input type="email" id="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%"><?= e(t('send_code')) ?></button>
        </form>
        <div class="auth-links">
            <a href="<?= e(app_url('login.php')) ?>"><?= e(t('back_login')) ?></a>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
