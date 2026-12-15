<?php

// Đăng nhập, phân quyền (roles: admin, farmer)
require_once __DIR__ . '/helpers.php';

function migrate_legacy_user_session()
{
    if (empty($_SESSION['user_id'])) {
        return;
    }
    $legacyId = (int)$_SESSION['user_id'];
    $role = q("SELECT r.name FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=?", [$legacyId])->fetchColumn();
    if ($role === 'farmer') {
        $_SESSION['farmer_user_id'] = $legacyId;
        $_SESSION['auth_context'] = 'farmer';
        unset($_SESSION['admin_user_id']);
    } elseif ($role === 'admin') {
        $_SESSION['admin_user_id'] = $legacyId;
        $_SESSION['auth_context'] = 'admin';
        unset($_SESSION['farmer_user_id']);
    }
    unset($_SESSION['user_id']);
}

function normalize_auth_context()
{
    migrate_legacy_user_session();
    $context = $_SESSION['auth_context'] ?? '';
    if (!in_array($context, ['farmer', 'admin'], true)) {
        if (!empty($_SESSION['farmer_user_id'])) {
            $context = 'farmer';
        } elseif (!empty($_SESSION['admin_user_id'])) {
            $context = 'admin';
        } else {
            $context = '';
        }
        if ($context !== '') {
            $_SESSION['auth_context'] = $context;
        }
    }
    if ($context === 'farmer') {
        unset($_SESSION['admin_user_id']);
    } elseif ($context === 'admin') {
        unset($_SESSION['farmer_user_id']);
    } else {
        unset($_SESSION['farmer_user_id'], $_SESSION['admin_user_id'], $_SESSION['auth_context']);
    }
}

function current_user()
{
    static $u = false;
    if ($u === false) {
        normalize_auth_context();
        $u = null;
        if (($_SESSION['auth_context'] ?? '') === 'farmer' && !empty($_SESSION['farmer_user_id'])) {
            $u = q("SELECT u.id, u.username, u.full_name, u.email, u.avatar_path, u.bio, u.is_active, r.name AS role
                    FROM users u JOIN roles r ON r.id = u.role_id
                    WHERE u.id = ? AND r.name = 'farmer'", [$_SESSION['farmer_user_id']])->fetch() ?: null;
            if (!$u || !$u['is_active']) {
                unset($_SESSION['farmer_user_id']);
                $u = null;
            }
        }
    }
    return $u;
}

function current_admin()
{
    static $u = false;
    if ($u === false) {
        normalize_auth_context();
        $u = null;
        if (($_SESSION['auth_context'] ?? '') === 'admin' && !empty($_SESSION['admin_user_id'])) {
            $u = q("SELECT u.id, u.username, u.full_name, u.email, u.is_active, r.name AS role
                    FROM users u JOIN roles r ON r.id = u.role_id
                    WHERE u.id = ? AND r.name = 'admin'", [$_SESSION['admin_user_id']])->fetch() ?: null;
            if (!$u || !$u['is_active']) {
                unset($_SESSION['admin_user_id']);
                $u = null;
            }
        }
    }
    return $u;
}

function is_logged_in()
{
    return current_user() !== null;
}
function is_admin()
{
    $u = current_admin();
    return $u && $u['role'] === 'admin';
}
function require_login()
{
    if (!current_admin()) {
        redirect('admin/login.php');
    }
}
function require_admin()
{
    require_login();
    if (!is_admin()) {
        flash('error', 'Khu vực này chỉ dành cho quản trị viên.');
        redirect('public/index.php');
    }
}

function attempt_login_for_roles($username, $password, array $roles, $sessionKey, $scope)
{
    $now = time();
    $failsKey = $scope . '_login_fails';
    $lockKey = $scope . '_login_lock_until';
    if (($_SESSION[$lockKey] ?? 0) > $now) {
        return 'Đăng nhập sai quá nhiều lần. Thử lại sau ' . ceil((($_SESSION[$lockKey] - $now)) / 60) . ' phút.';
    }
    $u = q("SELECT u.id, u.password_hash, u.is_active, r.name AS role
            FROM users u JOIN roles r ON r.id=u.role_id WHERE u.username=?", [trim((string)$username)])->fetch();
    if ($u && $u['is_active'] && in_array($u['role'], $roles, true) && password_verify((string)$password, $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION[$sessionKey] = (int)$u['id'];
        $_SESSION['auth_context'] = $scope;
        if ($scope === 'farmer') {
            unset($_SESSION['admin_user_id']);
        } else {
            unset($_SESSION['farmer_user_id']);
        }
        unset($_SESSION['user_id']);
        unset($_SESSION[$failsKey], $_SESSION[$lockKey]);
        return null;
    }
    $_SESSION[$failsKey] = ($_SESSION[$failsKey] ?? 0) + 1;
    if ($_SESSION[$failsKey] >= 5) {
        $_SESSION[$lockKey] = $now + 300;
        $_SESSION[$failsKey] = 0;
    }
    return 'Sai tên đăng nhập hoặc mật khẩu.';
}

function attempt_farmer_login($username, $password)
{
    return attempt_login_for_roles($username, $password, ['farmer'], 'farmer_user_id', 'farmer');
}

function attempt_admin_login($username, $password)
{
    return attempt_login_for_roles($username, $password, ['admin'], 'admin_user_id', 'admin');
}

function do_logout($scope = 'farmer')
{
    $key = $scope === 'admin' ? 'admin_user_id' : 'farmer_user_id';
    unset($_SESSION[$key]);
    if (($_SESSION['auth_context'] ?? '') === $scope) {
        unset($_SESSION['auth_context']);
    }
    session_regenerate_id(true);
}
