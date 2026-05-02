<?php
require_once __DIR__ . '/includes/layout.php';
$account = require_login();
logout_if_requested();
render_header('團隊介紹', true);
?>
<section class="app-card">
    <h1>團隊介紹</h1>
    <div class="img-strip">
        <img src="01.jpg" alt="專題展示圖一">
        <img src="02.jpg" alt="專題展示圖二">
        <img src="03.jpg" alt="專題展示圖三">
    </div>
</section>
<?php render_footer(); ?>
