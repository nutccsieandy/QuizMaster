<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/chapters.php';

$admin = require_admin('admin_login.php');
logout_if_requested();
ensure_quiz_schema();
$chapters = chapters();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $target = trim($_POST['target'] ?? '');
    if ($action === 'reset' || $action === 'delete') {
        if ($target === '') {
            $error = '請選擇使用者。';
        } elseif ($target === $admin && $action === 'delete') {
            $error = '不能刪除目前登入中的管理者帳號。';
        } elseif ($action === 'reset') {
            $stmt = db()->prepare('UPDATE `user` SET CN=0, VA=0, DC=0, LP=0, FC=0, AZ=0, SU=0 WHERE AC = ?');
            $stmt->bind_param('s', $target);
            $stmt->execute();
            $stmt2 = db()->prepare('DELETE FROM quiz_attempts WHERE account = ?');
            $stmt2->bind_param('s', $target);
            $stmt2->execute();
            $message = '已重設成績。';
        } elseif ($action === 'delete') {
            $stmt = db()->prepare('DELETE FROM `user` WHERE AC = ?');
            $stmt->bind_param('s', $target);
            $stmt->execute();
            $message = '已刪除帳號。';
        }
    }
}

$result = db()->query('SELECT AC, ROLE, CN, VA, DC, LP, FC, AZ, SU FROM `user` ORDER BY AC ASC');
$users = $result->fetch_all(MYSQLI_ASSOC);
$totalUsers = count($users);
$totalScore = 0;
$activeUsers = 0;
foreach ($users as $u) {
    $sum = 0;
    foreach (SCORE_COLUMNS as $col) $sum += (int)$u[$col];
    $totalScore += $sum;
    if ($sum > 0) $activeUsers++;
}
$questionTotal = 0;
$chapterQuestionCounts = [];
foreach ($chapters as $id => $chapter) {
    $chapterQuestionCounts[$id] = chapter_question_count($id);
    $questionTotal += $chapterQuestionCounts[$id];
}
$attemptRows = db()->query('SELECT COUNT(*) AS total FROM quiz_attempts')->fetch_assoc();
$attemptTotal = (int)($attemptRows['total'] ?? 0);
$avgScore = $totalUsers > 0 ? round($totalScore / $totalUsers, 1) : 0;

render_header('後台管理', true);
?>
<section class="admin-hero compact-hero">
    <div>
        <p class="eyebrow">Admin</p>
        <h1>後台管理</h1>
    </div>
    <div class="admin-chip"><?= h($admin) ?></div>
</section>

<?php if ($message): ?><div class="alert alert-success"><?= h($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>

<section class="stats-grid">
    <article class="mini-card"><span>會員數</span><strong><?= $totalUsers ?></strong></article>
    <article class="mini-card"><span>題庫題數</span><strong><?= $questionTotal ?></strong></article>
    <article class="mini-card"><span>作答紀錄</span><strong><?= $attemptTotal ?></strong></article>
</section>

<section class="app-card">
    <div class="section-title compact"><h2>題庫管理</h2><a class="btn" href="admin_questions.php">進入題庫管理</a></div>
    <div class="chapter-count-grid">
        <?php foreach ($chapters as $id => $chapter): ?>
            <a class="chapter-count" href="admin_questions.php?chapter_id=<?= (int)$id ?>">
                <span>Ch<?= (int)$id ?></span>
                <strong><?= (int)$chapterQuestionCounts[$id] ?></strong>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="app-card">
    <div class="section-title compact"><h2>會員成績管理</h2></div>
    <div class="table-wrap">
        <table class="score-table admin-table">
            <thead>
                <tr><th>帳號</th><?php foreach ($chapters as $id => $chapter): ?><th>Ch<?= (int)$id ?></th><?php endforeach; ?><th>總分</th><th>操作</th></tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <?php $sum = 0; foreach (SCORE_COLUMNS as $col) { $sum += (int)$u[$col]; } ?>
                <tr>
                    <td><strong><?= h($u['AC']) ?></strong><?= (($u['ROLE'] ?? '') === 'admin') ? '<span class="tag">Admin</span>' : '' ?></td>
                    <?php foreach (SCORE_COLUMNS as $col): ?><td><?= (int)$u[$col] ?></td><?php endforeach; ?>
                    <td class="total-score small"><?= $sum ?></td>
                    <td>
                        <form method="post" class="inline-actions" onsubmit="return confirm('確認執行此操作？');">
                            <input type="hidden" name="target" value="<?= h($u['AC']) ?>">
                            <button class="btn btn-small btn-secondary" name="action" value="reset" type="submit">重設</button>
                            <button class="btn btn-small btn-danger" name="action" value="delete" type="submit">刪除</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php render_footer(); ?>
