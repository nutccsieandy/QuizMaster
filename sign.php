<?php
require_once __DIR__ . '/includes/layout.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $account = trim($_POST['ac'] ?? '');
    $password = (string)($_POST['pw'] ?? '');
    $confirm = (string)($_POST['pw_confirm'] ?? '');

    if ($account === '' || $password === '') {
        $error = '請輸入帳號與密碼。';
    } elseif (mb_strlen($account) < 3 || mb_strlen($account) > 50) {
        $error = '帳號長度需介於 3 到 50 個字元。';
    } elseif (strlen($password) < 6) {
        $error = '密碼至少需要 6 個字元。';
    } elseif ($password !== $confirm) {
        $error = '兩次輸入的密碼不一致。';
    } else {
        $check = db()->prepare('SELECT AC FROM `user` WHERE AC = ? LIMIT 1');
        $check->bind_param('s', $account);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) {
            $error = '此帳號已被使用。';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'student';
            $stmt = db()->prepare('INSERT INTO `user` (AC, PW, ROLE, CN, VA, DC, LP, FC, AZ, SU) VALUES (?, ?, ?, 0, 0, 0, 0, 0, 0, 0)');
            $stmt->bind_param('sss', $account, $hash, $role);
            $stmt->execute();
            session_regenerate_id(true);
            $_SESSION['AC'] = $account;
            $_SESSION['ROLE'] = $role;
            header('Location: main.php');
            exit;
        }
    }
}

render_header('會員註冊');
?>
<section class="login-page">
    <form method="post" class="login-card" autocomplete="on">
        <div class="login-brand">
            <span class="brand-icon">Py</span>
            <h1>會員註冊</h1>
        </div>
        <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
        <div class="form-row">
            <label for="ac">帳號</label>
            <input class="input" id="ac" name="ac" type="text" required maxlength="50" placeholder="至少 3 個字元">
        </div>
        <div class="form-row">
            <label for="pw">密碼</label>
            <input class="input" id="pw" name="pw" type="password" required placeholder="至少 6 個字元">
        </div>
        <div class="form-row">
            <label for="pw_confirm">確認密碼</label>
            <input class="input" id="pw_confirm" name="pw_confirm" type="password" required placeholder="再次輸入密碼">
        </div>
        <button class="btn btn-full" type="submit">註冊</button>
        <div class="login-links"><a href="index.php">返回登入</a></div>
    </form>
</section>
<?php render_footer(); ?>
