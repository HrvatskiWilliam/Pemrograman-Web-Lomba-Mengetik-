<?php
session_start();
$host = "127.0.0.1";
$port = 3308;
$db   = "coba_balap";
$user = "root";
$pass = "";
$conn = new mysqli($host, $user, $pass, $db, $port);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}