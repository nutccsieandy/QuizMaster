<?php
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/chapters.php';

function render_chapter_page(int $chapterId): void
{
    $account = require_login();
    logout_if_requested();
    ensure_quiz_schema();
    $allChapters = chapters();
    if (!isset($allChapters[$chapterId])) {
        header('Location: main.php');
        exit;
    }
    $chapter = $allChapters[$chapterId];
    $message = '';
    $details = [];
    $questions = quiz_questions($chapterId, true);

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_quiz'])) {
        $result = grade_choice_quiz($chapterId, $_POST);
        save_quiz_score($account, $chapterId, $result['score'], $result['total']);
        $message = '答題完成，本章得分：' . $result['score'] . ' / ' . $result['total'];
        $details = $result['details'];
    }

    render_header($chapter['title'], true);
    ?>
    <section class="lesson-layout">
        <article class="card lesson-content">
            <div class="chapter-head">
                <span class="lesson-badge">Ch<?= (int)$chapterId ?></span>
                <h1><?= h($chapter['title']) ?></h1>
            </div>
            <?= $chapter['content'] ?>
        </article>

        <section class="card">
            <div class="section-title compact"><h2>章節測驗</h2><span class="tag"><?= count($questions) ?> 題</span></div>
            <?php if ($message): ?><div class="alert alert-success"><?= h($message) ?></div><?php endif; ?>
            <?php if (!$questions): ?>
                <div class="empty-state">目前尚未建立本章題目，請由後台題庫管理匯入或新增題目。</div>
            <?php else: ?>
                <form method="post" class="quiz">
                    <?php foreach ($questions as $q): ?>
                        <div class="question">
                            <p><?= (int)$q['question_no'] ?>. <?= h($q['question']) ?></p>
                            <?php foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $letter => $field): ?>
                                <label class="radio-row">
                                    <input type="radio" name="q<?= (int)$q['id'] ?>" value="<?= h($letter) ?>" required>
                                    <?= h($letter) ?>. <?= h($q[$field]) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                    <div class="actions">
                        <button class="btn" type="submit" name="send_quiz">送出作答</button>
                        <a class="btn btn-dark" href="main.php">返回課程首頁</a>
                    </div>
                </form>
            <?php endif; ?>
        </section>
    </section>
    <?php render_footer();
}
?>
