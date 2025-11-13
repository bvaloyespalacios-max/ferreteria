<?php
session_start();
require '../conexion.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_rol'] !== 'administrador') {
    header("Location: ../login.php");
    exit;
}

// Registrar nuevo producto
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = $_POST['nombre'];
    $descripcion = $_POST['descripcion'];
    $descripcion_breve = $_POST['descripcion_breve'];
    $precio = $_POST['precio'];
    $stock_minimo = $_POST['stock_minimo'];
    $categoria_id = $_POST['categoria_id'];
    $proveedor_id = $_POST['proveedor_id'];

    $stmt = $pdo->prepare("
        INSERT INTO productos (nombre, descripcion, descripcion_breve, precio, stock_minimo, categoria_id, proveedor_id)
        VALUES (:n, :d, :db, :p, :s, :c, :pr)
    ");
    $stmt->execute([
        'n' => $nombre,
        'd' => $descripcion,
        'db' => $descripcion_breve,
        'p' => $precio,
        's' => $stock_minimo,
        'c' => $categoria_id,
        'pr' => $proveedor_id
    ]);
}

// Mostrar todos los productos
$productos = $pdo->query("
    SELECT id, nombre, descripcion_breve, precio, stock_minimo, categoria_id, proveedor_id
    FROM productos ORDER BY id DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Productos</title>
    <style>
        body { font-family: Arial; background-color: #f7f7f7; text-align: center; }
        table { margin: 20px auto; border-collapse: collapse; width: 90%; }
        th, td { border: 1px solid #ccc; padding: 8px; }
        th { background: #007bff; color: white; }
        input, textarea { width: 90%; padding: 8px; margin: 4px 0; }
        button { background: #007bff; color: white; border: none; padding: 8px 12px; border-radius: 5px; cursor: pointer; }
        button:hover { background: #0056b3; }
    </style>
</head>
<body>
    <h2>Gestión de Productos</h2>

    <form method="POST">
        <input type="text" name="nombre" placeholder="Nombre del producto" required><br>
        <textarea name="descripcion_breve" placeholder="Descripción breve"></textarea><br>
        <textarea name="descripcion" placeholder="Descripción detallada"></textarea><br>
        <input type="number" step="0.01" name="precio" placeholder="Precio" required><br>
        <input type="number" name="stock_minimo" placeholder="Stock mínimo" required><br>
        <input type="number" name="categoria_id" placeholder="ID Categoría"><br>
        <input type="number" name="proveedor_id" placeholder="ID Proveedor"><br>
        <button type="submit">Agregar producto</button>
    </form>

    <h3>Listado de productos</h3>
    <table>
        <tr>
            <th>ID</th><th>Nombre</th><th>Descripción breve</th>
            <th>Precio</th><th>Stock mínimo</th>
            <th>Categoría</th><th>Proveedor</th>
        </tr>
        <?php foreach ($productos as $p): ?>
            <tr>
                <td><?= $p['id'] ?></td>
                <td><?= htmlspecialchars($p['nombre']) ?></td>
                <td><?= htmlspecialchars($p['descripcion_breve']) ?></td>
                <td>$<?= number_format($p['precio'], 2) ?></td>
                <td><?= $p['stock_minimo'] ?></td>
                <td><?= $p['categoria_id'] ?></td>
                <td><?= $p['proveedor_id'] ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <a href="index.php">⬅ Volver al panel</a>
</body>
</html>
