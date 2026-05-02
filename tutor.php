<?php
require_once __DIR__ . '/includes/layout.php';
$account = require_login();
logout_if_requested();
render_header('教學影音', true);
?>
<section class="app-card">
    <h1>教學影音與 Colab 教學</h1>
    <div class="resource-list">
        <a href="https://docs.python.org/zh-tw/3/tutorial/">Python 官方教學文件</a>
        <a href="https://www.w3schools.com/python/">W3Schools Python Tutorial</a>
        <a href="https://www.youtube.com/playlist?list=PLFU9sIOfhsY7mbc6qYQaXDx9cZ5hGRY94">Python 教學影片播放清單</a>
    </div>
    <div class="actions">
        <a class="btn" href="main.php">返回首頁</a>
    </div>
</section>
<?php render_footer(); ?>
