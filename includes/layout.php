<?php
require_once __DIR__ . '/auth.php';

function nav_active(string $file): string
{
    return basename($_SERVER['PHP_SELF'] ?? '') === $file ? ' class="active"' : '';
}

function render_header(string $title, bool $loggedIn = false): void
{
    $account = current_user();
    $admin = $loggedIn && is_admin_account($account);
    ?>
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($title) ?></title>
    <link rel="icon" href="lecture.png">
    <link rel="stylesheet" href="styles-modern.css">
</head>
<body>
<header class="app-header">
    <a class="brand" href="<?= $loggedIn ? 'main.php' : 'index.php' ?>">
        <span class="brand-icon">Qz</span><span>QuizMaster 智慧題庫與測驗系統</span>
    </a>
    <?php if ($loggedIn): ?>
        <nav class="top-nav" aria-label="主選單">
            <a<?= nav_active('main.php') ?> href="main.php">首頁</a>
            <a<?= nav_active('sum.php') ?> href="sum.php">成績</a>
            <a<?= nav_active('tutor.php') ?> href="tutor.php">資源</a>
            <a<?= nav_active('about.php') ?> href="about.php">專題</a>
            <?php if ($admin): ?><a<?= nav_active('admin.php') ?> href="admin.php">後台</a><a<?= nav_active('admin_questions.php') ?> href="admin_questions.php">題庫</a><?php endif; ?>
            <a class="btn btn-ghost logout-btn" href="logout.php">登出</a>
        </nav>
    <?php endif; ?>
</header>
<main class="app-shell">
    <?php if ($loggedIn): ?>
        <aside class="side-nav" aria-label="側邊選單">
            <a<?= nav_active('main.php') ?> href="main.php">🏠<span>系統首頁</span></a>
            <a<?= nav_active('sum.php') ?> href="sum.php">📊<span>成績查詢</span></a>
            <a<?= nav_active('tutor.php') ?> href="tutor.php">📚<span>教學影音</span></a>
            <a<?= nav_active('about.php') ?> href="about.php">ℹ️<span>團隊介紹</span></a>
            <?php if ($admin): ?><a<?= nav_active('admin.php') ?> href="admin.php">🛠️<span>後台管理</span></a><a<?= nav_active('admin_questions.php') ?> href="admin_questions.php">📝<span>題庫管理</span></a><?php endif; ?>
            <a class="logout-side" href="logout.php">🚪<span>登出系統</span></a>
        </aside>
    <?php endif; ?>
    <section class="page <?= $loggedIn ? 'with-sidebar' : '' ?>">
    <?php
}

function render_footer(): void
{
    $loggedIn = current_user() !== null;
    $admin = $loggedIn && is_admin_account();
    ?>
    </section>
</main>
<?php if ($loggedIn): ?>
<nav class="bottom-nav" aria-label="手機底部選單">
    <a<?= nav_active('main.php') ?> href="main.php">🏠<span>首頁</span></a>
    <a<?= nav_active('sum.php') ?> href="sum.php">📊<span>成績</span></a>
    <a<?= nav_active('tutor.php') ?> href="tutor.php">📚<span>資源</span></a>
    <a href="logout.php">🚪<span>登出</span></a>
</nav>
<?php endif; ?>
</body>
</html>
    <?php
}
?>
