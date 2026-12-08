
<?php
require '../includes/config.php';
require '../includes/functions.php';
require_login();

$page_title = 'Wawasan Umum';

require '../includes/header.php';
?>

<div class="game-heading">
    <a class="back-link" href="../dashboard.php">← Dashboard</a>
    <p class="eyebrow">MINI GAME 03</p>
    <h1>Wawasan <span>Umum</span></h1>
    <p class="muted">Jawab lima pertanyaan berikut dengan benar.</p>
</div>

<section class="panel quiz-panel">
    <div class="quiz-progress" id="quizProgress">
        Pertanyaan 1 dari 5
    </div>

    <h2 id="question">Memuat pertanyaan...</h2>

    <div id="answers" class="answer-list"></div>

    <p id="quizFeedback" class="muted"></p>

    <button class="button primary" id="nextQuestion" disabled>
        Selanjutnya
    </button>
</section>

<script src="../assets/js/quiz.js"></script>

<?php
require '../includes/footer.php';
?>
