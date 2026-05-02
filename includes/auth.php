<?php
require_once __DIR__ . '/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function current_user(): ?string
{
    return $_SESSION['AC'] ?? null;
}

function require_login(): string
{
    $account = current_user();
    if ($account === null || $account === '') {
        header('Location: index.php');
        exit;
    }
    return $account;
}

function is_admin_account(?string $account = null): bool
{
    $account = $account ?? current_user();
    if ($account === null || $account === '') {
        return false;
    }
    if (($_SESSION['ROLE'] ?? '') === 'admin' && $account === current_user()) {
        return true;
    }
    try {
        $stmt = db()->prepare("SELECT ROLE FROM `user` WHERE AC = ? LIMIT 1");
        $stmt->bind_param('s', $account);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return isset($row['ROLE']) && $row['ROLE'] === 'admin';
    } catch (mysqli_sql_exception $e) {
        return false;
    }
}

function require_admin(string $loginPage = 'admin_login.php'): string
{
    $account = current_user();
    if ($account === null || $account === '') {
        header('Location: ' . $loginPage);
        exit;
    }
    if (!is_admin_account($account)) {
        header('Location: ' . $loginPage);
        exit;
    }
    return $account;
}

function logout_if_requested(string $buttonName = 'logout'): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST[$buttonName])) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        header('Location: index.php');
        exit;
    }
}
?>
