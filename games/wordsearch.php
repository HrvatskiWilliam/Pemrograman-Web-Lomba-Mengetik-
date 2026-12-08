
<?php
require '../includes/config.php';
require '../includes/functions.php';
require_login();

$page_title = 'Cari Kata';

require '../includes/header.php';
?>

<div class="game-heading">
    <a class="back-link" href="../dashboard.php">← Dashboard</a>
    <p class="eyebrow">MINI GAME 02</p>
    <h1>Cari <span>Kata</span></h1>
    <p class="muted">Temukan tiga kata pada papan huruf. Klik huruf sesuai urutan kata.</p>
</div>

<section class="panel puzzle-panel">
    <div class="word-list">
        <span id="w-HTML">HTML</span>
        <span id="w-CSS">CSS</span>
        <span id="w-PHP">PHP</span>
    </div>

    <div class="letter-grid" id="letterGrid"></div>

    <p id="puzzleMessage" class="muted center">
        Pilih huruf yang membentuk kata. Kata bisa mendatar atau menurun.
    </p>

    <button class="button primary" id="resetPuzzle">Acak Ulang</button>
</section>

<script src="../assets/js/wordsearch.js"></script>

<?php
require '../includes/footer.php';
?>
