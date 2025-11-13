<?php
session_start();
require '../conexion.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['bodega_id'])) {
    header("Location: index.php");
    exit;
}

$bodega_id = intval($_POST['bodega_id']);

if (empty($_SESSION['carrito'])) {
    header("Location: index.php");
    exit;
}

// Calcular total
$total = 0;
foreach($_SESSION['carrito'] as $prod_id => $qty) {
    $stmt = $pdo->prepare("SELECT precio FROM productos WHERE id = ?");
    $stmt->execute([$prod_id]);
    $precio = $stmt->fetchColumn();
    $total += $precio * $qty;
}

// Generar código de recibo único
$codigo_recibo = strtoupper(bin2hex(random_bytes(4))); // 8 caracteres hex

try {
    // Iniciar transacción
    $pdo->beginTransaction();

    // Insertar pedido
    $stmt = $pdo->prepare("INSERT INTO pedidos (usuario_id, total, bodega_id, codigo_recibo, fecha_pedido) 
                           VALUES (:usuario_id, :total, :bodega_id, :codigo_recibo, NOW())
                           RETURNING id");
    $stmt->execute([
        ':usuario_id' => $user_id,
        ':total' => $total,
        ':bodega_id' => $bodega_id,
        ':codigo_recibo' => $codigo_recibo
    ]);
    $pedido_id = $stmt->fetchColumn();

    // Insertar detalle de productos
    $stmt_detalle = $pdo->prepare("INSERT INTO pedidos_detalle (pedido_id, producto_id, cantidad, precio) 
                                   VALUES (:pedido_id, :producto_id, :cantidad, :precio)");
    foreach($_SESSION['carrito'] as $prod_id => $qty) {
        $stmt = $pdo->prepare("SELECT precio FROM productos WHERE id = ?");
        $stmt->execute([$prod_id]);
        $precio = $stmt->fetchColumn();
        $stmt_detalle->execute([
            ':pedido_id' => $pedido_id,
            ':producto_id' => $prod_id,
            ':cantidad' => $qty,
            ':precio' => $precio
        ]);
    }

    // Confirmar transacción
    $pdo->commit();

    // Limpiar carrito
    unset($_SESSION['carrito']);

    // Redirigir a recibo
    header("Location: recibo.php?id=$pedido_id");
    exit;

} catch (Exception $e) {
    $pdo->rollBack();
    die("Error al procesar el pedido: " . $e->getMessage());
}
