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
$earned = 0;
$possible = 0;
$completed = 0;
foreach ($chapters as $id => $chapter) {
    $column = SCORE_COLUMNS[$id];
    $score = (int)($scores[$column] ?? 0);
    $max = chapter_question_count($id);
    $earned += $score;
    $possible += $max;
    if ($max > 0 && $score > 0) $completed++;
}
$progress = $possible > 0 ? round(($earned / $possible) * 100) : 0;
render_header('系統首頁', true);
?>
<section class="app-hero compact-hero">
    <div>
        <p class="eyebrow">Dashboard</p>
        <h1><?= h($account) ?></h1>
        <div class="actions">
            <a class="btn" href="sum.php">成績查詢</a>
            <?php if (is_admin_account($account)): ?><a class="btn btn-secondary" href="admin.php">後台管理</a><?php endif; ?>
        </div>
    </div>
    <div class="phone-card compact-phone">
        <div class="stat-ring"><span><?= $progress ?>%</span></div>
        <p>完成率</p>
        <small><?= $completed ?> / <?= count($chapters) ?></small>
    </div>
</section>

<section class="stats-grid">
    <article class="mini-card"><span>目前分數</span><strong><?= $earned ?></strong><small>滿分 <?= $possible ?></small></article>
    <article class="mini-card"><span>章節數</span><strong><?= count($chapters) ?></strong><small>課程單元</small></article>
    <article class="mini-card"><span>已作答章節</span><strong><?= $completed ?></strong><small>有得分紀錄</small></article>
</section>

<section class="section-title"><h2>課程章節</h2></section>
<section class="lesson-grid">
    <?php foreach ($chapters as $id => $chapter): ?>
        <?php $column = SCORE_COLUMNS[$id]; $score = (int)($scores[$column] ?? 0); $max = chapter_question_count($id); $percent = $max > 0 ? min(100, (int)(($score / $max) * 100)) : 0; ?>
        <a class="lesson-card" href="ch<?= (int)$id ?>.php">
            <span class="lesson-badge">Ch<?= (int)$id ?></span>
            <h2><?= h($chapter['title']) ?></h2>
            <div class="progress-bar"><i style="width:<?= $percent ?>%"></i></div>
            <small><?= $score ?> / <?= $max ?> 分　<?= $max > 0 ? '' : '尚未建題' ?></small>
        </a>
    <?php endforeach; ?>
</section>
<?php render_footer(); ?>
