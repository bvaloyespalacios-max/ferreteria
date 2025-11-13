<?php
session_start();
require '../conexion.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

// Agregar producto
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['producto_id'])) {
    $id = intval($_POST['producto_id']);
    $_SESSION['carrito'][] = $id;
}

// Cargar productos del carrito
$productos = [];
if (!empty($_SESSION['carrito'])) {
    $ids = implode(',', array_map('intval', $_SESSION['carrito']));
    $productos = $pdo->query("SELECT * FROM productos WHERE id IN ($ids)")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Carrito de Compras</title>
</head>
<body>
    <h2>🛒 Tu carrito</h2>

    <?php if (empty($productos)): ?>
        <p>No tienes productos en el carrito.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($productos as $p): ?>
                <li><?= htmlspecialchars($p['nombre']) ?> - $<?= number_format($p['precio'], 2) ?></li>
            <?php endforeach; ?>
        </ul>
        <p><strong>Total: $<?= number_format(array_sum(array_column($productos, 'precio')), 2) ?></strong></p>
    <?php endif; ?>

    <a href="index.php">⬅ Volver</a>
</body>
</html>
