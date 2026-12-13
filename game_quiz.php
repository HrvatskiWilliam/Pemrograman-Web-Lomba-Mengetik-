<?php
require_once 'config/db.php';
if (empty($_SESSION['nama']) && empty($_SESSION['user_id']) && empty($_SESSION['is_guest'])) {
    header('Location: auth.php'); exit;
}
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
<title>Kuis Wawasan Umum — Balap²</title>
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
  .car-holder{position:absolute;bottom:4px;left:0;transition:left .3s ease;}
  .finish{position:absolute;right:0;top:0;bottom:0;width:14px;background:repeating-conic-gradient(#fafafa 0% 25%, #111 0% 50%) 0 0/14px 14px;border-left:2px solid #fafafa;}
  .timerbar{height:14px;background:#0b0c10;border:2px solid var(--blue);border-radius:999px;overflow:hidden;margin:14px 0 6px;}
  #timerFill{height:100%;width:100%;background:linear-gradient(90deg,var(--blue),var(--orange),var(--red));transition:width .1s linear;}
  .question-card{background:var(--card);border:2px solid var(--blue);border-radius:12px;padding:20px;margin-top:14px;}
  .question-card h2{margin:0 0 16px;font-size:21px;line-height:1.45;}
  .opt{display:block;width:100%;box-sizing:border-box;text-align:left;margin:10px 0;padding:14px 16px;border-radius:10px;border:2px solid var(--blue);background:#0b0c10;color:#fafafa;font-size:16px;cursor:pointer;}
  .opt:hover:not(:disabled){border-color:var(--orange);}
  .opt.correct{background:#12331f;border-color:#2ecc71;color:#2ecc71;}
  .opt.wrong{background:#3a1414;border-color:var(--red);color:var(--red);}
  .opt:disabled{cursor:default;opacity:.9;}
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
  <h1 style="color:var(--orange);font-style:italic;margin-top:6px;">Wawasan Umum</h1>

  <div class="track" style="height:auto;padding:6px 0 0;">
    <div class="lane">
      <div class="car-holder" id="playerCar" style="left:0;">
        <?= render_car_svg($activeCarId, $carColor, $carName, ['width' => 150, 'height' => 54, 'id' => 'playerSvg', 'flame' => true, 'image_path' => $carImagePath]) ?>
      </div>
      <div class="finish"></div>
    </div>
  </div>

  <div class="hud">
    <div class="stat"><span>Soal</span><b id="qCounter">1 / 10</b></div>
    <div class="stat"><span>Skor Benar</span><b id="scoreNow">0</b></div>
    <div class="stat"><span>Timer Total</span><b id="timerTotal">0.0s</b></div>
    <div class="stat"><span>Bonus Mobil</span><b>+<?= $speedBonus ?>%</b></div>
  </div>

  <div class="timerbar"><div id="timerFill"></div></div>
  <p style="margin:0;color:#9fb4c8;">Waktu per soal: <b id="perQTime" style="color:var(--orange);">15s</b></p>

  <div class="question-card">
    <h2 id="questionText">Memuat soal...</h2>
    <div id="options"></div>
  </div>
</main>

<div class="modal" id="resultModal">
  <div class="modal-content" style="text-align:center;min-width:min(420px,90vw);">
    <h2 style="color:var(--orange);font-style:italic;margin-top:0;">Selamat!</h2>
    <p id="resScoreText" style="font-size:20px;font-weight:900;margin:6px 0;"></p>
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
var QUESTIONS = [
  { q: "Apa fungsi radiator pada mobil?", options: ["Mendinginkan mesin", "Mempercepat ban", "Menambah suara knalpot", "Mengisi bahan bakar"], answer: 0 },
  { q: "Turbocharger berfungsi untuk...", options: ["Mendinginkan kabin", "Meningkatkan tenaga mesin", "Mengurangi bobot mobil", "Mengubah warna mobil"], answer: 1 },
  { q: "Bagian mobil yang bersentuhan langsung dengan jalan adalah...", options: ["Velg", "Spion", "Ban", "Knalpot"], answer: 2 },
  { q: "CPU pada komputer berperan sebagai...", options: ["Penyimpan file", "Otak pemroses komputer", "Layar tampilan", "Sumber suara"], answer: 1 },
  { q: "RAM berfungsi untuk...", options: ["Menyimpan permanen selamanya", "Penyimpanan sementara saat komputer bekerja", "Mendinginkan prosesor", "Mempercepat internet"], answer: 1 },
  { q: "Planet terdekat dari Matahari adalah...", options: ["Venus", "Bumi", "Merkurius", "Mars"], answer: 2 },
  { q: "Ibu kota negara Prancis adalah...", options: ["London", "Paris", "Berlin", "Madrid"], answer: 1 },
  { q: "Simbol kimia emas adalah...", options: ["Ag", "Fe", "Au", "Cu"], answer: 2 },
  { q: "Gas yang dihirup manusia untuk bernapas adalah...", options: ["Karbon dioksida", "Oksigen", "Hidrogen", "Nitrogen murni"], answer: 1 },
  { q: "Kecepatan cahaya kira-kira...", options: ["300.000 km/detik", "300 km/jam", "30.000 km/detik", "3.000 km/detik"], answer: 0 }
];
var PER_Q = 15;
var SPEED_BONUS = <?= (int)$speedBonus ?>;
var idx = 0, correct = 0, locked = false, finished = false, claimed = false;
var startTime = Date.now(), qStart = Date.now(), timerInt = null;
var finalTime = 0, finalSpeed = 0, rewardCoin = 0, pointsEarned = 0, isWin = 0;

var qCounterEl = document.getElementById('qCounter');
var scoreNowEl = document.getElementById('scoreNow');
var timerTotalEl = document.getElementById('timerTotal');
var playerCar = document.getElementById('playerCar');
var nosTimer = null;
function burstNos() {
  var el = document.getElementById('playerSvg');
  if (!el) return;
  el.classList.add('nos-on');
  BalapSound.playNosBoost();
  clearTimeout(nosTimer);
  nosTimer = setTimeout(function () { el.classList.remove('nos-on'); }, 900);
}

setInterval(function () {
  if (finished) return;
  timerTotalEl.textContent = ((Date.now() - startTime) / 1000).toFixed(1) + 's';
}, 100);

function renderQuestion() {
  locked = false;
  qStart = Date.now();
  var item = QUESTIONS[idx];
  qCounterEl.textContent = (idx + 1) + ' / ' + QUESTIONS.length;
  scoreNowEl.textContent = correct;
  document.getElementById('questionText').textContent = item.q;
  var box = document.getElementById('options');
  box.innerHTML = '';
  item.options.forEach(function (opt, i) {
    var b = document.createElement('button');
    b.type = 'button';
    b.className = 'opt';
    b.textContent = (i + 1) + '. ' + opt;
    b.addEventListener('click', function () { answer(i); });
    box.appendChild(b);
  });
  clearInterval(timerInt);
  timerInt = setInterval(tickTimer, 100);
  tickTimer();
}

function tickTimer() {
  if (locked || finished) return;
  var left = PER_Q - (Date.now() - qStart) / 1000;
  if (left <= 0) {
    document.getElementById('perQTime').textContent = '0s';
    document.getElementById('timerFill').style.width = '0%';
    answer(-1);
    return;
  }
  document.getElementById('perQTime').textContent = Math.ceil(left) + 's';
  document.getElementById('timerFill').style.width = (left / PER_Q * 100) + '%';
}

function answer(choice) {
  if (locked || finished) return;
  locked = true;
  clearInterval(timerInt);
  var item = QUESTIONS[idx];
  var btns = document.querySelectorAll('.opt');
  btns.forEach(function (b, i) {
    b.disabled = true;
    if (i === item.answer) b.classList.add('correct');
    else if (i === choice) b.classList.add('wrong');
  });
  if (choice === item.answer) {
    correct++;
    BalapSound.playSuccess();
    scoreNowEl.textContent = correct;
    playerCar.style.left = 'calc(' + (correct / QUESTIONS.length * 82) + '%)';
    burstNos();
  }
  setTimeout(function () {
    idx++;
    if (idx >= QUESTIONS.length) finishQuiz();
    else renderQuestion();
  }, 900);
}

function finishQuiz() {
  finished = true;
  finalTime = (Date.now() - startTime) / 1000;
  finalSpeed = finalTime > 0 ? Math.round((correct / (finalTime / 60)) * 10) / 10 : 0;
  rewardCoin = correct * 10 + SPEED_BONUS;
  pointsEarned = correct * 15;
  isWin = correct >= 5 ? 1 : 0;
  if (isWin) BalapSound.playWin(); else BalapSound.playLose();
  document.getElementById('resScoreText').textContent = 'Skor: ' + correct + ' / ' + QUESTIONS.length;
  document.getElementById('resTime').textContent = finalTime.toFixed(1) + 's';
  document.getElementById('resSpeed').textContent = finalSpeed + ' soal/mnt';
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
    body: JSON.stringify({ coin: rewardCoin, game_type: 'quiz', wpm: finalSpeed, time_seconds: finalTime, points: pointsEarned, difficulty: 'normal', is_win: isWin })
  }).then(function (r) { return r.json(); }).then(function (res) {
    if (res && res.success) { window.location.href = 'home.php'; }
    else { claimed = false; btn.disabled = false; btn.textContent = 'Klaim'; alert('Klaim gagal. Coba lagi.'); }
  }).catch(function () {
    claimed = false; btn.disabled = false; btn.textContent = 'Klaim'; alert('Klaim gagal. Coba lagi.');
  });
});

renderQuestion();
</script>
<script src="assets/js/sound.js"></script>
</body>
</html>
