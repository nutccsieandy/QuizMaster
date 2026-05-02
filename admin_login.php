<?php
require_once __DIR__ . '/includes/layout.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $account = trim($_POST['ac'] ?? '');
    $password = (string)($_POST['pw'] ?? '');

    if ($account === '' || $password === '') {
        $error = '請輸入管理者帳號與密碼。';
    } else {
        try {
            $stmt = db()->prepare("SELECT AC, PW, ROLE FROM `user` WHERE AC = ? LIMIT 1");
            $stmt->bind_param('s', $account);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
        } catch (mysqli_sql_exception $e) {
            $error = '資料庫尚未更新，請先匯入新版 database.sql 或 fix_admin_account.sql。';
            $user = null;
        }

        $valid = false;
        if ($user && ($user['ROLE'] ?? '') === 'admin') {
            $storedPassword = (string)$user['PW'];
            $valid = password_verify($password, $storedPassword) || hash_equals($storedPassword, $password);

            if ($valid && !password_get_info($storedPassword)['algo']) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $update = db()->prepare('UPDATE `user` SET PW = ? WHERE AC = ?');
                $update->bind_param('ss', $newHash, $account);
                $update->execute();
            }
        }

        if ($valid) {
            session_regenerate_id(true);
            $_SESSION['AC'] = $user['AC'];
            $_SESSION['ROLE'] = 'admin';
            header('Location: admin.php');
            exit;
        }

        if ($error === '') {
            $error = '後台帳號或密碼錯誤。';
        }
    }
}

render_header('後台登入');
?>
<section class="login-page admin-login-page">
    <form method="post" class="login-card" autocomplete="on">
        <div class="login-brand">
            <span class="brand-icon">Ad</span>
            <h1>後台登入</h1>
        </div>
        <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
        <div class="form-row">
            <label for="ac">帳號</label>
            <input class="input" id="ac" name="ac" type="text" required maxlength="50" placeholder="請輸入管理者帳號">
        </div>
        <div class="form-row">
            <label for="pw">密碼</label>
            <input class="input" id="pw" name="pw" type="password" required placeholder="請輸入密碼">
        </div>
        <button class="btn btn-full" type="submit">登入後台</button>
        <div class="login-links">
            <a href="index.php">返回前台</a>
        </div>
    </form>
</section>
<?php render_footer(); ?>
