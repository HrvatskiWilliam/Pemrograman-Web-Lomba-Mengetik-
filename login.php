
<?php
require 'includes/config.php';
require 'includes/functions.php';

$page_title = 'Masuk';
$error = '';

if($_SERVER['REQUEST_METHOD']==='POST'){
    $q = $pdo->prepare('SELECT id,username,password FROM users WHERE username=? OR email=?');
    $q->execute([trim($_POST['identity']??''),trim($_POST['identity']??'')]);
    $u = $q->fetch();

    if($u && password_verify($_POST['password']??'',$u['password'])){
        session_regenerate_id(true);
        $_SESSION['user_id'] = $u['id'];
        header('Location: dashboard.php');
        exit;
    }

    $error = 'Username/email atau password salah.';
}

require 'includes/header.php';
?>

<section class="auth-wrap">
    <div class="auth-intro">
        <p class="eyebrow">READY, SET, TYPE!</p>

        <h1>Masuk dan<br><span>pecahkan rekor.</span></h1>

        <p>Setiap permainan adalah kesempatan untuk menjadi lebih cepat.</p>
    </div>

    <form class="panel auth-form" method="post">
        <h2>Selamat Datang</h2>

        <?php if($error): ?>
            <div class="alert"><?=e($error)?></div>
        <?php endif; ?>

        <label>Username atau Email
            <input name="identity" required placeholder="Masukkan akun">
        </label>

        <label>Password
            <input type="password" name="password" required placeholder="Masukkan password">
        </label>

        <button class="button primary full">Masuk</button>

        <p class="muted center">
            Belum punya akun? <a href="register.php">Daftar sekarang</a>
        </p>
    </form>
</section>

<?php
require 'includes/footer.php';
?>
