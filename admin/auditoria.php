<?php
session_start();
require '../conexion.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_rol'] !== 'administrador') {
    header("Location: ../login.php");
    exit;
}

$stmt = $pdo->query("SELECT * FROM auditoria ORDER BY fecha DESC");
$logs = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Auditoría | Admin</title>
<link rel="stylesheet" href="styles.css">
<style>
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}
th, td {
    border: 1px solid #ddd;
    padding: 10px;
    text-align: left;
}
th {
    background: #00bcd4;
    color: white;
}
tr:nth-child(even) {
    background: #f4f4f4;
}
</style>
</head>
<body>

<div class="sidebar">
    <h2>🧰 Bodega Ferretería</h2>
    <ul>
        <li><a href="index.php">🏠 Dashboard</a></li>
        <li><a href="#">👤 Usuarios</a></li>
        <li><a href="#">🛒 Productos</a></li>
        <li><a href="auditoria.php" class="active">📜 Auditoría</a></li>
        <li><a href="../logout.php" class="logout">🚪 Cerrar sesión</a></li>
    </ul>
</div>

<div class="main">
<header>
    <h1>Auditoría de Sistema</h1>
</header>

<section class="content">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Usuario</th>
                <th>Rol</th>
                <th>Acción</th>
                <th>Detalle</th>
                <th>IP</th>
                <th>User Agent</th>
                <th>Fecha</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($logs as $log): ?>
            <tr>
                <td><?= $log['id'] ?></td>
                <td><?= htmlspecialchars($log['usuario_nombre']) ?></td>
                <td><?= htmlspecialchars($log['rol']) ?></td>
                <td><?= htmlspecialchars($log['accion']) ?></td>
                <td><?= htmlspecialchars($log['detalle']) ?></td>
                <td><?= htmlspecialchars($log['ip']) ?></td>
                <td><?= htmlspecialchars($log['user_agent']) ?></td>
                <td><?= $log['fecha'] ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
</div>

</body>
</html>
