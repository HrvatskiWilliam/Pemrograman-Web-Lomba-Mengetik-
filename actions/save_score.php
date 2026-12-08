
<?php
require '../includes/config.php';
require '../includes/functions.php';
require_login();

if($_SERVER['REQUEST_METHOD']!=='POST'){
    header('Location: ../dashboard.php');
    exit;
}

$allowed = ['Typing Racer','Cari Kata','Wawasan Umum'];
$game = $_POST['game']??'';

if(!in_array($game,$allowed,true)){
    http_response_code(400);
    exit('Game tidak valid.');
}

save_score(
    $pdo,
    $game,
    (int)($_POST['score']??0),
    substr(trim($_POST['detail']??''),0,255)
);

header('Location: ../profile.php?saved=1');
exit;
