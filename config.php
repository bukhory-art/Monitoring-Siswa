<?php
// config.php
// Konfigurasi Database PDO
$host     = '127.0.0.1';
$db       = 'edutrack_pro';
$user     = 'root';
$password = ''; // Pasword XAMPP default biasanya kosong

$dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Kembalikan array associative
    PDO::ATTR_EMULATE_PREPARES   => false, // Keamanan SQL
];

try {
    $pdo = new PDO($dsn, $user, $password, $options);
} catch (\PDOException $e) {
    // Tampilkan pesan error yang rapi jika terjadi kegagalan
    die("Koneksi Database Error: " . $e->getMessage());
}
?>
