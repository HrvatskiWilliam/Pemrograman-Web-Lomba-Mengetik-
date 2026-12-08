
<?php
require '../includes/config.php';
require '../includes/functions.php';
require_login();

$page_title = 'Typing Racer';

$sentences = [
    'Kecepatan mengetik membutuhkan latihan dan konsentrasi.',
    'Jangan menyerah sebelum mencapai garis finish.',
    'Balap² adalah tempat untuk menguji kemampuanmu.',
    'Fokus pada ketepatan agar mendapatkan skor tinggi.'
];

$sentence = $sentences[array_rand($sentences)];

require '../includes/header.php';
?>

<div class="game-heading">
    <a class="back-link" href="../dashboard.php">← Dashboard</a>
    <p class="eyebrow">MINI GAME 01</p>
    <h1>Typing <span>Racer</span></h1>
    <p class="muted">Ketik teks di bawah secepat mungkin tanpa melakukan kesalahan.</p>
</div>

<section class="panel typing-panel">
    <div class="race-track">
        <div class="track-label">START</div>

        <div class="track-line">
            <div class="car" id="car">🏎️</div>
        </div>

        <div class="track-label">FINISH</div>
    </div>

    <div class="typing-stats">
        <div>
            <small>WAKTU</small>
            <b id="timer">0.0s</b>
        </div>

        <div>
            <small>WPM</small>
            <b id="wpm">0</b>
        </div>

        <div>
            <small>AKURASI</small>
            <b id="accuracy">100%</b>
        </div>
    </div>

    <div class="prompt" id="prompt"><?=e($sentence)?></div>

    <textarea id="typingInput" rows="3" placeholder="Mulai mengetik di sini..." autocomplete="off"></textarea>

    <div class="game-actions">
        <button class="button primary" id="startBtn">Mulai / Ulangi</button>
        <span class="muted" id="gameMessage">Tekan tombol mulai untuk bermain.</span>
    </div>
</section>

<form id="scoreForm" class="hidden" method="post" action="../actions/save_score.php">
    <input type="hidden" name="game" value="Typing Racer">
    <input type="hidden" name="score" id="scoreValue">
    <input type="hidden" name="detail" id="scoreDetail">
</form>

<script>window.typingTarget=<?=json_encode($sentence)?>;</script>
<script src="../assets/js/typing.js"></script>

<?php
require '../includes/footer.php';
?>
