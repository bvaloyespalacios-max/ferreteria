<?php
session_start();
require '../conexion.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$pedido_id = intval($_GET['id'] ?? 0);
$user_id = $_SESSION['user_id'];

// Obtener pedido
$stmt = $pdo->prepare("
    SELECT p.*, b.nombre AS bodega_nombre
    FROM pedidos p
    LEFT JOIN bodegas b ON b.id = p.bodega_id
    WHERE p.id = :pedido_id AND p.usuario_id = :user_id
");
$stmt->execute([
    ':pedido_id' => $pedido_id,
    ':user_id' => $user_id
]);
$pedido = $stmt->fetch();

if (!$pedido) {
    die("Pedido no encontrado.");
}

// Obtener detalle del pedido
$stmt = $pdo->prepare("
    SELECT pd.*, pr.nombre, pr.precio
    FROM pedidos_detalle pd
    JOIN productos pr ON pr.id = pd.producto_id
    WHERE pd.pedido_id = :pedido_id
");
$stmt->execute([':pedido_id' => $pedido_id]);
$detalle = $stmt->fetchAll();

// Función para mostrar método de pago con icono
function metodo_pago_icono($metodo) {
    switch($metodo) {
        case 'efectivo': return 'Efectivo 💵';
        case 'tarjeta': return 'Tarjeta 💳';
        case 'transferencia': return 'Transferencia 🏦';
        default: return ucfirst($metodo);
    }
}

// Definir clase de estilo para el método de pago
$metodo = $pedido['metodo_pago'] ?? '';
$clase = '';
switch($metodo){
    case 'efectivo': $clase='metodo-efectivo'; break;
    case 'tarjeta': $clase='metodo-tarjeta'; break;
    case 'transferencia': $clase='metodo-transferencia'; break;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Recibo | Pedido <?= htmlspecialchars($pedido['codigo_recibo']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
body { font-family:'Poppins', sans-serif; background:#f4f4f9; padding:40px; }
.container { max-width:750px; margin:auto; background:white; padding:30px; border-radius:12px; box-shadow:0 10px 25px rgba(0,0,0,0.15); }
h1,h2 { color:#007bff; }
h2 { margin-top:20px; }
.info p { margin:6px 0; font-size:0.95rem; }
.table-wrapper { overflow-x:auto; margin-top:20px; }
table { width:100%; border-collapse:collapse; }
table th, table td { border:1px solid #ddd; padding:12px; text-align:left; }
table th { background:#007bff; color:white; }
.total { text-align:right; font-weight:700; font-size:1.2rem; margin-top:12px; color:#007bff; }
.back-btn { display:inline-block; margin-top:20px; padding:12px 18px; background:#007bff; color:white; text-decoration:none; border-radius:8px; transition:0.3s; font-weight:600; }
.back-btn:hover { background:#0056b3; }

/* Método de pago con colores */
.metodo-pago { font-weight:700; padding:6px 12px; border-radius:6px; display:inline-block; color:white; margin-bottom:8px; }
.metodo-efectivo { background:#28a745; }
.metodo-tarjeta { background:#17a2b8; }
.metodo-transferencia { background:#ffc107; color:#111; }
</style>
</head>
<body>
<div class="container">
    <h1>Recibo de Pedido</h1>

    <div class="info">
        <p><strong>Código de recibo:</strong> <?= htmlspecialchars($pedido['codigo_recibo']) ?></p>
        <p><strong>Fecha del pedido:</strong> <?= htmlspecialchars($pedido['fecha_pedido'] ?? 'No disponible') ?></p>
        <p><strong>Bodega de recogida:</strong> <?= htmlspecialchars($pedido['bodega_nombre']) ?></p>
        <p><strong>Método de pago:</strong> 
            <span class="metodo-pago <?= $clase ?>"><?= metodo_pago_icono($metodo) ?></span>
        </p>
    </div>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Producto</th>
                    <th>Cantidad</th>
                    <th>Precio</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $total = 0;
                foreach($detalle as $item):
                    $subtotal = $item['precio'] * $item['cantidad'];
                    $total += $subtotal;
                ?>
                <tr>
                    <td><?= htmlspecialchars($item['nombre']) ?></td>
                    <td><?= $item['cantidad'] ?></td>
                    <td>$<?= number_format($item['precio'],2) ?></td>
                    <td>$<?= number_format($subtotal,2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <p class="total">Total: $<?= number_format($total,2) ?></p>

    <a href="index.php" class="back-btn">Volver a la Tienda</a>
</div>
</body>
</html>
