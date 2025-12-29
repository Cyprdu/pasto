<?php
// db_connect.php
$host = 'localhost'; // Sur Hostinger, souvent 'localhost'
$dbname = 'u632349801_cinema';
$username = 'u632349801_cinema'; // À remplacer par ton user Hostinger
$password = 'u632349801_cinemaA@'; // À remplacer par ton pass Hostinger

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
?>