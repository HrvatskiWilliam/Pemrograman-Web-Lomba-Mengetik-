
<?php
$page_title = 'Welcome';
require 'includes/header.php';
?>

<section class="hero welcome">
    <div class="hero-copy">
        <p class="eyebrow">WELCOME TO THE GAME ZONE</p>

        <h1>BALAP<span>²</span></h1>

        <p class="lead">
            Asah kecepatan, uji fokus, dan tantang kemampuanmu melalui berbagai mini game seru.
        </p>

        <a class="button primary" href="<?= !empty($_SESSION['user_id'])?'dashboard.php':'register.php' ?>">
            Mulai Bermain <span>→</span>
        </a>

        <p class="muted">
            Buat akun gratis untuk menyimpan skor permainanmu.
        </p>
    </div>

    <div class="hero-art">
        <div class="orbit orbit-one"></div>
        <div class="orbit orbit-two"></div>
        <div class="game-symbol">B²</div>
        <div class="speed-lines"></div>
    </div>
</section>

<?php
require 'includes/footer.php';
?>
