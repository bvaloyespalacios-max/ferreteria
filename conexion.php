<?php


$host = 'localhost';
$dbname = 'postgres'; // Cambia si tu BD tiene otro nombre
$user = 'postgres';
$password = '1077';
$port = '5432';

try {
    $pdo = new PDO("pgsql:host=$host;port=$port;dbname=$dbname", $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    $pdo->exec("SET NAMES 'utf8'");
} catch (PDOException $e) {
    die("Error al conectar con la base de datos: " . $e->getMessage());
}
