<?php
require_once 'config.php';
$hash = password_hash('password123', PASSWORD_BCRYPT);
try {
    $stmt = $pdo->prepare("UPDATE users SET password = ?");
    $stmt->execute([$hash]);
    echo 'Password updated successfully!';
} catch (PDOException $e) {
    echo 'Error: ' . $e->getMessage();
}
?>
