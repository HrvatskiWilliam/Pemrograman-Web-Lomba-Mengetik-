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
<title>Home — Balap²</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
  .nav-coin{background:linear-gradient(135deg,#ff1e27,#b3000c);color:#fff;padding:6px 14px;border-radius:999px;font-weight:900;}
  .btn{display:inline-block;padding:10px 22px;border-radius:999px;border:2px solid var(--orange);background:linear-gradient(135deg,#ff1e27,#b3000c);color:#fff;font-weight:900;font-style:italic;text-decoration:none;cursor:pointer;text-align:center;}
  .btn-blue{background:linear-gradient(135deg,var(--blue),#005f99);border-color:var(--blue);}
  .btn[disabled],.btn.disabled{background:#3a4350;border-color:#5a6572;color:#9aa5b1;cursor:not-allowed;box-shadow:none;}
  .btn-row{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px;}
  .welcome{padding:24px 20px 0;text-align:center;}
  .welcome h1{font-style:italic;color:var(--orange);margin:0 0 8px;}
  .welcome p{color:#9fb4c8;margin:0;}
  .track-mini{height:26px;margin:22px 20px 0;border:2px solid var(--blue);border-radius:999px;background:repeating-linear-gradient(90deg,#111 0 34px,#2a3441 34px 68px);position:relative;overflow:hidden;}
  .track-mini::after{content:"";position:absolute;top:50%;left:0;right:0;height:4px;background:repeating-linear-gradient(90deg,#fafafa 0 22px,transparent 22px 44px);transform:translateY(-50%);}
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

<main>
  <section class="welcome">
    <h1>Arena Balap Edukasi</h1>
    <p>Pilih game, kumpulkan coin, beli mobil yang lebih bagus.</p>
  </section>
  <div class="track-mini" aria-hidden="true"></div>

  <section class="grid">
    <div class="card">
      <h3>⌨️ Mengetik</h3>
      <p>Uji kecepatan dan ketepatan mengetikmu. Selesaikan lintasan lebih dulu untuk menang.</p>
      <div class="btn-row">
        <a class="btn btn-lvl" href="game_typing.php?level=easy">Easy</a>
        <a class="btn btn-lvl" href="game_typing.php?level=medium">Medium</a>
        <a class="btn btn-lvl" href="game_typing.php?level=hard">Hard</a>
      </div>
    </div>

    <div class="card">
      <h3>🔎 Cari Kata</h3>
      <p>Beradu cepat menemukan 5 kata otomotif tersembunyi melawan AI di lintasan balap. Mobil terdepan mencapai garis finish lebih dulu!</p>
      <div class="btn-row">
        <a class="btn btn-lvl" href="game_wordsearch.php?level=easy">Easy</a>
        <a class="btn btn-lvl" href="game_wordsearch.php?level=medium">Medium</a>
        <a class="btn btn-lvl" href="game_wordsearch.php?level=hard">Hard</a>
      </div>
    </div>

    <div class="card">
      <h3>🧠 Wawasan Umum</h3>
      <p>Jawab kuis pengetahuan umum secepat kilat dan pacu mobilmu menuju garis finis.</p>
      <div class="btn-row">
        <a class="btn btn-blue" href="game_quiz.php">Main</a>
      </div>
    </div>

    <div class="card">
      <h3>🚧 Coming Soon</h3>
      <p>Mode balap baru sedang disiapkan di pit stop. Nantikan update berikutnya.</p>
      <div class="btn-row">
        <button class="btn disabled" type="button" disabled>Coming Soon</button>
      </div>
    </div>
  </section>
</main>
<script src="assets/js/sound.js"></script>
</body>
</html>
