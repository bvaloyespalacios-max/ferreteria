<?php
// Evita iniciar la sesión si ya está activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verifica si hay un usuario logueado
if (!isset($_SESSION['user_id'])) {
    header('Location: /Bryhan/login.php');
    exit;
}

// Protección adicional: verificación de rol, opcional
if (!isset($_SESSION['user_rol'])) {
    header('Location: /Bryhan/login.php');
    exit;
}
