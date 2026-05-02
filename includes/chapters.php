<?php
const SCORE_COLUMNS = [
    1 => 'CN',
    2 => 'VA',
    3 => 'DC',
    4 => 'LP',
    5 => 'FC',
    6 => 'AZ',
];

function chapters(): array
{
    return [
        1 => [
            'title' => 'Ch1-程式語言概論',
            'desc' => '認識程式語言、前端/後端與 Python 的學習定位。',
            'content' => '<h2>學習重點</h2><p>程式語言是人類與電腦溝通的工具。高階語言較接近人類語言，適合初學者，例如 Python、C#、Java；低階語言較接近硬體運作，常見代表為 C/C++。</p><p>網頁系統通常可分為前端、後端與資料庫：前端負責畫面，後端負責商業邏輯，資料庫負責資料保存。</p>',
        ],
        2 => [
            'title' => 'Ch2-變數',
            'desc' => '理解整數、浮點數、字串與布林值。',
            'content' => '<h2>學習重點</h2><p>變數用來儲存資料。Python 常見型態包含 <code>int</code> 整數、<code>float</code> 浮點數、<code>str</code> 字串、<code>bool</code> 布林值。</p><p>使用 <code>type(變數名稱)</code> 可以觀察變數型態。</p>',
        ],
        3 => [
            'title' => 'Ch3-條件判斷',
            'desc' => '使用 if、elif、else 控制程式分支。',
            'content' => '<h2>學習重點</h2><p>條件判斷讓程式依照不同情況執行不同動作。Python 常見寫法為 <code>if</code>、<code>elif</code>、<code>else</code>。</p><p>例如：分數大於 90 印出 A，否則再判斷是否大於 80，最後進入 else。</p>',
        ],
        4 => [
            'title' => 'Ch4-程式迴圈',
            'desc' => '理解 for 迴圈與 range 的次數控制。',
            'content' => '<h2>學習重點</h2><p>迴圈用來重複執行程式。Python 常用 <code>for i in range(1, 10)</code>，會產生 1 到 9，因此執行 9 次。</p><p>另一種迴圈是 <code>while</code>，適合在條件成立時持續執行。</p>',
        ],
        5 => [
            'title' => 'Ch5-程式函數',
            'desc' => '理解函數、參數與模組化概念。',
            'content' => '<h2>學習重點</h2><p>函數可以把重複使用的程式碼包裝起來，讓程式更容易維護。Python 使用 <code>def 函數名稱()</code> 定義函數。</p><p>函數可分為有參數與無參數。參數能讓函數接收外部資料並進行運算。</p>',
        ],
        6 => [
            'title' => 'Ch6-Python 數據分析',
            'desc' => '認識資料表、索引與常見分析套件。',
            'content' => '<h2>學習重點</h2><p>Python 可透過 pandas、NumPy、Matplotlib 等套件進行資料分析。資料表通常包含列、欄與索引。</p><p>資料分析基本流程包含取得資料、清理資料、分析資料與視覺化結果。</p>',
        ],
    ];
}

