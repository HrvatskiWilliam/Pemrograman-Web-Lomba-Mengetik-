<?php
require_once 'config/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (empty($_SESSION['nama']) && empty($_SESSION['user_id']) && empty($_SESSION['is_guest'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) { $data = $_POST; }

$coin         = isset($data['coin']) ? (int)$data['coin'] : 0;
$coin         = max(0, min($coin, 10000));
$gameType     = substr(trim((string)($data['game_type'] ?? 'unknown')), 0, 50);
$wpm          = isset($data['wpm']) ? (int)round((float)$data['wpm']) : 0;
$timeSeconds  = isset($data['time_seconds']) ? (float)$data['time_seconds'] : 0;
$points       = isset($data['points']) ? (int)$data['points'] : 0;
$points       = max(0, min($points, 100000));
$difficulty   = trim((string)($data['difficulty'] ?? 'normal'));
if (!in_array($difficulty, ['easy', 'medium', 'hard', 'normal'], true)) { $difficulty = 'normal'; }
$isWin        = !empty($data['is_win']) ? 1 : 0;
$isGuest      = !empty($_SESSION['is_guest']);
$userId       = (int)($_SESSION['user_id'] ?? 0);

if ($isGuest || $userId <= 0) {
    // Guest: coin still tracked in session, but points are not recorded to any account.
    $_SESSION['coin'] = (int)($_SESSION['coin'] ?? 200) + $coin;
    $stmt = $conn->prepare('INSERT INTO scores (user_id, game_type, wpm, time_seconds, difficulty, points_earned, is_win) VALUES (NULL, ?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('sidsii', $gameType, $wpm, $timeSeconds, $difficulty, $points, $isWin);
    $stmt->execute();
    $stmt->close();
} else {
    $stmt = $conn->prepare('UPDATE users SET coin = coin + ?, points = points + ? WHERE id = ?');
    $stmt->bind_param('iii', $coin, $points, $userId);
    $stmt->execute();
    $stmt->close();

    $_SESSION['coin'] = (int)($_SESSION['coin'] ?? 0) + $coin;
    $_SESSION['points'] = (int)($_SESSION['points'] ?? 0) + $points;

    $stmt = $conn->prepare('INSERT INTO scores (user_id, game_type, wpm, time_seconds, difficulty, points_earned, is_win) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('isidsii', $userId, $gameType, $wpm, $timeSeconds, $difficulty, $points, $isWin);
    $stmt->execute();
    $stmt->close();
}

echo json_encode(['success' => true, 'coin' => (int)$_SESSION['coin'], 'points' => (int)($_SESSION['points'] ?? 0)]);
