<?php
require_once 'config/db.php';
if (empty($_SESSION['nama']) && empty($_SESSION['user_id']) && empty($_SESSION['is_guest'])) {
    header('Location: auth.php'); exit;
}
$level = $_GET['level'] ?? 'easy';
if (!in_array($level, ['easy','medium','hard'], true)) { $level = 'easy'; }

// One shared sentence bank for every level (uniform length, comfortable to type).
// Difficulty changes AI speed only, never the text.
$sentences = [
    'Pembalap JDM memanaskan mesin turbo di garis start sambil mendengar raungan knalpot yang menggema di sirkuit.',
    'Mobil sport Jepang melaju kencang melewati tikungan tajam dengan ban yang mencengkeram aspal basah dan licin.',
    'Turbocharger bekerja lebih keras saat pedal gas diinjak penuh untuk menghasilkan tenaga mesin yang besar.',
    'Kru pit stop bekerja cepat mengganti ban mobil balap hanya dalam waktu beberapa detik yang sangat singkat.',
    'Lampu start menyala hijau dan semua mobil melesat bersama menuju tikungan pertama yang sangat berbahaya.',
    'Mesin V6 twin turbo pada mobil sport modern mampu menghasilkan tenaga besar untuk kecepatan puncak tinggi.',
    'Pembalap harus fokus penuh menjaga ritme balapan agar tidak mudah disalip lawan di lintasan yang sempit.',
    'Sistem pendingin mesin menjaga suhu tetap stabil meskipun mobil dipacu terus menerus di bawah terik matahari.',
    'Suara turbo spool terdengar jelas ketika mobil berakselerasi keluar dari tikungan menuju lintasan lurus panjang.',
    'Komputer mobil mengatur campuran bahan bakar dan udara agar pembakaran mesin selalu efisien dan bertenaga.',
    'Penggemar otomotif berkumpul di sirkuit untuk menyaksikan mobil JDM legendaris berlomba hingga garis finish.',
    'Rem karbon keramik membantu mobil sport berhenti dengan aman dari kecepatan tinggi sebelum memasuki tikungan.',
    'Ban lunak memberikan cengkeraman maksimal di lintasan kering tetapi cepat habis dipakai saat balapan panjang.',
    'Pembalap profesional mempelajari data telemetri untuk memahami perilaku mobilnya di setiap sesi latihan resmi.',
    'Saat hujan turun deras, mobil balap harus melambat karena genangan air membuat lintasan menjadi sangat licin.',
    'Strategi pit stop yang tepat sering menjadi penentu kemenangan dalam balapan mobil yang berlangsung sangat panjang.',
    'Mesin rotary Mazda terkenal unik karena putaran mesinnya yang halus dan karakter suaranya yang sangat khas.',
    'Mobil balap listrik terbaru memakai baterai besar dan motor listrik untuk akselerasi instan tanpa asap knalpot.',
    'Spoiler belakang menghasilkan gaya tekan ke bawah agar roda mobil tetap mencengkeram aspal pada kecepatan tinggi.',
    'Pengemudi merasakan getaran setir saat mobil melewati kerb sirkuit pada kecepatan penuh di tikungan cepat.',
    'Sistem kontrol traksi mencegah roda selip berlebihan ketika mobil berakselerasi di permukaan jalan yang basah.',
    'Tim mekanik memeriksa tekanan ban dan suhu rem sebelum mobil kembali turun ke lintasan pada sesi balapan.',
    'Kecepatan rata-rata pembalap dihitung dari waktu tempuh dan jarak lintasan yang ditempuh selama balapan berlangsung.',
    'Teknologi hybrid pada mobil supersport menggabungkan mesin bensin dengan motor listrik untuk performa maksimal.',
    'Lintasan lurus panjang menjadi arena adu kecepatan mesin di mana mobil dengan tenaga besar biasanya unggul jauh.',
    'Pembalap rookie belajar mengendalikan mobil balap melalui simulasi komputer sebelum turun langsung ke sirkuit.',
    'Filter udara sport meningkatkan aliran udara ke mesin sehingga respons pedal gas terasa lebih cepat dan ringan.',
    'Garis finish menjadi saksi pertarungan sengit antar pembalap yang hanya terpisah sepersekian detik di akhir lomba.',
];
$aiWpmRanges = ['easy' => [25, 35], 'medium' => [48, 60], 'hard' => [75, 95]];
$aiBadgeWpm = ['easy' => 30, 'medium' => 55, 'hard' => 85];
$aiWpmMin = $aiWpmRanges[$level][0];
$aiWpmMax = $aiWpmRanges[$level][1];
$aiBadgeText = ucfirst($level) . ' (~' . $aiBadgeWpm[$level] . ' WPM)';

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
require_once 'includes/car_svg.php';
$coin = (int)($_SESSION['coin'] ?? 200);
$nama = $_SESSION['nama'] ?? 'Guest';

