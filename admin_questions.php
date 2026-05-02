<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/chapters.php';

$admin = require_admin('admin_login.php');
logout_if_requested();
ensure_quiz_schema();
$chapters = chapters();
$message = '';
$error = '';
$editing = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'import_csv') {
        $result = import_question_bank_csv($_FILES['question_bank_csv']['tmp_name'] ?? '');
        if ($result['ok']) $message = $result['message']; else $error = $result['message'];
    } elseif ($action === 'save_question') {
        $result = save_question_from_post($_POST);
        if ($result['ok']) $message = $result['message']; else $error = $result['message'];
    } elseif ($action === 'delete_question') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = db()->prepare('DELETE FROM quiz_questions WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $message = '題目已刪除。';
        }
    } elseif ($action === 'toggle_question') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = db()->prepare('UPDATE quiz_questions SET active = IF(active=1,0,1) WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $message = '題目狀態已切換。';
        }
    }
}

$editId = (int)($_GET['edit'] ?? 0);
if ($editId > 0) $editing = get_question_by_id($editId);
$filterChapter = (int)($_GET['chapter_id'] ?? 0);
$questions = quiz_questions($filterChapter, false);

render_header('題庫管理', true);
?>
<section class="admin-hero compact-hero">
    <div>
        <p class="eyebrow">Question Bank</p>
        <h1>題庫管理</h1>
    </div>
    <a class="btn btn-dark" href="admin.php">返回後台</a>
</section>

<?php if ($message): ?><div class="alert alert-success"><?= h($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>

<section class="app-card">
    <div class="section-title compact"><h2>CSV 匯入</h2></div>
    <form method="post" enctype="multipart/form-data" class="upload-grid single-upload">
        <input type="hidden" name="action" value="import_csv">
        <label class="file-box"><span>題庫 CSV</span><input type="file" name="question_bank_csv" accept=".csv,text/csv" required></label>
        <button class="btn" type="submit">匯入題庫</button>
    </form>
    <div class="csv-format"><strong>欄位：</strong>chapter_id, question_no, question, option_a, option_b, option_c, option_d, answer<br><strong>答案格式：</strong>A、B、C、D</div>
</section>

<section class="app-card">
    <div class="section-title compact"><h2><?= $editing ? '編輯題目' : '新增題目' ?></h2></div>
    <form method="post" class="question-form">
        <input type="hidden" name="action" value="save_question">
        <input type="hidden" name="id" value="<?= h((string)($editing['id'] ?? 0)) ?>">
        <div class="form-grid-2">
            <label class="form-row"><span>章節</span><select class="input" name="chapter_id" required><?php foreach ($chapters as $id => $ch): ?><option value="<?= (int)$id ?>" <?= (int)($editing['chapter_id'] ?? $filterChapter) === (int)$id ? 'selected' : '' ?>>Ch<?= (int)$id ?> <?= h($ch['title']) ?></option><?php endforeach; ?></select></label>
            <label class="form-row"><span>題號</span><input class="input" type="number" min="1" name="question_no" value="<?= h((string)($editing['question_no'] ?? '')) ?>" required></label>
        </div>
        <label class="form-row"><span>題目</span><textarea class="input" name="question" rows="3" required><?= h((string)($editing['question'] ?? '')) ?></textarea></label>
        <div class="form-grid-2">
            <?php foreach (['option_a'=>'選項 A','option_b'=>'選項 B','option_c'=>'選項 C','option_d'=>'選項 D'] as $field => $label): ?>
                <label class="form-row"><span><?= h($label) ?></span><input class="input" name="<?= h($field) ?>" value="<?= h((string)($editing[$field] ?? '')) ?>" required></label>
            <?php endforeach; ?>
        </div>
        <div class="form-grid-2">
            <label class="form-row"><span>正確答案</span><select class="input" name="answer" required><?php foreach (['A','B','C','D'] as $letter): ?><option value="<?= $letter ?>" <?= ($editing['answer'] ?? '') === $letter ? 'selected' : '' ?>><?= $letter ?></option><?php endforeach; ?></select></label>
            <label class="check-row"><input type="checkbox" name="active" <?= ((int)($editing['active'] ?? 1) === 1) ? 'checked' : '' ?>> 啟用題目</label>
        </div>
        <div class="actions"><button class="btn" type="submit">儲存題目</button><?php if ($editing): ?><a class="btn btn-ghost" href="admin_questions.php">取消編輯</a><?php endif; ?></div>
    </form>
</section>

<section class="app-card">
    <div class="section-title compact"><h2>題目列表</h2><div class="filter-pills"><a class="<?= $filterChapter === 0 ? 'active' : '' ?>" href="admin_questions.php">全部</a><?php foreach ($chapters as $id => $ch): ?><a class="<?= $filterChapter === (int)$id ? 'active' : '' ?>" href="admin_questions.php?chapter_id=<?= (int)$id ?>">Ch<?= (int)$id ?></a><?php endforeach; ?></div></div>
    <div class="table-wrap">
        <table class="score-table admin-table question-table">
            <thead><tr><th>章節</th><th>題號</th><th>題目</th><th>答案</th><th>狀態</th><th>操作</th></tr></thead>
            <tbody>
            <?php if (!$questions): ?>
                <tr><td colspan="6">目前沒有題目。</td></tr>
            <?php endif; ?>
            <?php foreach ($questions as $q): ?>
                <tr>
                    <td>Ch<?= (int)$q['chapter_id'] ?></td>
                    <td><?= (int)$q['question_no'] ?></td>
                    <td class="question-cell"><?= h($q['question']) ?></td>
                    <td><strong><?= h($q['answer']) ?></strong></td>
                    <td><?= (int)$q['active'] === 1 ? '<span class="tag ok">啟用</span>' : '<span class="tag off">停用</span>' ?></td>
                    <td>
                        <div class="inline-actions">
                            <a class="btn btn-small" href="admin_questions.php?edit=<?= (int)$q['id'] ?>">編輯</a>
                            <form method="post" onsubmit="return confirm('確認切換狀態？');"><input type="hidden" name="action" value="toggle_question"><input type="hidden" name="id" value="<?= (int)$q['id'] ?>"><button class="btn btn-small btn-secondary" type="submit">切換</button></form>
                            <form method="post" onsubmit="return confirm('確認刪除題目？');"><input type="hidden" name="action" value="delete_question"><input type="hidden" name="id" value="<?= (int)$q['id'] ?>"><button class="btn btn-small btn-danger" type="submit">刪除</button></form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php render_footer(); ?>
