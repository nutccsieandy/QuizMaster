<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/chapters.php';

$account = require_login();
logout_if_requested();
ensure_quiz_schema();
$chapters = chapters();
$stmt = db()->prepare('SELECT CN, VA, DC, LP, FC, AZ, SU FROM `user` WHERE AC = ? LIMIT 1');
$stmt->bind_param('s', $account);
$stmt->execute();
$scores = $stmt->get_result()->fetch_assoc() ?: [];
$total = 0;
$totalPossible = 0;
foreach (SCORE_COLUMNS as $id => $column) {
    $total += (int)($scores[$column] ?? 0);
    $totalPossible += chapter_question_count($id);
}
$update = db()->prepare('UPDATE `user` SET SU = ? WHERE AC = ?');
$update->bind_param('is', $total, $account);
$update->execute();
$attemptStmt = db()->prepare('SELECT chapter_id, score, total, taken_at FROM quiz_attempts WHERE account = ? ORDER BY taken_at DESC LIMIT 10');
$attemptStmt->bind_param('s', $account);
$attemptStmt->execute();
$attempts = $attemptStmt->get_result()->fetch_all(MYSQLI_ASSOC);

render_header('成績查詢', true);
?>
<section class="app-card">
    <h1>成績查詢</h1>
    <table class="score-table">
        <thead><tr><th>章節</th><th>分數</th></tr></thead>
        <tbody>
        <?php foreach ($chapters as $id => $chapter): ?>
            <?php $column = SCORE_COLUMNS[$id]; $max = chapter_question_count($id); ?>
            <tr>
                <td><?= h($chapter['title']) ?></td>
                <td><?= (int)($scores[$column] ?? 0) ?> / <?= $max ?></td>
            </tr>
        <?php endforeach; ?>
        <tr>
            <td><strong>總分</strong></td>
            <td class="total-score"><?= $total ?> / <?= $totalPossible ?></td>
        </tr>
        </tbody>
    </table>
    <div class="actions"><a class="btn" href="main.php">返回首頁</a></div>
</section>

<section class="app-card history-card">
    <div class="section-title compact"><h2>近期作答紀錄</h2></div>
    <div class="table-wrap">
        <table class="score-table">
            <thead><tr><th>章節</th><th>分數</th><th>時間</th></tr></thead>
            <tbody>
            <?php if (!$attempts): ?><tr><td colspan="3">目前沒有作答紀錄。</td></tr><?php endif; ?>
            <?php foreach ($attempts as $a): ?>
                <tr><td>Ch<?= (int)$a['chapter_id'] ?></td><td><?= (int)$a['score'] ?> / <?= (int)$a['total'] ?></td><td><?= h($a['taken_at']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php render_footer(); ?>
