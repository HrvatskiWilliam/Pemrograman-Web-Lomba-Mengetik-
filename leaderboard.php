<?php
require_once 'config/db.php';
require_once 'includes/car_svg.php';

$currentUserId = (int)($_SESSION['user_id'] ?? 0);
$coin = (int)($_SESSION['coin'] ?? 200);
$nama = $_SESSION['nama'] ?? 'Guest';

function rank_label($rank) {
    $medals = [1 => '🥇 #1', 2 => '🥈 #2', 3 => '🥉 #3'];
    return $medals[$rank] ?? ('#' . $rank);
}
function fmt_date($s) {
    return $s ? date('d M Y H:i', strtotime($s)) : '-';
}
function is_me($userId, $currentUserId) {
    return $currentUserId > 0 && (int)$userId === $currentUserId;
}

// Tab 1: Top Poin (total points)
$topPoints = $conn->query(
    "SELECT u.id, u.nama, u.points, u.active_car_id, c.name AS car_name, c.color_code AS car_color, c.image_path AS car_image
     FROM users u LEFT JOIN cars c ON c.id = u.active_car_id
     ORDER BY u.points DESC, u.nama ASC LIMIT 20"
)->fetch_all(MYSQLI_ASSOC);

// Tab 2: Balap Mengetik — best (MAX) WPM per user per level, deduped in PHP
function typing_board($conn, $level) {
    $stmt = $conn->prepare(
        "SELECT s.user_id, u.nama, s.wpm, s.created_at
         FROM scores s JOIN users u ON u.id = s.user_id
         WHERE s.game_type LIKE 'typing%' AND s.difficulty = ? AND s.wpm > 0
         ORDER BY s.wpm DESC, s.created_at ASC"
    );
    $stmt->bind_param('s', $level);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    $seen = []; $out = [];
    foreach ($rows as $r) {
        if (isset($seen[$r['user_id']])) continue;
        $seen[$r['user_id']] = true;
        $out[] = $r;
        if (count($out) >= 20) break;
    }
    return $out;
}

// Tab 3: Cari Kata — fastest winning time (MIN) per user per level, deduped in PHP
function wordsearch_board($conn, $level) {
    $stmt = $conn->prepare(
        "SELECT s.user_id, u.nama, s.time_seconds, s.created_at
         FROM scores s JOIN users u ON u.id = s.user_id
         WHERE s.game_type = 'wordsearch' AND s.difficulty = ? AND s.is_win = 1 AND s.time_seconds > 0
         ORDER BY s.time_seconds ASC, s.created_at ASC"
    );
    $stmt->bind_param('s', $level);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    $seen = []; $out = [];
    foreach ($rows as $r) {
        if (isset($seen[$r['user_id']])) continue;
        $seen[$r['user_id']] = true;
        $out[] = $r;
        if (count($out) >= 20) break;
    }
    return $out;
}

// Tab 4: Wawasan Umum — highest points earned, fastest time
$quizBoard = $conn->query(
    "SELECT s.user_id, u.nama, MAX(s.points_earned) AS max_points, MIN(s.time_seconds) AS min_time, MAX(s.created_at) AS last_date
     FROM scores s JOIN users u ON u.id = s.user_id
     WHERE s.game_type = 'quiz'
     GROUP BY s.user_id, u.nama
     HAVING max_points > 0
     ORDER BY max_points DESC, min_time ASC
     LIMIT 20"
)->fetch_all(MYSQLI_ASSOC);

