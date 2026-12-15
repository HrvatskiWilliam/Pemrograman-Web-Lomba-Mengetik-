<?php
require_once 'config/db.php';
if (empty($_SESSION['user_id'])) { header('Location: auth.php'); exit; }
require_once 'includes/car_svg.php';

$userId = (int)$_SESSION['user_id'];

// users.created_at does not exist in this schema yet — fall back gracefully
$hasCreated = $conn->query("SHOW COLUMNS FROM users LIKE 'created_at'")->num_rows > 0;
$sql = 'SELECT u.id, u.nama, u.points, u.coin, u.active_car_id'
    . ($hasCreated ? ', u.created_at' : '')
    . ', c.name AS car_name, c.color_code AS car_color, c.image_path AS car_image, c.speed_bonus AS car_bonus
       FROM users u LEFT JOIN cars c ON c.id = u.active_car_id WHERE u.id = ? LIMIT 1';
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$user) { header('Location: auth.php'); exit; }

// Fallback active car: first car in the garage when none is selected
if (empty($user['car_name'])) {
    $stmt = $conn->prepare(
        'SELECT c.id, c.name, c.color_code, c.image_path, c.speed_bonus
         FROM user_cars uc JOIN cars c ON c.id = uc.car_id WHERE uc.user_id = ? ORDER BY c.price ASC, c.id ASC LIMIT 1'
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $fallbackCar = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($fallbackCar) {
        $user['active_car_id'] = (int)$fallbackCar['id'];
        $user['car_name'] = $fallbackCar['name'];
        $user['car_color'] = $fallbackCar['color_code'];
        $user['car_image'] = $fallbackCar['image_path'];
        $user['car_bonus'] = $fallbackCar['speed_bonus'];
    }
}

// Join date: users.created_at when available, else first recorded game
$joinedDate = '-';
if (!empty($user['created_at'])) {
    $joinedDate = date('d M Y', strtotime($user['created_at']));
} else {
    $stmt = $conn->prepare('SELECT MIN(created_at) AS first_at FROM scores WHERE user_id = ?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $firstRow = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!empty($firstRow['first_at'])) { $joinedDate = date('d M Y', strtotime($firstRow['first_at'])); }
}

// Owned cars vs total shop cars
$stmt = $conn->prepare('SELECT COUNT(*) AS n FROM user_cars WHERE user_id = ?');
$stmt->bind_param('i', $userId);
$stmt->execute();
$ownedCars = (int)$stmt->get_result()->fetch_assoc()['n'];
$stmt->close();
$totalCars = (int)$conn->query('SELECT COUNT(*) AS n FROM cars')->fetch_assoc()['n'];

// Personal statistics from scores
$stmt = $conn->prepare(
    'SELECT COUNT(*) AS total,
            COALESCE(SUM(is_win = 1), 0) AS wins,
            COALESCE(MAX(wpm), 0) AS best_wpm
     FROM scores WHERE user_id = ?'
);
$stmt->bind_param('i', $userId);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();
$totalMain = (int)$stats['total'];
$totalWin = (int)$stats['wins'];
$winRate = $totalMain > 0 ? round($totalWin / $totalMain * 100, 1) : 0;
$bestWpm = (int)$stats['best_wpm'];

function fastest_win($conn, $userId, $gameType) {
    $stmt = $conn->prepare('SELECT MIN(time_seconds) AS t FROM scores WHERE user_id = ? AND game_type = ? AND is_win = 1 AND time_seconds > 0');
    $stmt->bind_param('is', $userId, $gameType);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row['t'] !== null ? (float)$row['t'] : null;
}
$fastestWordsearch = fastest_win($conn, $userId, 'wordsearch');
$fastestQuiz = fastest_win($conn, $userId, 'quiz');

// Last 5 matches
$stmt = $conn->prepare(
    'SELECT game_type, difficulty, wpm, time_seconds, points_earned, is_win, created_at
     FROM scores WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 5'
);
$stmt->bind_param('i', $userId);
$stmt->execute();
$recent = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

function fmt_date_pub($s) { return $s ? date('d M Y H:i', strtotime($s)) : '-'; }
function game_label($row) {
    $type = $row['game_type'] ?? '';
    if (strpos($type, 'typing') === 0) return 'Balap Mengetik' . (!empty($row['difficulty']) && $row['difficulty'] !== 'normal' ? ' — ' . ucfirst($row['difficulty']) : '');
    if ($type === 'wordsearch') return 'Cari Kata' . (!empty($row['difficulty']) && $row['difficulty'] !== 'normal' ? ' — ' . ucfirst($row['difficulty']) : '');
    if ($type === 'quiz') return 'Wawasan Umum';
    return htmlspecialchars($type);
}

// Racer rank from total points
$points = (int)($user['points'] ?? 0);
$tiers = [[0, 'Rookie'], [500, 'Street Racer'], [1500, 'Drift King'], [3000, 'Nismo Legend']];
$tierIdx = 0;
foreach ($tiers as $i => $t) { if ($points >= $t[0]) $tierIdx = $i; }
$rankName = $tiers[$tierIdx][1];
if ($tierIdx < count($tiers) - 1) {
    $nextThreshold = $tiers[$tierIdx + 1][0];
    $nextRankName = $tiers[$tierIdx + 1][1];
    $progressPct = (int)floor(($points - $tiers[$tierIdx][0]) / ($nextThreshold - $tiers[$tierIdx][0]) * 100);
    $progressText = ($nextThreshold - $points) . ' Poin lagi menuju ' . $nextRankName;
} else {
    $progressPct = 100;
    $progressText = 'Pangkat tertinggi tercapai!';
}
$licenseNo = 'BLP2-' . str_pad((string)(int)$user['id'], 4, '0', STR_PAD_LEFT);

$coin = (int)($_SESSION['coin'] ?? $user['coin'] ?? 200);
$nama = $_SESSION['nama'] ?? $user['nama'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Profil Pembalap — Balap²</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
  .nav-coin{background:linear-gradient(135deg,#ff1e27,#b3000c);color:#fff;padding:6px 14px;border-radius:999px;font-weight:900;}
  .profile-wrap{max-width:920px;margin:0 auto;padding:24px 20px 44px;}
  .profile-wrap h1{color:var(--orange);font-style:italic;margin:6px 0 14px;}
  .license-card{
    position:relative;
    overflow:hidden;
    background:linear-gradient(135deg,rgba(24,10,14,.92),rgba(18,20,28,.88) 55%,rgba(40,8,12,.9));
    backdrop-filter:blur(6px);
    -webkit-backdrop-filter:blur(6px);
    border:2px solid #ff1e27;
    border-radius:18px;
    box-shadow:0 18px 44px rgba(0,0,0,.55),0 0 26px rgba(255,30,39,.35),inset 0 0 40px rgba(255,30,39,.08);
    padding:22px 24px;
    margin-bottom:20px;
    transition:transform .3s cubic-bezier(.22,1,.36,1),box-shadow .3s cubic-bezier(.22,1,.36,1);
  }
  .license-card::before{
    content:"";
    position:absolute;
    inset:0;
    background:linear-gradient(105deg,transparent 35%,rgba(255,255,255,.14) 50%,transparent 65%);
    transform:translateX(-130%);
    transition:transform .7s cubic-bezier(.22,1,.36,1);
    pointer-events:none;
  }
  .license-card:hover{
    transform:translateY(-3px);
    box-shadow:0 24px 54px rgba(0,0,0,.6),0 0 38px rgba(255,30,39,.55),inset 0 0 40px rgba(255,30,39,.12);
  }
  .license-card:hover::before{transform:translateX(130%);}
  .license-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;border-bottom:1px solid rgba(255,30,39,.45);padding-bottom:12px;}
  .license-title{font-weight:900;font-style:italic;font-size:20px;letter-spacing:1px;color:#fff;}
  .license-title .lg-red{color:#ff2a32;}
  .license-no{font-family:monospace;font-weight:700;color:#ffb3b3;background:rgba(255,30,39,.14);border:1px solid rgba(255,30,39,.5);border-radius:999px;padding:5px 14px;font-size:13px;}
  .license-body{display:flex;gap:24px;flex-wrap:wrap;align-items:center;margin-top:16px;}
  .license-info{flex:1;min-width:240px;}
  .license-info .driver-name{font-size:32px;font-weight:900;font-style:italic;color:#fff;line-height:1.1;}
  .rank-badge{display:inline-block;margin-top:8px;background:linear-gradient(135deg,#ff1e27,#b3000c);color:#fff;font-weight:900;font-style:italic;padding:6px 18px;border-radius:999px;box-shadow:0 0 16px rgba(255,30,39,.55);}
  .license-meta{margin-top:14px;color:#cfe3f5;font-size:14px;line-height:1.7;}
  .license-meta b{color:#fff;}
  .license-car{text-align:center;min-width:200px;}
  .license-car .car-img{max-height:110px !important;}
  .license-car .car-name{font-weight:900;color:#fff;margin-top:6px;}
  .license-car .car-note{color:#9fb4c8;font-size:12px;}
  .rank-progress{margin-top:18px;}
  .rank-progress .rp-head{display:flex;justify-content:space-between;font-size:13px;color:#ffb3b3;font-weight:700;margin-bottom:6px;}
  .progress-bar{height:12px;border-radius:999px;background:rgba(255,255,255,.12);border:1px solid rgba(255,30,39,.5);overflow:hidden;}
  .progress-fill{height:100%;background:linear-gradient(90deg,#ff1e27,#ff3b44,#ffb3b3);box-shadow:0 0 12px rgba(255,30,39,.7);transition:width .6s cubic-bezier(.22,1,.36,1);}
  .stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-bottom:20px;}
  .stat-card{background:rgba(18,20,28,.85);backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px);border:2px solid var(--blue);border-radius:12px;padding:16px 12px;text-align:center;}
  .stat-card span{display:block;color:#9fb4c8;font-size:12px;letter-spacing:1px;}
  .stat-card b{display:block;color:var(--orange);font-size:24px;margin-top:4px;}
  .stat-card small{color:#9fb4c8;}
  table.history{width:100%;border-collapse:collapse;}
  table.history th,table.history td{border:1px solid #2a3441;padding:9px 12px;text-align:left;font-size:14px;}
  table.history th{color:var(--orange);}
  .win-tag{color:#2ecc71;font-weight:900;}
  .lose-tag{color:#ff6b6b;font-weight:900;}
  .section-title{color:#fff;font-style:italic;margin:0 0 12px;}
</style>
</head>
<body>
<?php include 'includes/bg_video.php'; ?>
<nav class="navbar">
  <div>
    <span class="brand">Balap<sup>2</sup></span>
    <a href="home.php">Game</a><a href="shop.php">Toko</a><a href="garage.php">Garasi</a><a href="about.php">About</a><a href="leaderboard.php">Leaderboard</a><a href="profile.php">Profil</a><?php if (($_SESSION['role'] ?? '') === 'admin'): ?><a href="admin_cars.php">Tambah Mobil</a><?php endif; ?>
  </div>
  <div><button type="button" class="sound-toggle" data-sound-toggle aria-label="Suara">🔊</button><span class="nav-coin">🪙 <?= $coin ?> Coin — <?= htmlspecialchars($nama) ?></span><a class="logout-btn" href="logout.php">Logout</a></div>
</nav>

<main class="profile-wrap">
  <h1>Profil Pembalap</h1>

  <section class="license-card" aria-label="Kartu lisensi pembalap">
    <div class="license-head">
      <div class="license-title">BALAP<span class="lg-red">²</span> OFFICIAL RACER LICENSE</div>
      <div class="license-no"><?= htmlspecialchars($licenseNo) ?></div>
    </div>
    <div class="license-body">
      <div class="license-info">
        <div class="driver-name"><?= htmlspecialchars($user['nama']) ?></div>
        <span class="rank-badge">🏆 <?= htmlspecialchars($rankName) ?></span>
        <div class="license-meta">
          <div>Member sejak: <b><?= htmlspecialchars($joinedDate) ?></b></div>
          <div>Login ID: <b>#<?= (int)$user['id'] ?></b></div>
          <div>Total Poin: <b><?= $points ?> Poin</b></div>
          <div>Coin: <b>🪙 <?= (int)($user['coin'] ?? 0) ?></b></div>
        </div>
      </div>
      <div class="license-car">
        <?php if (!empty($user['car_name'])): ?>
          <?= render_car_svg((int)$user['active_car_id'], $user['car_color'] ?? '#888888', $user['car_name'], ['width' => 200, 'image_path' => $user['car_image'] ?? null]) ?>
          <div class="car-name"><?= htmlspecialchars($user['car_name']) ?></div>
          <div class="car-note">Mobil Aktif · Speed Bonus +<?= (int)($user['car_bonus'] ?? 0) ?>% · Koleksi <?= $ownedCars ?>/<?= $totalCars ?></div>
        <?php else: ?>
          <div class="car-note">Belum ada mobil. Kunjungi <a href="shop.php" style="color:var(--orange)">Toko</a>.</div>
        <?php endif; ?>
      </div>
    </div>
    <div class="rank-progress">
      <div class="rp-head"><span><?= htmlspecialchars($rankName) ?> — <?= $points ?> Poin</span><span><?= htmlspecialchars($progressText) ?></span></div>
      <div class="progress-bar"><div class="progress-fill" style="width:<?= $progressPct ?>%"></div></div>
    </div>
  </section>

  <h2 class="section-title">Statistik Pribadi</h2>
  <section class="stats-grid">
    <div class="stat-card"><span>Total Main</span><b><?= $totalMain ?></b></div>
    <div class="stat-card"><span>Total Menang</span><b><?= $totalWin ?></b></div>
    <div class="stat-card"><span>Win Rate</span><b><?= rtrim(rtrim(number_format($winRate, 1), '0'), '.') ?>%</b></div>
    <div class="stat-card"><span>Rekor WPM</span><b><?= $bestWpm ?></b><small> WPM</small></div>
    <div class="stat-card"><span>Tercepat Cari Kata</span><b><?= $fastestWordsearch !== null ? number_format($fastestWordsearch, 1) . 's' : '-' ?></b></div>
    <div class="stat-card"><span>Tercepat Kuis</span><b><?= $fastestQuiz !== null ? number_format($fastestQuiz, 1) . 's' : '-' ?></b></div>
    <div class="stat-card"><span>Mobil Dimiliki</span><b><?= $ownedCars ?>/<?= $totalCars ?></b></div>
    <div class="stat-card"><span>Total Poin</span><b><?= $points ?></b></div>
  </section>

  <h2 class="section-title">5 Pertandingan Terakhir</h2>
  <section class="card">
    <?php if (!$recent): ?>
      <p style="color:#9fb4c8;margin:0;">Belum ada pertandingan. Ayo main di <a href="home.php" style="color:var(--orange)">arena</a>!</p>
    <?php else: ?>
      <table class="history">
        <tr><th>Game</th><th>Hasil</th><th>Skor</th><th>Poin</th><th>Tanggal</th></tr>
        <?php foreach ($recent as $row): ?>
          <tr>
            <td><?= game_label($row) ?></td>
            <td><?= !empty($row['is_win']) ? '<span class="win-tag">Menang</span>' : '<span class="lose-tag">Kalah</span>' ?></td>
            <td>
              <?php if (strpos($row['game_type'], 'typing') === 0): ?><?= (int)$row['wpm'] ?> WPM
              <?php elseif ($row['game_type'] === 'wordsearch'): ?><?= $row['time_seconds'] ? number_format((float)$row['time_seconds'], 1) . 's' : '-' ?>
              <?php elseif ($row['game_type'] === 'quiz'): ?>+<?= (int)$row['points_earned'] ?> Poin
              <?php else: ?>-<?php endif; ?>
            </td>
            <td>+<?= (int)$row['points_earned'] ?></td>
            <td><?= fmt_date_pub($row['created_at'] ?? null) ?></td>
          </tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>
  </section>
</main>
<script src="assets/js/sound.js"></script>
<script>
  var licenseCard = document.querySelector('.license-card');
  if (licenseCard) {
    licenseCard.addEventListener('mouseenter', function () {
      if (window.BalapSound) BalapSound.playClick();
    });
  }
</script>
</body>
</html>
