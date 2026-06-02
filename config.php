<?php
// ==========================================
// CONFIG.PHP - DATABASE CONNECTION & AUTO INIT
// ==========================================

$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'siakad';

try {
    // 1. Connect to MySQL server (without selecting DB first)
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // 2. Check if the database exists
    $query = $pdo->prepare("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = :dbname");
    $query->execute(['dbname' => $dbname]);
    $dbExists = $query->fetch();

    if (!$dbExists) {
        // Database does not exist, run auto-initialization from database.sql
        $sqlFile = __DIR__ . '/database.sql';
        if (file_exists($sqlFile)) {
            $sqlContent = file_get_contents($sqlFile);
            
            // Enable multi-queries temporarily for schema import
            $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, 1);
            $pdo->exec($sqlContent);
            $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, 0);
        } else {
            die("Koneksi gagal: File database.sql tidak ditemukan untuk inisialisasi awal.");
        }
    }

    // 3. Connect directly to the 'siakad' database
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Koneksi Basis Data Gagal: " . $e->getMessage());
}

// Start Session if not already active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