$levels = ['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'];
$typingBoards = [];
$wordsearchBoards = [];
foreach ($levels as $lv => $label) {
    $typingBoards[$lv] = typing_board($conn, $lv);
    $wordsearchBoards[$lv] = wordsearch_board($conn, $lv);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Leaderboard — Balap²</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
  .nav-coin{background:linear-gradient(135deg,#ff1e27,#b3000c);color:#fff;padding:6px 14px;border-radius:999px;font-weight:900;}
  .lb-wrap{max-width:920px;margin:0 auto;padding:24px 20px 44px;}
  .lb-wrap h1{color:var(--orange);font-style:italic;margin:6px 0 14px;}
  .tab-row{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;}
  .tab-btn{padding:10px 18px;border-radius:999px;border:2px solid var(--blue);background:rgba(20,22,30,.85);color:#fafafa;font-weight:900;font-style:italic;cursor:pointer;}
  .tab-btn.active{background:linear-gradient(135deg,#ff1e27,#b3000c);border-color:#ff1e27;color:#fff;box-shadow:0 0 14px rgba(255,30,39,.45);}
  .lvl-row{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 12px;}
  .lvl-btn{padding:7px 16px;border-radius:999px;border:2px solid var(--blue);background:rgba(20,22,30,.85);color:#fafafa;font-weight:800;cursor:pointer;font-size:13px;}
  .lvl-btn.active{background:linear-gradient(135deg,#ff1e27,#b3000c);border-color:#ff1e27;color:#fff;}
  .tab-panel{display:none;}
  .tab-panel.active{display:block;}
  .lvl-panel{display:none;}
  .lvl-panel.active{display:block;}
  table.lb{width:100%;border-collapse:collapse;}
  table.lb th,table.lb td{border:1px solid #2a3441;padding:10px 12px;text-align:left;}
  table.lb th{color:var(--orange);}
  table.lb tr.me{background:rgba(255,30,39,.18);font-weight:900;}
  table.lb td.car-cell{width:120px;}
  table.lb .car-img{max-height:44px !important;}
  .empty-note{color:#9fb4c8;text-align:center;padding:14px;}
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

<main class="lb-wrap">
  <h1>🏆 Leaderboard</h1>

  <div class="tab-row" role="tablist">
    <button type="button" class="tab-btn active" data-tab="tab-points" onclick="showTab('tab-points',this)">Top Poin</button>
    <button type="button" class="tab-btn" data-tab="tab-typing" onclick="showTab('tab-typing',this)">Balap Mengetik</button>
    <button type="button" class="tab-btn" data-tab="tab-wordsearch" onclick="showTab('tab-wordsearch',this)">Cari Kata</button>
    <button type="button" class="tab-btn" data-tab="tab-quiz" onclick="showTab('tab-quiz',this)">Wawasan Umum</button>
  </div>

  <!-- Tab 1: Top Poin -->
  <section class="card tab-panel active" id="tab-points">
    <table class="lb">
      <tr><th>Rank</th><th>Nama</th><th>Mobil Aktif</th><th>Total Poin</th></tr>
      <?php if (!$topPoints): ?>
        <tr><td colspan="4" class="empty-note">Belum ada data pemain.</td></tr>
      <?php else: $rank = 0; foreach ($topPoints as $row): $rank++; ?>
        <tr<?= is_me($row['id'], $currentUserId) ? ' class="me"' : '' ?>>
          <td><?= rank_label($rank) ?></td>
          <td><?= htmlspecialchars($row['nama']) ?><?= is_me($row['id'], $currentUserId) ? ' (Kamu)' : '' ?></td>
          <td class="car-cell">
            <?php if (!empty($row['car_name'])): ?>
              <?= render_car_svg((int)$row['active_car_id'], $row['car_color'] ?? '#888888', $row['car_name'], ['width' => 100, 'image_path' => $row['car_image'] ?? null]) ?>
              <div><?= htmlspecialchars($row['car_name']) ?></div>
            <?php else: ?>-<?php endif; ?>
          </td>
          <td><?= (int)$row['points'] ?> Poin</td>
        </tr>
      <?php endforeach; endif; ?>
    </table>
  </section>

  <!-- Tab 2: Balap Mengetik -->
  <section class="card tab-panel" id="tab-typing">
    <div class="lvl-row">
      <?php $first = true; foreach ($levels as $lv => $label): ?>
        <button type="button" class="lvl-btn<?= $first ? ' active' : '' ?>" data-group="typing" data-level="<?= $lv ?>" onclick="showLevel('typing','<?= $lv ?>',this)"><?= $label ?></button>
        <?php $first = false; endforeach; ?>
    </div>
    <?php $first = true; foreach ($levels as $lv => $label): ?>
      <div class="lvl-panel<?= $first ? ' active' : '' ?>" data-group="typing" data-level="<?= $lv ?>">
        <table class="lb">
          <tr><th>Rank</th><th>Nama</th><th>WPM Terbaik</th><th>Tanggal</th></tr>
          <?php if (!$typingBoards[$lv]): ?>
            <tr><td colspan="4" class="empty-note">Belum ada data untuk level <?= $label ?>.</td></tr>
          <?php else: $rank = 0; foreach ($typingBoards[$lv] as $row): $rank++; ?>
            <tr<?= is_me($row['user_id'], $currentUserId) ? ' class="me"' : '' ?>>
              <td><?= rank_label($rank) ?></td>
              <td><?= htmlspecialchars($row['nama']) ?><?= is_me($row['user_id'], $currentUserId) ? ' (Kamu)' : '' ?></td>
              <td><?= (int)$row['wpm'] ?> WPM</td>
              <td><?= fmt_date($row['created_at']) ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </table>
      </div>
      <?php $first = false; endforeach; ?>
  </section>

  <!-- Tab 3: Cari Kata -->
  <section class="card tab-panel" id="tab-wordsearch">
    <div class="lvl-row">
      <?php $first = true; foreach ($levels as $lv => $label): ?>
        <button type="button" class="lvl-btn<?= $first ? ' active' : '' ?>" data-group="wordsearch" data-level="<?= $lv ?>" onclick="showLevel('wordsearch','<?= $lv ?>',this)"><?= $label ?></button>
        <?php $first = false; endforeach; ?>
    </div>
    <?php $first = true; foreach ($levels as $lv => $label): ?>
      <div class="lvl-panel<?= $first ? ' active' : '' ?>" data-group="wordsearch" data-level="<?= $lv ?>">
        <table class="lb">
          <tr><th>Rank</th><th>Nama</th><th>Waktu Tercepat (Menang)</th><th>Tanggal</th></tr>
          <?php if (!$wordsearchBoards[$lv]): ?>
            <tr><td colspan="4" class="empty-note">Belum ada data untuk level <?= $label ?>.</td></tr>
          <?php else: $rank = 0; foreach ($wordsearchBoards[$lv] as $row): $rank++; ?>
            <tr<?= is_me($row['user_id'], $currentUserId) ? ' class="me"' : '' ?>>
              <td><?= rank_label($rank) ?></td>
              <td><?= htmlspecialchars($row['nama']) ?><?= is_me($row['user_id'], $currentUserId) ? ' (Kamu)' : '' ?></td>
              <td><?= number_format((float)$row['time_seconds'], 1) ?>s</td>
              <td><?= fmt_date($row['created_at']) ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </table>
      </div>
      <?php $first = false; endforeach; ?>
  </section>

  <!-- Tab 4: Wawasan Umum -->
  <section class="card tab-panel" id="tab-quiz">
    <table class="lb">
      <tr><th>Rank</th><th>Nama</th><th>Poin Tertinggi</th><th>Waktu Tercepat</th><th>Tanggal</th></tr>
      <?php if (!$quizBoard): ?>
        <tr><td colspan="5" class="empty-note">Belum ada data kuis.</td></tr>
      <?php else: $rank = 0; foreach ($quizBoard as $row): $rank++; ?>
        <tr<?= is_me($row['user_id'], $currentUserId) ? ' class="me"' : '' ?>>
          <td><?= rank_label($rank) ?></td>
          <td><?= htmlspecialchars($row['nama']) ?><?= is_me($row['user_id'], $currentUserId) ? ' (Kamu)' : '' ?></td>
          <td><?= (int)$row['max_points'] ?> Poin</td>
          <td><?= $row['min_time'] !== null ? number_format((float)$row['min_time'], 1) . 's' : '-' ?></td>
          <td><?= fmt_date($row['last_date']) ?></td>
        </tr>
      <?php endforeach; endif; ?>
    </table>
  </section>
</main>

<script>
function showTab(id, btn) {
  document.querySelectorAll('.tab-panel').forEach(function (p) { p.classList.toggle('active', p.id === id); });
  document.querySelectorAll('.tab-btn').forEach(function (b) { b.classList.toggle('active', b === btn); });
}
function showLevel(group, level, btn) {
  document.querySelectorAll('.lvl-panel[data-group="' + group + '"]').forEach(function (p) {
    p.classList.toggle('active', p.dataset.level === level);
  });
  document.querySelectorAll('.lvl-btn[data-group="' + group + '"]').forEach(function (b) {
    b.classList.toggle('active', b === btn);
  });
}
</script>
<script src="assets/js/sound.js"></script>
</body>
</html>
