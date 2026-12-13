<?php
require_once 'config/db.php';
if (empty($_SESSION['nama']) && empty($_SESSION['user_id']) && empty($_SESSION['is_guest'])) {
    header('Location: auth.php'); exit;
}
if (empty($_SESSION['guest_cars'])) { $_SESSION['guest_cars'] = [1]; }
$isGuest = !empty($_SESSION['is_guest']);
$userId  = (int)($_SESSION['user_id'] ?? 0);
$message = '';
$error = '';

require_once 'includes/car_svg.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'buy') {
    $carId = (int)($_POST['car_id'] ?? 0);
    $stmt = $conn->prepare('SELECT id, name, price FROM cars WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $carId);
    $stmt->execute();
    $car = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$car) {
        $error = 'Mobil tidak ditemukan.';
    } elseif ($isGuest) {
        if (in_array($carId, $_SESSION['guest_cars'], true)) {
            $error = 'Mobil ini sudah dimiliki.';
        } elseif ((int)$_SESSION['coin'] < (int)$car['price']) {
            $error = 'Coin tidak cukup.';
        } else {
            $_SESSION['coin'] = (int)$_SESSION['coin'] - (int)$car['price'];
            $_SESSION['guest_cars'][] = $carId;
            $message = 'Berhasil membeli ' . $car['name'] . '!';
        }
    } else {
        $stmt = $conn->prepare('SELECT id FROM user_cars WHERE user_id = ? AND car_id = ? LIMIT 1');
        $stmt->bind_param('ii', $userId, $carId);
        $stmt->execute();
        $owned = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        if ($owned) {
            $error = 'Mobil ini sudah dimiliki.';
        } else {
            $price = (int)$car['price'];
            $conn->begin_transaction();
            try {
                $stmt = $conn->prepare('UPDATE users SET coin = coin - ? WHERE id = ? AND coin >= ?');
                $stmt->bind_param('iii', $price, $userId, $price);
                $stmt->execute();
                if ($stmt->affected_rows < 1) {
                    $stmt->close();
                    $conn->rollback();
                    $error = 'Coin tidak cukup.';
                } else {
                    $stmt->close();
                    $stmt = $conn->prepare('INSERT INTO user_cars (user_id, car_id) VALUES (?, ?)');
                    $stmt->bind_param('ii', $userId, $carId);
                    $stmt->execute();
                    $stmt->close();
                    $conn->commit();
                    $_SESSION['coin'] = (int)$_SESSION['coin'] - $price;
                    $message = 'Berhasil membeli ' . $car['name'] . '!';
                }
            } catch (Throwable $e) {
                $conn->rollback();
                $error = 'Pembelian gagal. Coba lagi.';
            }
        }
    }
}

$cars = $conn->query('SELECT id, name, price, color_code, speed_bonus, image_path FROM cars ORDER BY price ASC, id ASC')->fetch_all(MYSQLI_ASSOC);

$ownedIds = [];
if ($isGuest) {
    $ownedIds = $_SESSION['guest_cars'];
} else {
    $stmt = $conn->prepare('SELECT car_id FROM user_cars WHERE user_id = ?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) { $ownedIds[] = (int)$r['car_id']; }
    $stmt->close();
}
$coin = (int)($_SESSION['coin'] ?? 200);
$nama = $_SESSION['nama'] ?? 'Guest';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Toko — Balap²</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
  .nav-coin{background:linear-gradient(135deg,#ff1e27,#b3000c);color:#fff;padding:6px 14px;border-radius:999px;font-weight:900;}
  .btn{display:inline-block;padding:10px 22px;border-radius:999px;border:2px solid var(--orange);background:linear-gradient(135deg,#ff1e27,#b3000c);color:#fff;font-weight:900;font-style:italic;cursor:pointer;}
  .badge{display:inline-block;padding:8px 18px;border-radius:999px;border:2px solid var(--blue);color:var(--blue);font-weight:900;}
  .alert{margin:18px 20px 0;padding:12px;border-radius:8px;text-align:center;}
  .alert.error{background:#3a1414;border:2px solid var(--red);}
  .alert.success{background:#12331f;border:2px solid #2ecc71;}
  .price{color:var(--orange);font-weight:bold;}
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

<h1 class="page-title">Toko Mobil</h1>
<?php if ($error): ?><div class="alert error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if ($message): ?><div class="alert success"><?= htmlspecialchars($message) ?></div><?php endif; ?>

<section class="grid">
  <?php foreach ($cars as $car): $owned = in_array((int)$car['id'], $ownedIds, true); ?>
    <div class="card">
      <?= render_car_svg((int)$car['id'], $car['color_code'], $car['name'], ['image_path' => $car['image_path'] ?? null]) ?>
      <h3><?= htmlspecialchars($car['name']) ?></h3>
      <p class="price">🪙 <?= (int)$car['price'] ?> Coin</p>
      <?php if ((int)$car['speed_bonus'] > 0): ?>
        <span class="badge">⚡ Speed Bonus: +<?= (int)$car['speed_bonus'] ?>% (Special Edition)</span>
      <?php else: ?>
        <p class="bonus">Mobil Standar (Koleksi)</p>
      <?php endif; ?>
      <?php if ($owned): ?>
        <span class="badge">Dimiliki</span>
      <?php else: ?>
        <form method="post" action="shop.php">
          <input type="hidden" name="action" value="buy">
          <input type="hidden" name="car_id" value="<?= (int)$car['id'] ?>">
          <button class="btn btn-buy" type="submit">Buy</button>
        </form>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</section>
<script src="assets/js/sound.js"></script>
</body>
</html>
