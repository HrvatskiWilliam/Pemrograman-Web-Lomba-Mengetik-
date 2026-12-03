
<?php
require 'includes/config.php';
require 'includes/functions.php';
require_login();

$page_title = 'Dashboard';
$u = current_user($pdo);

$q = $pdo->prepare('SELECT COUNT(*) total, COALESCE(MAX(score),0) best FROM scores WHERE user_id=?');
$q->execute([$u['id']]);
$stats = $q->fetch();

require 'includes/header.php';
?>

<section class="dashboard-head">
    <div>
        <p class="eyebrow">PLAYER DASHBOARD</p>
        <h1>Halo, <?=e($u['username'])?>! <span>👋</span></h1>
        <p class="muted">Pilih permainan dan mulai tantanganmu hari ini.</p>
    </div>

    <div class="stat-row">
        <div class="stat">
            <b><?= (int)$stats['total'] ?></b>
            <small>Total Game</small>
        </div>

        <div class="stat">
            <b><?= (int)$stats['best'] ?></b>
            <small>Skor Terbaik</small>
        </div>
    </div>
</section>

<div class="section-title">
    <div>
        <p class="eyebrow">PILIH PERMAINAN</p>
        <h2>Mini Games</h2>
    </div>

    <a href="leaderboard.php" class="text-link">Lihat leaderboard →</a>
</div>

<section class="game-grid">
    <a class="game-card racer" href="games/typing.php">
        <span class="game-icon">⌨</span>
        <span class="tag">POPULAR</span>
        <h3>Typing Racer</h3>
        <p>Ketik kalimat secepat dan setepat mungkin untuk mencapai finish.</p>
        <span class="card-link">Main sekarang →</span>
    </a>

    <a class="game-card words" href="games/wordsearch.php">
        <span class="game-icon">▦</span>
        <span class="tag">PUZZLE</span>
        <h3>Cari Kata</h3>
        <p>Temukan kata tersembunyi di antara kumpulan huruf.</p>
        <span class="card-link">Main sekarang →</span>
    </a>

    <a class="game-card quiz" href="games/quiz.php">
        <span class="game-icon">?</span>
        <span class="tag">KNOWLEDGE</span>
        <h3>Wawasan Umum</h3>
        <p>Uji pengetahuanmu melalui pertanyaan pilihan ganda.</p>
        <span class="card-link">Main sekarang →</span>
    </a>

    <div class="game-card soon">
        <span class="game-icon">＋</span>
        <span class="tag">COMING SOON</span>
        <h3>Mini Game Baru</h3>
        <p>Permainan menarik lainnya akan segera hadir.</p>
        <span class="card-link">Segera hadir</span>
    </div>
</section>

<?php
require 'includes/footer.php';
?>
