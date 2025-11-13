<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_name = $_SESSION['user_name'];
$user_rol = $_SESSION['user_rol'];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Inicio | Sistema</title>
</head>
<body style="font-family:Arial;">
    <h1>Bienvenido <?= htmlspecialchars($user_name) ?></h1>
    <p>Rol: <?= htmlspecialchars($user_rol) ?></p>
    <p>✅ Has iniciado sesión correctamente.</p>
    <a href="logout.php">Cerrar sesión</a>
</body>
</html>
