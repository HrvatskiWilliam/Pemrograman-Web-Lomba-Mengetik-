<?php
require_once 'config/db.php';

$error = '';
$success = '';
$activeTab = 'signin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'guest') {
        $_SESSION['is_guest'] = true;
        $_SESSION['role'] = 'guest';
        $_SESSION['nama'] = 'Guest';
        $_SESSION['coin'] = 200;
        $_SESSION['active_car_id'] = 1;
        header('Location: home.php');
        exit;
    }

    if ($action === 'register') {
        $activeTab = 'signup';
        $nama      = trim($_POST['nama'] ?? '');
        $tgl_lahir = trim($_POST['tgl_lahir'] ?? '');
        $umur      = trim($_POST['umur'] ?? '');
        $alamat    = trim($_POST['alamat'] ?? '');
        $sandi     = $_POST['sandi'] ?? '';

        if ($nama === '' || $sandi === '') {
            $error = 'Nama dan sandi wajib diisi.';
        } else {
            $stmt = $conn->prepare('SELECT id, sandi FROM users WHERE nama = ? LIMIT 1');
            $stmt->bind_param('s', $nama);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $error = 'Nama sudah terdaftar.';
                $stmt->close();
            } else {
                $stmt->close();
                $hash = password_hash($sandi, PASSWORD_DEFAULT);
                $umurVal = ($umur === '') ? null : (int) $umur;
                $tglVal = ($tgl_lahir === '') ? null : $tgl_lahir;

                $conn->begin_transaction();
                try {
                    $stmt = $conn->prepare(
                        'INSERT INTO users (nama, tgl_lahir, umur, alamat, sandi, role, coin, active_car_id) VALUES (?, ?, ?, ?, ?, \'user\', 200, 1)'
                    );
                    $stmt->bind_param('ssiss', $nama, $tglVal, $umurVal, $alamat, $hash);
                    $stmt->execute();
                    $userId = $stmt->insert_id;
                    $stmt->close();

                    $stmt = $conn->prepare('INSERT INTO user_cars (user_id, car_id) VALUES (?, 1)');
                    $stmt->bind_param('i', $userId);
                    $stmt->execute();
                    $stmt->close();

                    $conn->commit();

                    $_SESSION['is_guest'] = false;
                    $_SESSION['user_id'] = $userId;
                    $_SESSION['role'] = 'user';
                    $_SESSION['nama'] = $nama;
                    $_SESSION['coin'] = 200;
                    $_SESSION['points'] = 0;
                    $_SESSION['active_car_id'] = 1;
                    header('Location: home.php');
                    exit;
                } catch (Throwable $e) {
                    $conn->rollback();
                    $error = 'Pendaftaran gagal. Coba lagi.';
                }
            }
        }
    }

    if ($action === 'login') {
        $activeTab = 'signin';
        $nama  = trim($_POST['nama'] ?? '');
        $sandi = $_POST['sandi'] ?? '';

        if ($nama === '' || $sandi === '') {
            $error = 'Nama dan sandi wajib diisi.';
        } else {
            $stmt = $conn->prepare('SELECT id, nama, sandi, role, coin, points, active_car_id FROM users WHERE nama = ? LIMIT 1');
            $stmt->bind_param('s', $nama);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            $stmt->close();

            $ok = false;
            if ($user) {
                $ok = password_verify($sandi, $user['sandi']) || hash_equals($user['sandi'], $sandi);
            }

            if ($ok) {
                $_SESSION['is_guest'] = false;
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['role'] = $user['role'] ?? 'user';
                $_SESSION['nama'] = $user['nama'];
                $_SESSION['coin'] = (int) $user['coin'];
                $_SESSION['points'] = (int) ($user['points'] ?? 0);
                $_SESSION['active_car_id'] = (int) ($user['active_car_id'] ?? 1);
                header('Location: home.php');
                exit;
            }
            $error = 'Nama atau sandi salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Masuk — Balap²</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
  .auth-wrap{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;}
  .auth-box{width:min(440px,100%);}
  .auth-box h1{text-align:center;color:var(--orange);font-style:italic;margin:0 0 18px;}
  .auth-box h1 sup{color:var(--blue);}
  .tabs{display:flex;gap:8px;margin-bottom:16px;}
  .tab-btn{flex:1;padding:12px;border:2px solid var(--blue);background:transparent;color:var(--white);font-weight:bold;cursor:pointer;border-radius:8px;}
  .tab-btn.active{background:linear-gradient(135deg,#ff1e27,#b3000c);border-color:var(--orange);color:#fff;}
  .auth-box label{display:block;margin:12px 0 6px;font-size:14px;color:#cfe3f5;}
  .auth-box input{width:100%;box-sizing:border-box;padding:12px;border-radius:8px;border:2px solid var(--blue);background:#0b0c10;color:var(--white);}
  .auth-box input:focus{outline:none;border-color:var(--orange);}
  .btn{width:100%;margin-top:18px;padding:13px;border:none;border-radius:999px;background:linear-gradient(135deg,#ff1e27,#b3000c);color:#fff;font-weight:900;font-style:italic;letter-spacing:1px;cursor:pointer;}
  .btn-guest{margin-top:10px;background:linear-gradient(135deg,var(--blue),#b3000c);}
  .alert{padding:12px;border-radius:8px;margin-bottom:14px;text-align:center;}
  .alert.error{background:#3a1414;border:2px solid var(--red);}
  .alert.success{background:#12331f;border:2px solid #2ecc71;}
  .tab-panel{display:none;}
  .tab-panel.active{display:block;}
  .back{display:block;text-align:center;margin-top:16px;color:var(--orange);text-decoration:none;}
</style>
</head>
<body>
<?php include 'includes/bg_video.php'; ?>
  <main class="auth-wrap">
    <section class="card auth-box">
      <h1>Balap<sup>2</sup></h1>

      <?php if ($error): ?><div class="alert error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
      <?php if ($success): ?><div class="alert success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

      <div class="tabs" role="tablist">
        <button type="button" class="tab-btn <?= $activeTab === 'signin' ? 'active' : '' ?>" data-tab="signin" onclick="showTab('signin', this)">Masuk</button>
        <button type="button" class="tab-btn <?= $activeTab === 'signup' ? 'active' : '' ?>" data-tab="signup" onclick="showTab('signup', this)">Buat Akun</button>
      </div>

      <div id="tab-signin" class="tab-panel <?= $activeTab === 'signin' ? 'active' : '' ?>">
        <form method="post" action="auth.php">
          <input type="hidden" name="action" value="login">
          <label for="login-nama">Nama</label>
          <input id="login-nama" name="nama" type="text" required autocomplete="username">
          <label for="login-sandi">Sandi</label>
          <input id="login-sandi" name="sandi" type="password" required autocomplete="current-password">
          <button class="btn btn-victory" type="submit">Masuk</button>
        </form>
      </div>

      <div id="tab-signup" class="tab-panel <?= $activeTab === 'signup' ? 'active' : '' ?>">
        <form method="post" action="auth.php">
          <input type="hidden" name="action" value="register">
          <label for="reg-nama">Nama</label>
          <input id="reg-nama" name="nama" type="text" required autocomplete="name">
          <label for="reg-tgl">Tanggal Lahir</label>
          <input id="reg-tgl" name="tgl_lahir" type="date">
          <label for="reg-umur">Umur</label>
          <input id="reg-umur" name="umur" type="number" min="0">
          <label for="reg-alamat">Alamat</label>
          <input id="reg-alamat" name="alamat" type="text">
          <label for="reg-sandi">Sandi</label>
          <input id="reg-sandi" name="sandi" type="password" required autocomplete="new-password">
          <button class="btn" type="submit">Buat Akun</button>
        </form>
      </div>

      <form method="post" action="auth.php">
        <input type="hidden" name="action" value="guest">
        <button class="btn btn-victory btn-guest" type="submit">Masuk sebagai Guest</button>
      </form>

      <a class="back" href="index.php">← Kembali</a>
    </section>
  </main>

<script>
function showTab(name, btn) {
  document.querySelectorAll('.tab-panel').forEach(function(el){ el.classList.remove('active'); });
  document.querySelectorAll('.tab-btn').forEach(function(el){ el.classList.remove('active'); });
  document.getElementById('tab-' + name).classList.add('active');
  btn.classList.add('active');
}
</script>
<script src="assets/js/sound.js"></script>
</body>
</html>
