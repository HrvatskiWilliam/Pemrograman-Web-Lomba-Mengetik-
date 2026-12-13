<?php
require_once 'config/db.php';
if (empty($_SESSION['nama']) && empty($_SESSION['user_id']) && empty($_SESSION['is_guest'])) {
    header('Location: auth.php'); exit;
}
$coin = (int)($_SESSION['coin'] ?? 200);
$nama = $_SESSION['nama'] ?? 'Guest';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>About — Balap²</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
  .nav-coin{background:linear-gradient(135deg,#ff1e27,#b3000c);color:#fff;padding:6px 14px;border-radius:999px;font-weight:900;}
  .about-wrap{max-width:900px;margin:0 auto;padding:28px 20px 40px;}
  .about-wrap h1{font-style:italic;color:var(--orange);}
  .about-wrap h2{color:var(--blue);margin-top:28px;}
  .about-wrap p,.about-wrap li{color:#d7e6f5;line-height:1.65;}
</style>
</head>
<body>
<?php include 'includes/bg_video.php'; ?>
<nav class="navbar">
  <div>
    <span class="brand">Balap<sup>2</sup></span>
    <a href="home.php">Game</a>
    <a href="shop.php">Toko</a>
    <a href="garage.php">Garasi</a>
    <a href="about.php">About</a><a href="leaderboard.php">Leaderboard</a><a href="profile.php">Profil</a>
    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?><a href="admin_cars.php">Tambah Mobil</a><?php endif; ?>
  </div>
  <div>
    <button type="button" class="sound-toggle" data-sound-toggle aria-label="Suara">🔊</button><span class="nav-coin">🪙 <?= $coin ?> Coin — <?= htmlspecialchars($nama) ?></span>
    <a class="logout-btn" href="logout.php">Logout</a>
  </div>
</nav>

<main class="about-wrap">
  <h1>Tentang Balap²</h1>
  <p><strong>Balap²</strong> adalah web game edukasi bertema balap. Belajar terasa seperti pertandingan: selesaikan tantangan secepat mungkin, mobilmu melaju menuju garis finis, dan coin menjadi hadiah atas kecepatan serta ketepatan.</p>

  <h2>Fitur Game</h2>
  <ul>
    <li><strong>Mengetik</strong> — tiga level (Easy, Medium, Hard) untuk melatih kecepatan dan akurasi ketik (WPM).</li>
    <li><strong>Cari Kata</strong> — duel menemukan 5 kata otomotif acak di papan 10×10 melawan AI di lintasan balap; setiap kata yang ditemukan memajukan mobilmu 20% menuju garis finish.</li>
    <li><strong>Wawasan Umum</strong> — jawab kuis pengetahuan umum melawan waktu.</li>
    <li><strong>Coming Soon</strong> — mode baru sedang disiapkan.</li>
  </ul>

  <h2>Fitur Akun dan Mobil</h2>
  <ul>
    <li>Daftar akun mendapat <strong>200 coin</strong> dan mobil pertama gratis.</li>
    <li><strong>Toko</strong> — beli mobil dengan coin. Setiap mobil punya harga dan bonus kecepatan berbeda.</li>
    <li><strong>Garasi</strong> — lihat mobil milikmu dan pilih mobil aktif yang dipakai balapan.</li>
    <li><strong>Tambah Mobil</strong> — tambah item toko baru kapan saja dari web: nama, harga coin, warna hex, dan speed bonus.</li>
    <li>Masuk sebagai <strong>Guest</strong> tanpa akun database untuk mencoba langsung.</li>
  </ul>

  <h2>Skor</h2>
  <p>Setiap permainan mencatat skor terbaikmu, seperti WPM dan waktu tempuh, agar progres belajar mudah dipantau dan dibandingkan.</p>
</main>
<script src="assets/js/sound.js"></script>
</body>
</html>
