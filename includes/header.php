
<?php
require_once __DIR__.'/config.php';
require_once __DIR__.'/functions.php';
?>

<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">

    <title>
        <?= isset($page_title)?e($page_title).' - ':'' ?>Balap²
    </title>

    <link rel="stylesheet" href="/balap2/assets/css/style.css">
</head>

<body>

<header class="topbar">
    <a class="brand" href="/balap2/index.php">
        BALAP<span>²</span>
    </a>

    <nav>
        <a href="/balap2/dashboard.php">Beranda</a>
        <a href="/balap2/leaderboard.php">Leaderboard</a>

        <?php if(!empty($_SESSION['user_id'])): ?>
            <a href="/balap2/profile.php">Profil</a>
            <a class="nav-cta" href="/balap2/logout.php">Keluar</a>
        <?php else: ?>
            <a class="nav-cta" href="/balap2/login.php">Masuk</a>
        <?php endif; ?>
    </nav>
</header>

<main class="container">
