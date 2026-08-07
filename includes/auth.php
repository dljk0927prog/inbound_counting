<?php

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $user = null;
    if ($user === null) {
        $stmt = db()->prepare('SELECT id, username, email, role FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
        if (!$user) {
            unset($_SESSION['user_id']);
        }
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        redirect_to('login.php');
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        flash('error', 'admin_required');
        redirect_to('user/');
    }
    return $user;
}

function login_user(int $userId): void
{
    $_SESSION['user_id'] = $userId;
}

function logout_user(): void
{
    unset($_SESSION['user_id']);
    session_regenerate_id(true);
}

/** 公开注册普通用户；成功返回 null，失败返回 i18n 错误键 */
function register_public_user(string $username, string $email, string $password, string $confirmPassword): ?string
{
    $username = trim($username);
    $email = trim($email);

    if ($username === '' || $email === '' || $password === '' || $confirmPassword === '') {
        return 'fill_all';
    }
    if (strlen($username) > 50) {
        return 'username_too_long';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'email_invalid';
    }
    if (strlen($password) < 6) {
        return 'password_min';
    }
    if ($password !== $confirmPassword) {
        return 'password_mismatch';
    }

    try {
        $stmt = db()->prepare(
            'INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            $username,
            $email,
            password_hash($password, PASSWORD_DEFAULT),
            'user',
        ]);

        return null;
    } catch (PDOException $e) {
        if ((int) $e->getCode() === 23000) {
            return 'register_duplicate';
        }

        return 'register_failed';
    }
}