?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Balap Mengetik — Balap²</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
  .nav-coin{background:linear-gradient(135deg,#ff1e27,#b3000c);color:#fff;padding:6px 14px;border-radius:999px;font-weight:900;}
  .btn{display:inline-block;padding:12px 30px;border:none;border-radius:999px;background:linear-gradient(135deg,#ff1e27,#b3000c);color:#fff;font-weight:900;font-style:italic;cursor:pointer;text-decoration:none;}
  .btn:disabled{opacity:.6;cursor:not-allowed;}
  .game-wrap{max-width:950px;margin:0 auto;padding:22px 20px 40px;}
  .hud{display:flex;gap:12px;flex-wrap:wrap;margin:14px 0;}
  .hud .stat{flex:1;min-width:140px;background:var(--card);border:2px solid var(--blue);border-radius:10px;padding:10px 14px;text-align:center;}
  .hud .stat b{display:block;color:var(--orange);font-size:22px;}
  .lane{position:relative;height:64px;border-bottom:4px dashed #fafafa;margin:10px 0;}
  .lane .lane-label{position:absolute;left:4px;top:2px;font-size:12px;color:#9fb4c8;letter-spacing:2px;}
  .car-holder{position:absolute;bottom:4px;left:0;transition:left .15s linear;}
  .finish{position:absolute;right:0;top:0;bottom:0;width:14px;background:repeating-conic-gradient(#fafafa 0% 25%, #111 0% 50%) 0 0/14px 14px;border-left:2px solid #fafafa;}
  #targetText{font-size:22px;line-height:1.7;background:var(--card);border:2px solid var(--blue);border-radius:12px;padding:18px;margin-top:18px;word-break:break-word;}
  #targetText .correct{color:#2ecc71;}
  #targetText .wrong{color:#ff4d4d;background:rgba(255,77,77,.18);border-radius:3px;}
  #targetText .current{background:rgba(255,30,39,.35);border-radius:3px;}
  #typeInput{width:100%;box-sizing:border-box;margin-top:14px;padding:14px;border-radius:10px;border:2px solid var(--orange);background:#0b0c10;color:#fafafa;font-size:18px;}
  #typeInput:focus{outline:none;border-color:var(--red);}
  #typeInput.input-error{border-color:#ff4d4d;box-shadow:0 0 12px rgba(255,77,77,.55);}
  .nos-on .nos-flame{opacity:1 !important;}
  .result-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:16px 0;text-align:left;}
  .result-grid div{background:#0b0c10;border:2px solid var(--blue);border-radius:8px;padding:10px;}
  .result-grid span{display:block;color:#9fb4c8;font-size:12px;letter-spacing:1px;}
  .result-grid b{color:var(--orange);font-size:20px;}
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
  <h1 style="color:var(--orange);font-style:italic;margin-top:6px;">Balap Mengetik — <?= ucfirst($level) ?></h1>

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
        <?= render_car_svg(3, '#888888', 'AI', ['width' => 150, 'height' => 54, 'id' => 'aiSvg', 'flame' => true, 'image_path' => 'assets/img/car_3.png']) ?>
      </div>
      <div class="finish"></div>
    </div>
  </div>

  <div class="hud">
    <div class="stat"><span>Timer</span><b id="timer">0.0s</b></div>
    <div class="stat"><span>WPM</span><b id="wpm">0</b></div>
    <div class="stat"><span>Lawan AI</span><b id="aiBadge" style="font-size:18px;"><?= htmlspecialchars($aiBadgeText) ?></b></div>
    <div class="stat"><span>Bonus Mobil</span><b>+<?= $speedBonus ?>%</b></div>
  </div>

  <div id="targetText" aria-label="Teks target"></div>
  <input id="typeInput" type="text" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="Ketik di sini...">
</main>

<div class="modal" id="resultModal">
  <div class="modal-content" style="text-align:center;min-width:min(420px,90vw);">
    <h2 style="color:var(--orange);font-style:italic;margin-top:0;">Selamat!</h2>
    <p id="placedText" style="font-size:20px;font-weight:900;margin:6px 0;"></p>
    <div class="result-grid">
      <div><span>Time</span><b id="resTime">-</b></div>
      <div><span>Speed (WPM)</span><b id="resWpm">-</b></div>
    </div>
    <p style="font-size:20px;">Coin: <b id="resCoin" style="color:var(--orange);">+0</b></p>
    <p style="font-size:20px;">Poin: <b id="resPoints" style="color:var(--orange);">+0 Poin</b></p>
    <?php if (!empty($_SESSION['is_guest'])): ?><p style="font-size:13px;color:#9fb4c8;">Poin hanya tercatat di Leaderboard untuk akun terdaftar. Daftar akun untuk menyimpan poinmu!</p><?php endif; ?>
    <button class="btn btn-victory" id="claimBtn" type="button">Klaim</button>
  </div>
</div>

<script>
var SENTENCES = <?= json_encode($sentences, JSON_UNESCAPED_SLASHES) ?>;
var AI_WPM_MIN = <?= (int)$aiWpmMin ?>;
var AI_WPM_MAX = <?= (int)$aiWpmMax ?>;
// Random sentence, never the same twice in a row (history kept in sessionStorage)
var usedKey = 'typingUsedSentences';
var usedIdx = [];
try { usedIdx = JSON.parse(sessionStorage.getItem(usedKey) || '[]'); } catch (e) { usedIdx = []; }
if (!Array.isArray(usedIdx)) usedIdx = [];
var candidates = [];
for (var ci = 0; ci < SENTENCES.length; ci++) { if (usedIdx.indexOf(ci) === -1) candidates.push(ci); }
if (!candidates.length) {
  usedIdx = usedIdx.length ? [usedIdx[usedIdx.length - 1]] : [];
  for (var cj = 0; cj < SENTENCES.length; cj++) { if (usedIdx.indexOf(cj) === -1) candidates.push(cj); }
}
var chosenIdx = candidates[Math.floor(Math.random() * candidates.length)];
usedIdx.push(chosenIdx);
try { sessionStorage.setItem(usedKey, JSON.stringify(usedIdx)); } catch (e) {}
var TARGET = SENTENCES[chosenIdx];
var SPEED_BONUS = <?= (int)$speedBonus ?>;
var LEVEL = <?= json_encode($level) ?>;
var targetEl = document.getElementById('targetText');
var inputEl = document.getElementById('typeInput');
var timerEl = document.getElementById('timer');
var wpmEl = document.getElementById('wpm');
var playerCar = document.getElementById('playerCar');
var aiCar = document.getElementById('aiCar');
var playerSvg = document.getElementById('playerSvg');
var startTime = null, finished = false, claimed = false;
var aiStarted = false, aiChars = 0, aiBaseWpm = 0, aiMul = 1, aiNextVar = 0, lastTick = Date.now();
function startAi() {
  aiStarted = true;
  aiBaseWpm = AI_WPM_MIN + Math.random() * (AI_WPM_MAX - AI_WPM_MIN);
  aiMul = 1;
  aiNextVar = Date.now() + 800 + Math.random() * 1200;
  lastTick = Date.now();
}
var keyTimes = [];
var prevLen = 0;
var finalTime = 0, finalWpm = 0, rewardCoin = 0, pointsEarned = 0, isWin = 0;

// Strict prefix validation: only the consecutive run of exact matches from
// index 0 counts. The first wrong character stops progress until it is erased.
function prefixCorrect(val) {
  var n = 0;
  while (n < val.length && n < TARGET.length && val[n] === TARGET[n]) n++;
  return n;
}
function hasPrefixError(val) {
  return val !== TARGET.substring(0, val.length);
}
function correctCount(val) {
  return prefixCorrect(val);
}
function render(val) {
  var html = '';
  for (var i = 0; i < TARGET.length; i++) {
    var ch = TARGET[i] === ' ' ? '&nbsp;' : TARGET[i];
    var cls = '';
    if (i < val.length) cls = (val[i] === TARGET[i]) ? 'correct' : 'wrong';
    else if (i === val.length) cls = 'current';
    html += '<span class="' + cls + '">' + ch + '</span>';
  }
  targetEl.innerHTML = html;
}
function calcWpm(elapsedSec, correct) {
  if (elapsedSec <= 0) return 0;
  return Math.round((correct / 5) / (elapsedSec / 60));
}
function moveCar(el, pct) {
  pct = Math.max(0, Math.min(100, pct));
  el.style.left = 'calc(' + (pct * 0.82) + '% )';
}
render('');
inputEl.focus();

setInterval(function () {
  var now = Date.now();
  var dt = (now - lastTick) / 1000;
  lastTick = now;
  if (finished) return;
  var elapsed = startTime ? (now - startTime) / 1000 : 0;
  timerEl.textContent = elapsed.toFixed(1) + 's';
  wpmEl.textContent = calcWpm(elapsed, correctCount(inputEl.value));
  if (aiStarted) {
    // Natural rhythm: speed multiplier re-rolled periodically, slight hesitation at word gaps
    if (now >= aiNextVar) {
      aiMul = 0.85 + Math.random() * 0.33;
      aiNextVar = now + 700 + Math.random() * 1400;
    }
    var effWpm = aiBaseWpm * aiMul;
    if (TARGET[Math.floor(aiChars)] === ' ') effWpm *= 0.55;
    aiChars += dt * effWpm * 5 / 60;
    moveCar(aiCar, Math.min(100, (aiChars / TARGET.length) * 100));
    if (aiChars >= TARGET.length) { finishRace(false); return; }
  }
  keyTimes = keyTimes.filter(function (t) { return now - t < 1500; });
  var nosOn = !hasPrefixError(inputEl.value) && keyTimes.length >= 4;
  if (nosOn && !playerSvg.classList.contains('nos-on')) BalapSound.playNosBoost();
  playerSvg.classList.toggle('nos-on', nosOn);
}, 100);

inputEl.addEventListener('input', function () {
  if (finished) return;
  if (!startTime) { startTime = Date.now(); startAi(); }
  var val = inputEl.value;
  if (val.length > TARGET.length) { val = val.slice(0, TARGET.length); inputEl.value = val; }
  var correctChars = prefixCorrect(val);
  var hasError = hasPrefixError(val);
  if (val.length > prevLen) {
    if (hasError) BalapSound.playTypeErr();
    else BalapSound.playTypeOk();
  }
  prevLen = val.length;
  inputEl.classList.toggle('input-error', hasError);
  if (hasError) playerSvg.classList.remove('nos-on');
  keyTimes.push(Date.now());
  render(val);
  // Progress is frozen at the first wrong character until the player erases it
  moveCar(playerCar, (correctChars / TARGET.length) * 100);
  if (val === TARGET) finishRace(true);
});

function finishRace(playerWon) {
  if (finished) return;
  finished = true;
  finalTime = startTime ? (Date.now() - startTime) / 1000 : 0;
  finalWpm = calcWpm(finalTime, correctCount(inputEl.value));
  var won = playerWon === true;
  if (!won) moveCar(aiCar, 100);
  rewardCoin = (won ? 100 : 30) + SPEED_BONUS;
  var pointsWin = {easy: 50, medium: 100, hard: 180};
  var pointsLose = {easy: 15, medium: 30, hard: 50};
  pointsEarned = won ? pointsWin[LEVEL] : pointsLose[LEVEL];
  isWin = won ? 1 : 0;
  if (won) BalapSound.playWin(); else BalapSound.playLose();
  document.getElementById('placedText').textContent = won ? 'Placed 1' : 'Placed 2';
  document.getElementById('resTime').textContent = finalTime.toFixed(1) + 's';
  document.getElementById('resWpm').textContent = finalWpm + ' WPM';
  document.getElementById('resCoin').textContent = '+' + rewardCoin;
  document.getElementById('resPoints').textContent = '+' + pointsEarned + ' Poin';
  inputEl.disabled = true;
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
    body: JSON.stringify({ coin: rewardCoin, game_type: 'typing_' + LEVEL, wpm: finalWpm, time_seconds: finalTime, points: pointsEarned, difficulty: LEVEL, is_win: isWin })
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
