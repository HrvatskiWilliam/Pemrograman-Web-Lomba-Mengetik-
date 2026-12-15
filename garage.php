<?php
require_once 'config/db.php';
if (empty($_SESSION['nama']) && empty($_SESSION['user_id']) && empty($_SESSION['is_guest'])) {
    header('Location: auth.php'); exit;
}
if (empty($_SESSION['guest_cars'])) { $_SESSION['guest_cars'] = [1]; }
$isGuest = !empty($_SESSION['is_guest']);
$userId  = (int)($_SESSION['user_id'] ?? 0);
$message = '';

require_once 'includes/car_svg.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'select') {
    $carId = (int)($_POST['car_id'] ?? 0);
    if ($isGuest) {
        if (in_array($carId, $_SESSION['guest_cars'], true)) {
            $_SESSION['active_car_id'] = $carId;
            $message = 'Mobil aktif diganti.';
        }
    } else {
        $stmt = $conn->prepare('SELECT id FROM user_cars WHERE user_id = ? AND car_id = ? LIMIT 1');
        $stmt->bind_param('ii', $userId, $carId);
        $stmt->execute();
        $owned = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        if ($owned) {
            $stmt = $conn->prepare('UPDATE users SET active_car_id = ? WHERE id = ?');
            $stmt->bind_param('ii', $carId, $userId);
            $stmt->execute();
            $stmt->close();
            $_SESSION['active_car_id'] = $carId;
            $message = 'Mobil aktif diganti.';
        }
    }
}

if ($isGuest) {
    $ids = implode(',', array_map('intval', $_SESSION['guest_cars']));
    $myCars = $conn->query("SELECT id, name, price, color_code, speed_bonus, image_path FROM cars WHERE id IN ($ids) ORDER BY id ASC")->fetch_all(MYSQLI_ASSOC);
} else {
    $stmt = $conn->prepare(
        'SELECT c.id, c.name, c.price, c.color_code, c.speed_bonus, c.image_path
         FROM user_cars uc JOIN cars c ON c.id = uc.car_id
         WHERE uc.user_id = ? ORDER BY c.price ASC, c.id ASC'
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $myCars = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
$activeId = (int)($_SESSION['active_car_id'] ?? 1);
$coin = (int)($_SESSION['coin'] ?? 200);
$nama = $_SESSION['nama'] ?? 'Guest';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Garasi — Balap²</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
  .nav-coin{background:linear-gradient(135deg,#ff1e27,#b3000c);color:#fff;padding:6px 14px;border-radius:999px;font-weight:900;}
  .btn{display:inline-block;padding:10px 22px;border-radius:999px;border:2px solid var(--orange);background:linear-gradient(135deg,#ff1e27,#b3000c);color:#fff;font-weight:900;font-style:italic;cursor:pointer;}
  .badge{display:inline-block;padding:8px 18px;border-radius:999px;background:linear-gradient(135deg,#ff1e27,#b3000c);color:#fff;font-weight:900;}
  .alert{margin:18px 20px 0;padding:12px;border-radius:8px;text-align:center;background:#12331f;border:2px solid #2ecc71;}
  .bonus{color:var(--blue);font-weight:bold;}
  .page-title{padding:22px 20px 0;color:var(--orange);font-style:italic;margin:0;}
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

<h1 class="page-title">Garasi Saya</h1>
<?php if ($message): ?><div class="alert"><?= htmlspecialchars($message) ?></div><?php endif; ?>

<section class="grid">
  <?php if (!$myCars): ?>
    <div class="card"><p>Belum ada mobil. Kunjungi <a href="shop.php" style="color:var(--orange)">Toko</a>.</p></div>
  <?php endif; ?>
  <?php foreach ($myCars as $car): $active = ((int)$car['id'] === $activeId); ?>
    <div class="card">
      <?= render_car_svg((int)$car['id'], $car['color_code'], $car['name'], ['image_path' => $car['image_path'] ?? null]) ?>
      <h3><?= htmlspecialchars($car['name']) ?></h3>
      <?php if ((int)$car['speed_bonus'] > 0): ?>
        <span class="badge">⚡ Speed Bonus: +<?= (int)$car['speed_bonus'] ?>% (Special Edition)</span>
      <?php else: ?>
        <p class="bonus">Mobil Standar (Koleksi)</p>
      <?php endif; ?>
      <?php if ($active): ?>
        <span class="badge">Dipakai</span>
      <?php else: ?>
        <form method="post" action="garage.php">
          <input type="hidden" name="action" value="select">
          <input type="hidden" name="car_id" value="<?= (int)$car['id'] ?>">
          <button class="btn btn-pilih" type="submit">Pilih</button>
        </form>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</section>
<script src="assets/js/sound.js"></script>
</body>
</html>
