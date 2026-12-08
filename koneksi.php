
<?php
$host = "localhost";
$user = "root";
$password = "";
$database = "balap2_db";

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die("Koneksi database gagal. Periksa MySQL dan database balap2_db: " . mysqli_connect_error());
}
?>