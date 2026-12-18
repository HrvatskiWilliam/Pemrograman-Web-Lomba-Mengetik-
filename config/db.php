<?php
session_start();
// Ini Buat hosting ke webnya
//$host = "sql107.infinityfree.com";
//$db   = "if0_43726262_coba_balap";
//$user = "if0_43726262";
//$pass = "bGXqFo9TkwQ";

$host = "127.0.0.1";
$port = 3308;
$db   = "coba_balap";
$user = "root";
$pass = "";

$conn = new mysqli($host, $user, $pass, $db, $port);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}