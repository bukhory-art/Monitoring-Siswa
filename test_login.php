<?php
require 'config.php';
$stmt = $pdo->query("SELECT * FROM users WHERE username = 'Web Dev'");
$user = $stmt->fetch();
$hash = $user['password'];

echo "Stored Hash: " . $hash . "\n";
// Let's check some common passwords
$passwords_to_test = ['password', 'password123', 'admin', 'Web Dev', '123456'];
foreach($passwords_to_test as $p) {
    if (password_verify($p, $hash)) {
        echo "Password is: " . $p . "\n";
    }
}
