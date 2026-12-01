
<?php
require 'includes/config.php';
require 'includes/functions.php';

$page_title = 'Daftar';
$error = '';

if($_SERVER['REQUEST_METHOD']==='POST'){
    $username = trim($_POST['username']??'');
    $email = trim($_POST['email']??'');
    $password = $_POST['password']??'';

    if(strlen($username)<3 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<6){
        $error = 'Username minimal 3 karakter, email harus valid, dan password minimal 6 karakter.';
    } else {
        try{
            $q = $pdo->prepare('INSERT INTO users(username,email,password) VALUES(?,?,?)');
            $q->execute([$username,$email,password_hash($password,PASSWORD_DEFAULT)]);
            $_SESSION['user_id'] = $pdo->lastInsertId();
            header('Location: dashboard.php');
            exit;
        }catch(PDOException $e){
            $error = 'Username atau email sudah digunakan.';
        }
    }
}

require 'includes/header.php';
?>

<section class="auth-wrap">
    <div class="auth-intro">
        <p class="eyebrow">CREATE YOUR PLAYER</p>
        <h1>Buat akun,<br><span>mulai tantangan.</span></h1>
        <p>Simpan skor dan lihat perkembangan permainanmu.</p>
    </div>

    <form class="panel auth-form" method="post">
        <h2>Daftar Akun</h2>

        <?php if($error): ?>
            <div class="alert"><?=e($error)?></div>
        <?php endif; ?>

        <label>Username
            <input name="username" required minlength="3" maxlength="30" placeholder="Nama pemain">
        </label>

        <label>Email
            <input type="email" name="email" required placeholder="nama@email.com">
        </label>

        <label>Password
            <input type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter">
        </label>

        <button class="button primary full">Buat Akun</button>

        <p class="muted center">
            Sudah punya akun? <a href="login.php">Masuk di sini</a>
        </p>
    </form>
</section>

<?php
require 'includes/footer.php';
?>