function ensure_quiz_schema(): void
{
    db()->query("CREATE TABLE IF NOT EXISTS quiz_questions (
        id int NOT NULL AUTO_INCREMENT,
        chapter_id int NOT NULL,
        question_no int NOT NULL,
        question text NOT NULL,
        option_a varchar(255) NOT NULL,
        option_b varchar(255) NOT NULL,
        option_c varchar(255) NOT NULL,
        option_d varchar(255) NOT NULL,
        answer char(1) NOT NULL,
        active tinyint(1) NOT NULL DEFAULT 1,
        created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_quiz_question (chapter_id, question_no)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    db()->query("CREATE TABLE IF NOT EXISTS quiz_attempts (
        id int NOT NULL AUTO_INCREMENT,
        account varchar(50) NOT NULL,
        chapter_id int NOT NULL,
        score int NOT NULL DEFAULT 0,
        total int NOT NULL DEFAULT 0,
        taken_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_attempt_user_chapter (account, chapter_id),
        CONSTRAINT fk_attempt_user FOREIGN KEY (account) REFERENCES `user`(AC) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Backward compatibility for older generated versions.
    try { db()->query("ALTER TABLE quiz_questions CHANGE question_text question text NOT NULL"); } catch (Throwable $e) {}
    try { db()->query("ALTER TABLE quiz_questions CHANGE correct_answer answer char(1) NOT NULL"); } catch (Throwable $e) {}
}

function table_exists(string $table): bool
{
    try {
        $stmt = db()->prepare('SHOW TABLES LIKE ?');
        $stmt->bind_param('s', $table);
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    } catch (Throwable $e) {
        return false;
    }
}

function quiz_questions(int $chapterId = 0, bool $activeOnly = true): array
{
    if (!table_exists('quiz_questions')) {
        return [];
    }
    $where = [];
    $types = '';
    $params = [];
    if ($chapterId > 0) {
        $where[] = 'chapter_id = ?';
        $types .= 'i';
        $params[] = $chapterId;
    }
    if ($activeOnly) {
        $where[] = 'active = 1';
    }
    $sql = 'SELECT id, chapter_id, question_no, question, option_a, option_b, option_c, option_d, answer, active FROM quiz_questions';
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY chapter_id ASC, question_no ASC, id ASC';
    $stmt = db()->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function chapter_question_count(int $chapterId): int
{
    if (!table_exists('quiz_questions')) return 0;
    $stmt = db()->prepare('SELECT COUNT(*) AS total FROM quiz_questions WHERE chapter_id = ? AND active = 1');
    $stmt->bind_param('i', $chapterId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return (int)($row['total'] ?? 0);
}

function chapter_max_score(int $chapterId, array $chapter = []): int
{
    return chapter_question_count($chapterId);
}

function grade_choice_quiz(int $chapterId, array $post): array
{
    $questions = quiz_questions($chapterId, true);
    $score = 0;
    $details = [];
    foreach ($questions as $q) {
        $field = 'q' . (int)$q['id'];
        $selected = strtoupper(trim((string)($post[$field] ?? '')));
        $answer = strtoupper(trim((string)$q['answer']));
        $correct = $selected !== '' && $selected === $answer;
        if ($correct) $score++;
        $details[] = [
            'question_no' => (int)$q['question_no'],
            'selected' => $selected,
            'answer' => $answer,
            'correct' => $correct,
        ];
    }
    return ['score' => $score, 'total' => count($questions), 'details' => $details];
}

function save_quiz_score(string $account, int $chapterId, int $score, int $total): void
{
    $column = SCORE_COLUMNS[$chapterId] ?? null;
    if ($column !== null) {
        $sql = 'UPDATE `user` SET ' . $column . ' = ? WHERE AC = ?';
        $stmt = db()->prepare($sql);
        $stmt->bind_param('is', $score, $account);
        $stmt->execute();
    }
    $stmt = db()->prepare('INSERT INTO quiz_attempts (account, chapter_id, score, total) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('siii', $account, $chapterId, $score, $total);
    $stmt->execute();
}

function csv_header_map(array $row): array
{
    $map = [];
    foreach ($row as $i => $name) {
        $key = strtolower(trim((string)$name));
        $key = preg_replace('/^\xEF\xBB\xBF/', '', $key);
        $key = str_replace([' ', '-', '　'], '_', $key);
        $map[$key] = $i;
    }
    return $map;
}

function csv_value(array $row, array $map, string $key): string
{
    return isset($map[$key]) ? trim((string)($row[$map[$key]] ?? '')) : '';
}

function required_csv_headers(array $map): array
{
    $required = ['chapter_id', 'question_no', 'question', 'option_a', 'option_b', 'option_c', 'option_d', 'answer'];
    $missing = [];
    foreach ($required as $key) {
        if (!array_key_exists($key, $map)) $missing[] = $key;
    }
    return $missing;
}

function import_question_bank_csv(string $csvFile): array
{
    if (!is_uploaded_file($csvFile)) {
        return ['ok' => false, 'message' => '請上傳題庫 CSV 檔案。'];
    }
    ensure_quiz_schema();
    $fh = fopen($csvFile, 'r');
    if ($fh === false) return ['ok' => false, 'message' => 'CSV 無法讀取。'];
    $header = fgetcsv($fh);
    if (!$header) { fclose($fh); return ['ok' => false, 'message' => 'CSV 沒有標題列。']; }
    $map = csv_header_map($header);
    $missing = required_csv_headers($map);
    if ($missing) {
        fclose($fh);
        return ['ok' => false, 'message' => 'CSV 缺少欄位：' . implode(', ', $missing)];
    }

    $stmt = db()->prepare('INSERT INTO quiz_questions (chapter_id, question_no, question, option_a, option_b, option_c, option_d, answer, active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1) ON DUPLICATE KEY UPDATE question=VALUES(question), option_a=VALUES(option_a), option_b=VALUES(option_b), option_c=VALUES(option_c), option_d=VALUES(option_d), answer=VALUES(answer), active=1');
    $line = 1;
    $success = 0;
    $errors = [];
    $chapters = chapters();

    while (($row = fgetcsv($fh)) !== false) {
        $line++;
        if (count($row) === 1 && trim((string)$row[0]) === '') continue;
        $chapterId = (int)csv_value($row, $map, 'chapter_id');
        $questionNo = (int)csv_value($row, $map, 'question_no');
        $question = csv_value($row, $map, 'question');
        $a = csv_value($row, $map, 'option_a');
        $b = csv_value($row, $map, 'option_b');
        $c = csv_value($row, $map, 'option_c');
        $d = csv_value($row, $map, 'option_d');
        $answer = strtoupper(csv_value($row, $map, 'answer'));
        $rowErrors = [];
        if (!isset($chapters[$chapterId])) $rowErrors[] = 'chapter_id 必須是 1 到 6';
        if ($questionNo <= 0) $rowErrors[] = 'question_no 必須大於 0';
        if ($question === '') $rowErrors[] = 'question 不可空白';
        if ($a === '' || $b === '' || $c === '' || $d === '') $rowErrors[] = '四個選項都必填';
        if (!in_array($answer, ['A','B','C','D'], true)) $rowErrors[] = 'answer 必須是 A、B、C、D';
        if ($rowErrors) {
            $errors[] = '第 ' . $line . ' 行：' . implode('；', $rowErrors);
            continue;
        }
        $stmt->bind_param('iissssss', $chapterId, $questionNo, $question, $a, $b, $c, $d, $answer);
        $stmt->execute();
        $success++;
    }
    fclose($fh);
    $message = '匯入完成：成功 ' . $success . ' 題。';
    if ($errors) {
        $message .= ' 失敗 ' . count($errors) . ' 筆。' . implode(' ', array_slice($errors, 0, 8));
    }
    return ['ok' => $success > 0, 'message' => $message];
}

function save_question_from_post(array $post): array
{
    ensure_quiz_schema();
    $id = (int)($post['id'] ?? 0);
    $chapterId = (int)($post['chapter_id'] ?? 0);
    $questionNo = (int)($post['question_no'] ?? 0);
    $question = trim((string)($post['question'] ?? ''));
    $a = trim((string)($post['option_a'] ?? ''));
    $b = trim((string)($post['option_b'] ?? ''));
    $c = trim((string)($post['option_c'] ?? ''));
    $d = trim((string)($post['option_d'] ?? ''));
    $answer = strtoupper(trim((string)($post['answer'] ?? '')));
    $active = isset($post['active']) ? 1 : 0;
    $chapters = chapters();
    if (!isset($chapters[$chapterId]) || $questionNo <= 0 || $question === '' || $a === '' || $b === '' || $c === '' || $d === '' || !in_array($answer, ['A','B','C','D'], true)) {
        return ['ok' => false, 'message' => '請確認章節、題號、題目、四個選項與答案皆正確。'];
    }
    if ($id > 0) {
        $stmt = db()->prepare('UPDATE quiz_questions SET chapter_id=?, question_no=?, question=?, option_a=?, option_b=?, option_c=?, option_d=?, answer=?, active=? WHERE id=?');
        $stmt->bind_param('iissssssii', $chapterId, $questionNo, $question, $a, $b, $c, $d, $answer, $active, $id);
        $stmt->execute();
        return ['ok' => true, 'message' => '題目已更新。'];
    }
    $stmt = db()->prepare('INSERT INTO quiz_questions (chapter_id, question_no, question, option_a, option_b, option_c, option_d, answer, active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE question=VALUES(question), option_a=VALUES(option_a), option_b=VALUES(option_b), option_c=VALUES(option_c), option_d=VALUES(option_d), answer=VALUES(answer), active=VALUES(active)');
    $stmt->bind_param('iissssssi', $chapterId, $questionNo, $question, $a, $b, $c, $d, $answer, $active);
    $stmt->execute();
    return ['ok' => true, 'message' => '題目已新增。'];
}

function get_question_by_id(int $id): ?array
{
    ensure_quiz_schema();
    $stmt = db()->prepare('SELECT * FROM quiz_questions WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row ?: null;
}
?>
