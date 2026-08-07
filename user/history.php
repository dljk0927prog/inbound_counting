<?php

require_once dirname(__DIR__) . '/includes/bootstrap.php';
$user = require_login();
if ($user['role'] === 'admin') {
    redirect_to('admin/');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'delete') {
        if (!csrf_verify()) {
            csrf_fail_redirect('user/history.php');
        }
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = db()->prepare('DELETE FROM count_records WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $user['id']]);
        flash('success', 'count_deleted');
        redirect(user_count_redirect_url());
    }
    require __DIR__ . '/count-post.php';
}

$perPage = LIST_PAGE_SIZE;
$page = list_page_from_request('page');
$totalCounts = count_user_count_list((int) $user['id']);
$myCounts = fetch_user_count_list((int) $user['id'], $perPage, ($page - 1) * $perPage);

$pageTitle = t('page_user_history');
$activeNav = 'history';
$returnPage = 'history';
require dirname(__DIR__) . '/includes/header.php';
?>
<h1 class="page-title"><?= e(t('page_user_history')) ?></h1>

<?php if ($msg = flash('success')): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
<?php if ($msg = flash('error')): ?><div class="alert alert-error"><?= e($msg) ?></div><?php endif; ?>

<div class="card">
    <div class="section-head">
        <h2><?= e(t('all_count_records')) ?> <span class="record-total">(<?= (int) $totalCounts ?>)</span></h2>
        <a href="<?= e(app_url('user/')) ?>" class="btn btn-sm btn-outline"><?= e(t('back_to_count')) ?></a>
    </div>
    <?php require dirname(__DIR__) . '/includes/partials/user_count_table.php'; ?>
    <?= render_list_pagination($totalCounts, $page, $perPage, 'page') ?>
</div>

<?php require dirname(__DIR__) . '/includes/partials/user_count_modals.php'; ?>

<?php
$pageScripts = [];
require dirname(__DIR__) . '/includes/footer.php';
?>
