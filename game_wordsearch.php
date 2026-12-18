<?php
require_once 'config/db.php';
if (empty($_SESSION['nama']) && empty($_SESSION['user_id']) && empty($_SESSION['is_guest'])) {
    header('Location: auth.php'); exit;
}
$level = $_GET['level'] ?? 'easy';
if (!in_array($level, ['easy', 'medium', 'hard'], true)) { $level = 'easy'; }
// Difficulty only tunes how fast the AI finds words; word bank and 10x10 grid stay identical.
$aiIntervalMs = ['easy' => [15000, 20000], 'medium' => [9000, 13000], 'hard' => [5000, 8000]];
$aiIntervalText = ['easy' => '15–20 detik', 'medium' => '9–13 detik', 'hard' => '5–8 detik'];
$aiLabels = ['easy' => 'Santai', 'medium' => 'Cepat', 'hard' => 'Agresif'];
$winRewards = ['easy' => 60, 'medium' => 80, 'hard' => 120];
$aiBadgeText = 'Lawan AI: ' . ucfirst($level) . ' (' . $aiLabels[$level] . ')';

$activeCarId = (int)($_SESSION['active_car_id'] ?? 1);
$carColor = '#ff0000'; $speedBonus = 0; $carName = 'Mobil Kamu'; $carImagePath = null;
$stmt = $conn->prepare('SELECT name, color_code, speed_bonus, image_path FROM cars WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $activeCarId);
$stmt->execute();
$carRow = $stmt->get_result()->fetch_assoc();
$stmt->close();
if ($carRow) {
    $carColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string)$carRow['color_code']) ? $carRow['color_code'] : '#ff0000';
    $carName = $carRow['name'];
    $speedBonus = (int)$carRow['speed_bonus'];
    $carImagePath = $carRow['image_path'] ?? null;
}
// Opponent AI car: one of the GT-R cars from the database
$aiCarId = 6; $aiCarColor = '#2f353c'; $aiCarName = 'Lawan AI'; $aiImagePath = 'assets/img/car_6.png';
$aiStmt = $conn->prepare("SELECT id, name, color_code, image_path FROM cars WHERE name LIKE '%GT-R%' ORDER BY id DESC LIMIT 1");
if ($aiStmt) {
    $aiStmt->execute();
    $aiRow = $aiStmt->get_result()->fetch_assoc();
    $aiStmt->close();
    if ($aiRow) {
        $aiCarId = (int)$aiRow['id'];
        $aiCarColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string)$aiRow['color_code']) ? $aiRow['color_code'] : '#2f353c';
        $aiCarName = $aiRow['name'];
        $aiImagePath = $aiRow['image_path'] ?? $aiImagePath;
    }
}
require_once 'includes/car_svg.php';
$coin = (int)($_SESSION['coin'] ?? 200);
$nama = $_SESSION['nama'] ?? 'Guest';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cari Kata — Balap²</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
  .nav-coin{background:linear-gradient(135deg,#ff1e27,#b3000c);color:#fff;padding:6px 14px;border-radius:999px;font-weight:900;}
  .btn{display:inline-block;padding:12px 30px;border:none;border-radius:999px;background:linear-gradient(135deg,#ff1e27,#b3000c);color:#fff;font-weight:900;font-style:italic;cursor:pointer;}
  .btn:disabled{opacity:.6;cursor:not-allowed;}
  .game-wrap{max-width:900px;margin:0 auto;padding:22px 20px 40px;}
  .hud{display:flex;gap:12px;flex-wrap:wrap;margin:14px 0;}
  .hud .stat{flex:1;min-width:140px;background:var(--card);border:2px solid var(--blue);border-radius:10px;padding:10px 14px;text-align:center;}
  .hud .stat b{display:block;color:var(--orange);font-size:22px;}
  .lane{position:relative;height:64px;border-bottom:4px dashed #fafafa;margin:10px 0;}
  .lane .lane-label{position:absolute;left:4px;top:2px;font-size:12px;color:#9fb4c8;letter-spacing:2px;z-index:3;}
  .ai-status{min-height:20px;color:#ffb3b3;font-weight:700;margin:6px 0;font-size:14px;}
  .ai-badge{display:inline-block;margin-left:8px;background:linear-gradient(135deg,#ff1e27,#b3000c);color:#fff;font-size:11px;padding:2px 8px;border-radius:999px;letter-spacing:0;vertical-align:middle;}
  .car-holder{position:absolute;bottom:4px;left:0;transition:left .3s ease;}
  .finish{position:absolute;right:0;top:0;bottom:0;width:14px;background:repeating-conic-gradient(#fafafa 0% 25%, #111 0% 50%) 0 0/14px 14px;border-left:2px solid #fafafa;}
  .ws-layout{display:flex;gap:22px;flex-wrap:wrap;align-items:flex-start;}
  #grid{display:grid;grid-template-columns:repeat(10,44px);gap:12px;padding:6px;user-select:none;touch-action:none;}
  .cell{width:44px;height:44px;display:flex;align-items:center;justify-content:center;background:#1f2833;border:2px solid var(--blue);border-radius:10px;font-weight:900;font-size:18px;color:#fafafa;cursor:pointer;}
  .cell.selected{background:var(--orange);color:#111;border-color:var(--orange);}
  .cell.found{background:linear-gradient(135deg,#ff1e27,#b3000c);border-color:var(--orange);color:#fff;}
  #wordList{list-style:none;padding:0;margin:0;min-width:160px;}
  #wordList li{background:var(--card);border:2px solid var(--blue);border-radius:8px;padding:10px 14px;margin-bottom:8px;font-weight:900;letter-spacing:2px;}
  #wordList li.done{border-color:#2ecc71;color:#2ecc71;text-decoration:line-through;}
  .hint{color:#9fb4c8;font-size:14px;}
  .result-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:16px 0;text-align:left;}
  .result-grid div{background:#0b0c10;border:2px solid var(--blue);border-radius:8px;padding:10px;}
  .result-grid span{display:block;color:#9fb4c8;font-size:12px;letter-spacing:1px;}
  .result-grid b{color:var(--orange);font-size:20px;}
  @media (max-width:560px){ #grid{grid-template-columns:repeat(10,30px);gap:7px;} .cell{width:30px;height:30px;font-size:13px;} }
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

<main class="game-wrap">
  <h1 style="color:var(--orange);font-style:italic;margin-top:6px;">Cari Kata — <?= ucfirst($level) ?></h1>
  <p style="margin:4px 0 0;"><span class="ai-badge" style="margin:0;font-size:13px;"><?= htmlspecialchars($aiBadgeText) ?></span></p>
  <p class="hint">Klik dan geser (drag) melewati huruf untuk menemukan 5 kata. Setiap kata yang ditemukan memajukan mobilmu 20% menuju garis finish, menyalakan api NOS, dan mendahului Lawan AI yang menemukan 1 kata setiap <?= htmlspecialchars($aiIntervalText[$level]) ?>. Siapa yang mencapai 5 kata lebih dulu memenangi duel!</p>

  <div class="track" style="height:auto;padding:6px 0 0;">
    <div class="lane">
      <span class="lane-label">KAMU</span>
      <div class="car-holder" id="playerCar" style="left:0;">
        <?= render_car_svg($activeCarId, $carColor, $carName, ['width' => 150, 'height' => 54, 'id' => 'playerSvg', 'flame' => true, 'image_path' => $carImagePath]) ?>
      </div>
      <div class="finish"></div>
    </div>
    <div class="lane">
      <span class="lane-label">AI</span>
      <div class="car-holder" id="aiCar" style="left:0;">
        <?= render_car_svg($aiCarId, $aiCarColor, $aiCarName, ['width' => 150, 'height' => 54, 'id' => 'aiSvg', 'flame' => true, 'image_path' => $aiImagePath]) ?>
      </div>
      <div class="finish"></div>
    </div>
  </div>

  <p class="ai-status" id="aiStatus" aria-live="polite"></p>

  <div class="hud">
    <div class="stat"><span>Timer</span><b id="timer">0.0s</b></div>
    <div class="stat"><span>Kata Ditemukan</span><b id="foundCount">0 / 5</b></div>
    <div class="stat"><span>Kata AI</span><b id="aiFoundCount">0 / 5</b></div>
    <div class="stat"><span>Bonus Mobil</span><b>+<?= $speedBonus ?>%</b></div>
  </div>

  <div class="ws-layout">
    <div id="grid" aria-label="Papan cari kata"></div>
    <ul id="wordList"></ul>
  </div>
</main>

<div class="modal" id="resultModal">
  <div class="modal-content" style="text-align:center;min-width:min(420px,90vw);">
    <h2 style="color:var(--orange);font-style:italic;margin-top:0;">Hasil Balapan</h2>
    <p id="placedText" style="font-size:20px;font-weight:900;margin:6px 0;"></p>
    <div class="result-grid">
      <div><span>Time</span><b id="resTime">-</b></div>
      <div><span>Speed</span><b id="resSpeed">-</b></div>
    </div>
    <p style="font-size:20px;">Coin: <b id="resCoin" style="color:var(--orange);">+0</b></p>
    <p style="font-size:20px;">Poin: <b id="resPoints" style="color:var(--orange);">+0 Poin</b></p>
    <?php if (!empty($_SESSION['is_guest'])): ?><p style="font-size:13px;color:#9fb4c8;">Poin hanya tercatat di Leaderboard untuk akun terdaftar. Daftar akun untuk menyimpan poinmu!</p><?php endif; ?>
    <button class="btn btn-victory" id="claimBtn" type="button">Klaim</button>
  </div>
</div>

<script>
var WORD_BANK = ['SKYLINE','TURBO','NITROUS','PISTON','KNALPOT','SPOILER','KOPLING','SIRKUIT','CHASSIS','RADIATOR','DRIFT','GARASI','KARBON','KALIPER','BENSIN','MESIN','BAN','VELG','REM','BUSI','GIGI','OLI','AKI','LAMPU','KACA','SPION','BUMPER','FENDER','SAYAP','BALAP','JUARA','FINISH','START','GAS','KECEPATAN','MONSTER','LEGENDA','NISMO','VSPEC','TOKIO','SILINDER','TRANSMISI','SUSPENSI','SETIR','KEMUDI','PEDAL'];
// Pick 5 random words; never repeat a previous round's word set (history in sessionStorage)
function pickWords() {
  var historyKey = 'wordsearchUsedSets';
  var history = [];
  try { history = JSON.parse(sessionStorage.getItem(historyKey) || '[]'); } catch (e) { history = []; }
  if (!Array.isArray(history)) history = [];
  var picked = null, tries = 0;
  while (!picked && tries < 500) {
    tries++;
    var pool = WORD_BANK.slice();
    var five = [];
    while (five.length < 5) {
      var idx = Math.floor(Math.random() * pool.length);
      five.push(pool.splice(idx, 1)[0]);
    }
    var setKey = five.slice().sort().join(',');
    if (history.indexOf(setKey) === -1) picked = five;
  }
  if (!picked) { history = []; picked = WORD_BANK.slice(0, 5); }
  history.push(picked.slice().sort().join(','));
  try { sessionStorage.setItem(historyKey, JSON.stringify(history)); } catch (e) {}
  return picked;
}
var WORDS = pickWords();
var SIZE = 10;
var AI_INTERVAL_MIN = <?= (int)$aiIntervalMs[$level][0] ?>;
var AI_INTERVAL_MAX = <?= (int)$aiIntervalMs[$level][1] ?>;
var WIN_REWARD = <?= (int)$winRewards[$level] ?>;
var LEVEL = <?= json_encode($level) ?>;
var SPEED_BONUS = <?= (int)$speedBonus ?>;
var grid = [], foundWords = {}, aiFoundWords = {}, aiCount = 0, aiTimer = null, selecting = false, selection = [];
var startTime = Date.now(), finished = false, claimed = false;
var finalTime = 0, finalSpeed = 0, rewardCoin = 0, pointsEarned = 0, isWin = 0;

(function buildGrid() {
  var g = [];
  for (var r = 0; r < SIZE; r++) { g.push(new Array(SIZE).fill('')); }
  var dirs = [[0,1],[1,0],[1,1],[0,-1],[-1,0],[-1,-1]];
  WORDS.forEach(function (word) {
    var placed = false, tries = 0;
    while (!placed && tries < 300) {
      tries++;
      var dir = dirs[Math.floor(Math.random() * dirs.length)];
      var row = Math.floor(Math.random() * SIZE);
      var col = Math.floor(Math.random() * SIZE);
      var endR = row + dir[0] * (word.length - 1);
      var endC = col + dir[1] * (word.length - 1);
      if (endR < 0 || endR >= SIZE || endC < 0 || endC >= SIZE) continue;
      var ok = true;
      for (var i = 0; i < word.length; i++) {
        var cell = g[row + dir[0]*i][col + dir[1]*i];
        if (cell !== '' && cell !== word[i]) { ok = false; break; }
      }
      if (!ok) continue;
      for (var j = 0; j < word.length; j++) { g[row + dir[0]*j][col + dir[1]*j] = word[j]; }
      placed = true;
    }
  });
  var letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
  for (var r = 0; r < SIZE; r++) for (var c = 0; c < SIZE; c++) {
    if (g[r][c] === '') g[r][c] = letters[Math.floor(Math.random() * letters.length)];
  }
  grid = g;
})();

var gridEl = document.getElementById('grid');
var cellEls = [];
for (var r = 0; r < SIZE; r++) {
  cellEls.push([]);
  for (var c = 0; c < SIZE; c++) {
    var d = document.createElement('div');
    d.className = 'cell';
    d.textContent = grid[r][c];
    d.dataset.row = r; d.dataset.col = c;
    d.addEventListener('pointerdown', function (e) { e.preventDefault(); startSelect(this); });
    d.addEventListener('pointerenter', function () { if (selecting) addToSelection(this); });
    gridEl.appendChild(d);
    cellEls[r].push(d);
  }
}
window.addEventListener('pointerup', function () { if (selecting) evaluateSelection(); });

var wordListEl = document.getElementById('wordList');
WORDS.forEach(function (w) {
  var li = document.createElement('li');
  li.id = 'word-' + w; li.textContent = w;
  wordListEl.appendChild(li);
});

function startSelect(el) {
  if (finished) return;
  selecting = true; selection = [];
  clearSelected();
  addToSelection(el);
}
function addToSelection(el) {
  var r = +el.dataset.row, c = +el.dataset.col;
  if (!selection.some(function (s) { return s.r === r && s.c === c; })) {
    selection.push({ r: r, c: c });
    el.classList.add('selected');
  }
}
function clearSelected() {
  selection = [];
  document.querySelectorAll('.cell.selected').forEach(function (el) { el.classList.remove('selected'); });
}
function evaluateSelection() {
  selecting = false;
  if (finished) { clearSelected(); return; }
  var text = selection.map(function (s) { return grid[s.r][s.c]; }).join('');
  var rev = text.split('').reverse().join('');
  var match = WORDS.find(function (w) { return !foundWords[w] && (text === w || rev === w); });
  if (match) {
    foundWords[match] = true;
    selection.forEach(function (s) {
      var el = cellEls[s.r][s.c];
      el.classList.remove('selected'); el.classList.add('found');
    });
    document.getElementById('word-' + match).classList.add('done');
    selection = [];
    BalapSound.playSuccess();
    updateProgress();
  } else {
    clearSelected();
  }
}
var nosTimer = null;
function burstNos() {
  var el = document.getElementById('playerSvg');
  if (!el) return;
  el.classList.add('nos-on');
  BalapSound.playNosBoost();
  clearTimeout(nosTimer);
  nosTimer = setTimeout(function () { el.classList.remove('nos-on'); }, 900);
}
function updateProgress() {
  var n = Object.keys(foundWords).length;
  document.getElementById('foundCount').textContent = n + ' / 5';
  document.getElementById('playerCar').style.left = 'calc(' + (n / 5 * 82) + '%)';
  burstNos();
  if (n >= 5 && !finished) finishGame(true);
}
var aiNosTimer = null;
function burstAiNos() {
  var el = document.getElementById('aiSvg');
  if (!el) return;
  el.classList.add('nos-on');
  BalapSound.playNosBoost();
  clearTimeout(aiNosTimer);
  aiNosTimer = setTimeout(function () { el.classList.remove('nos-on'); }, 900);
}
function scheduleAi() {
  clearTimeout(aiTimer);
  aiTimer = setTimeout(aiFindWord, AI_INTERVAL_MIN + Math.random() * (AI_INTERVAL_MAX - AI_INTERVAL_MIN));
}
function aiFindWord() {
  if (finished) return;
  var remaining = WORDS.filter(function (w) { return !aiFoundWords[w]; });
  if (!remaining.length) return;
  var word = remaining[Math.floor(Math.random() * remaining.length)];
  aiFoundWords[word] = true;
  aiCount++;
  document.getElementById('aiFoundCount').textContent = aiCount + ' / 5';
  document.getElementById('aiCar').style.left = 'calc(' + (aiCount / 5 * 82) + '%)';
  burstAiNos();
  document.getElementById('aiStatus').textContent = '🤖 Lawan AI menemukan kata ke-' + aiCount + '! (' + word + ')';
  var li = document.getElementById('word-' + word);
  if (li && !li.querySelector('.ai-badge')) {
    var badge = document.createElement('span');
    badge.className = 'ai-badge';
    badge.textContent = 'AI ✓';
    li.appendChild(badge);
  }
  if (aiCount >= 5) { finishGame(false); return; }
  scheduleAi();
}
scheduleAi();
setInterval(function () {
  if (finished) return;
  document.getElementById('timer').textContent = ((Date.now() - startTime) / 1000).toFixed(1) + 's';
}, 100);

function finishGame(playerWon) {
  if (finished) return;
  finished = true;
  clearTimeout(aiTimer);
  finalTime = (Date.now() - startTime) / 1000;
  var playerFound = Object.keys(foundWords).length;
  finalSpeed = finalTime > 0 ? Math.round((playerFound / (finalTime / 60)) * 10) / 10 : 0;
  var won = playerWon === true;
  rewardCoin = (won ? WIN_REWARD : 30) + SPEED_BONUS;
  var pointsWin = {easy: 40, medium: 80, hard: 150};
  var pointsLose = {easy: 10, medium: 25, hard: 45};
  pointsEarned = won ? pointsWin[LEVEL] : pointsLose[LEVEL];
  isWin = won ? 1 : 0;
  if (won) BalapSound.playWin(); else BalapSound.playLose();
  if (!won) document.getElementById('aiCar').style.left = 'calc(82%)';
  document.getElementById('placedText').textContent = won ? 'Placed 1 (Menang!)' : 'Placed 2 (Kalah dari AI)';
  document.getElementById('resTime').textContent = finalTime.toFixed(1) + 's';
  document.getElementById('resSpeed').textContent = finalSpeed + ' kata/mnt';
  document.getElementById('resCoin').textContent = '+' + rewardCoin;
  document.getElementById('resPoints').textContent = '+' + pointsEarned + ' Poin';
  document.getElementById('resultModal').classList.add('active');
}

document.getElementById('claimBtn').addEventListener('click', function () {
  if (claimed) return;
  claimed = true;
  var btn = this;
  btn.disabled = true; btn.textContent = 'Memproses...';
  fetch('claim_coin.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ coin: rewardCoin, game_type: 'wordsearch', wpm: finalSpeed, time_seconds: finalTime, points: pointsEarned, difficulty: LEVEL, is_win: isWin })
  }).then(function (r) { return r.json(); }).then(function (res) {
    if (res && res.success) { window.location.href = 'home.php'; }
    else { claimed = false; btn.disabled = false; btn.textContent = 'Klaim'; alert('Klaim gagal. Coba lagi.'); }
  }).catch(function () {
    claimed = false; btn.disabled = false; btn.textContent = 'Klaim'; alert('Klaim gagal. Coba lagi.');
  });
});
</script>
<script src="assets/js/sound.js"></script>
</body>
</html>
