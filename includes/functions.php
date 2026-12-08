
<?php

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function require_login() {
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function current_user(PDO $pdo) {
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $q = $pdo->prepare('SELECT id, username, email, created_at FROM users WHERE id=?');
    $q->execute([$_SESSION['user_id']]);

    return $q->fetch();
}

function save_score(PDO $pdo, $game, $score, $detail='') {
    $q = $pdo->prepare('INSERT INTO scores(user_id,game,score,detail) VALUES(?,?,?,?)');
    $q->execute([$_SESSION['user_id'], $game, max(0, (int)$score), $detail]);
}
