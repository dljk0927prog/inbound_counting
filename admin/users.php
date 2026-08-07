<?php

require_once dirname(__DIR__) . '/includes/bootstrap.php';
$admin = require_admin();

$search = trim($_GET['q'] ?? '');

function admin_users_page_url(string $search = ''): string
{
    $url = app_url('admin/users.php');
    if ($search !== '') {
        $url .= '?q=' . rawurlencode($search);
    }

    return $url;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        csrf_fail_redirect('admin/users.php');
    }
    $action = $_POST['action'] ?? 'create';

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id === (int) $admin['id']) {
            flash('error', 'cannot_delete_self');
        } else {
            $stmt = db()->prepare('DELETE FROM users WHERE id = ?');
            $stmt->execute([$id]);
            flash('success', 'user_deleted');
        }
        $returnQ = trim($_POST['return_q'] ?? $search);
        redirect(admin_users_page_url($returnQ));
    }
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = ($_POST['role'] ?? 'user') === 'admin' ? 'admin' : 'user';

    if ($action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($username === '' || $email === '') {
            flash('error', 'user_fill_edit_required');
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'email_invalid');
        } elseif ($password !== '' && strlen($password) < 6) {
            flash('error', 'password_min');
        } else {
            try {
                if ($password !== '') {
                    $stmt = db()->prepare(
                        'UPDATE users SET username = ?, email = ?, password_hash = ?, role = ? WHERE id = ?'
                    );
                    $stmt->execute([
                        $username, $email, password_hash($password, PASSWORD_DEFAULT), $role, $id,
                    ]);
                } else {
                    $stmt = db()->prepare(
                        'UPDATE users SET username = ?, email = ?, role = ? WHERE id = ?'
                    );
                    $stmt->execute([$username, $email, $role, $id]);
                }
                flash('success', 'user_updated');
            } catch (PDOException $e) {
                flash('error', $e->getCode() == 23000 ? 'register_duplicate' : 'save_failed');
            }
        }
    } else {
        if ($username === '' || $email === '' || $password === '') {
            flash('error', 'user_fill_required');
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'email_invalid');
        } elseif (strlen($password) < 6) {
            flash('error', 'password_min');
        } else {
            try {
                $stmt = db()->prepare(
                    'INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([
                    $username,
                    $email,
                    password_hash($password, PASSWORD_DEFAULT),
                    $role,
                ]);
                flash('success', 'user_created');
            } catch (PDOException $e) {
                flash('error', $e->getCode() == 23000 ? 'register_duplicate' : 'save_failed');
            }
        }
    }
    $returnQ = trim($_POST['return_q'] ?? $search);
    redirect(admin_users_page_url($returnQ));
}

$users = fetch_admin_users_list($search);

$pageTitle = t('nav_users');
$activeNav = 'users';
require dirname(__DIR__) . '/includes/header.php';
?>
<h1 class="page-title"><?= e(t('page_admin_users')) ?></h1>

<?php if ($msg = flash('success')): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
<?php if ($msg = flash('error')): ?><div class="alert alert-error"><?= e($msg) ?></div><?php endif; ?>

<div class="card">
    <h2><?= e(t('add_user')) ?></h2>
    <form method="post" class="toolbar" style="align-items:flex-end">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-group">
            <label for="create_username"><?= e(t('username')) ?></label>
            <input type="text" id="create_username" name="username" required>
        </div>
        <div class="form-group">
            <label for="create_email"><?= e(t('email')) ?></label>
            <input type="email" id="create_email" name="email" required>
        </div>
        <div class="form-group">
            <label for="create_password"><?= e(t('password')) ?></label>
            <div class="password-wrap">
                <input type="password" id="create_password" name="password" required minlength="6">
                <button type="button" class="toggle-pwd" data-toggle-password="create_password"><?= e(t('show_password')) ?></button>
            </div>
        </div>
        <div class="form-group">
            <label for="create_role"><?= e(t('account_type')) ?></label>
            <select id="create_role" name="role">
                <option value="user"><?= e(t('role_user')) ?></option>
                <option value="admin"><?= e(t('role_admin')) ?></option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary"><?= e(t('add_user')) ?></button>
    </form>
</div>

<div class="card">
    <div class="section-head user-list-head">
        <h2><?= e(t('user_list')) ?></h2>
        <form method="get" class="toolbar user-search-form auto-filter-form">
            <div class="form-group">
                <label for="user_search_q"><?= e(t('search_users')) ?></label>
                <input type="search" id="user_search_q" name="q" value="<?= e($search) ?>"
                    placeholder="<?= e(t('search_users_placeholder')) ?>" autocomplete="off">
            </div>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th><?= e(t('username')) ?></th>
                    <th><?= e(t('email')) ?></th>
                    <th><?= e(t('account_type')) ?></th>
                    <th><?= e(t('created_at')) ?></th>
                    <th><?= e(t('actions')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($users)): ?>
                <tr><td colspan="5" class="empty-state"><?= e($search !== '' ? t('search_no_users') : t('no_users')) ?></td></tr>
            <?php else: ?>
                <?php foreach ($users as $row): ?>
                <tr>
                    <td><?= e($row['username']) ?></td>
                    <td><?= e($row['email']) ?></td>
                    <td><?= e($row['role'] === 'admin' ? t('role_admin') : t('role_user')) ?></td>
                    <td><?= e($row['created_at']) ?></td>
                    <td class="actions">
                        <button type="button" class="btn btn-sm btn-outline" data-edit-user
                            data-id="<?= (int) $row['id'] ?>"
                            data-username="<?= e($row['username']) ?>"
                            data-email="<?= e($row['email']) ?>"
                            data-role="<?= e($row['role']) ?>"><?= e(t('edit')) ?></button>
                        <?php if ((int) $row['id'] !== (int) $admin['id']): ?>
                        <?= render_post_delete_button(
                            (int) $row['id'],
                            'confirm_delete_user',
                            'delete',
                            $search !== '' ? ['return_q' => $search] : []
                        ) ?>
                        <?php else: ?>
                        <span class="muted-hint"><?= e(t('current_account')) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal-backdrop" id="user-modal">
    <div class="modal">
        <h3 id="user-form-title"><?= e(t('edit_user')) ?></h3>
        <form method="post" id="user-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="">
            <?php if ($search !== ''): ?>
            <input type="hidden" name="return_q" value="<?= e($search) ?>">
            <?php endif; ?>
            <div class="form-group">
                <label for="edit_username"><?= e(t('username')) ?></label>
                <input type="text" id="edit_username" name="username" required>
            </div>
            <div class="form-group">
                <label for="edit_email"><?= e(t('email')) ?></label>
                <input type="email" id="edit_email" name="email" required>
            </div>
            <div class="form-group">
                <label for="edit_password"><?= e(t('password')) ?></label>
                <div class="password-wrap">
                    <input type="password" id="edit_password" name="password" minlength="6" autocomplete="new-password">
                    <button type="button" class="toggle-pwd" data-toggle-password="edit_password"><?= e(t('show_password')) ?></button>
                </div>
                <p class="field-hint"><?= e(t('password_optional_edit')) ?></p>
            </div>
            <div class="form-group">
                <label for="edit_role"><?= e(t('account_type')) ?></label>
                <select id="edit_role" name="role">
                    <option value="user"><?= e(t('role_user')) ?></option>
                    <option value="admin"><?= e(t('role_admin')) ?></option>
                </select>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-modal-close><?= e(t('cancel')) ?></button>
                <button type="submit" class="btn btn-primary"><?= e(t('save')) ?></button>
            </div>
        </form>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
