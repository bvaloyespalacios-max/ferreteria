<?php
session_start();
require_once '../autenticacion.php';
require_once '../conexion.php';

// Verificar que el usuario esté autenticado y sea administrador
if (!isset($_SESSION['user_rol']) || $_SESSION['user_rol'] !== 'administrador') {
    header('Location: ../usuario/index.php');
    exit;
}

// --- FUNCIÓN PARA OBTENER REGISTROS DE AUDITORÍA ---
function getAuditoria($pdo) {
    try {
        $stmt = $pdo->query("
            SELECT a.id, u.nombre AS usuario, a.accion, a.fecha
            FROM public.audit_log a
            LEFT JOIN public.usuarios u ON a.usuario_id = u.id
            ORDER BY a.fecha DESC
            LIMIT 20
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        echo "<p class='text-red-500 font-semibold'>⚠️ Error cargando auditoría: " . htmlspecialchars($e->getMessage()) . "</p>";
        return [];
    }
}

// Datos de ejemplo para las gráficas (puedes reemplazar con consultas reales)
$totalUsuarios = $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
$totalProductos = $pdo->query("SELECT COUNT(*) FROM productos")->fetchColumn();
$totalAcciones = $pdo->query("SELECT COUNT(*) FROM audit_log")->fetchColumn();

// Auditoría
$auditoria = getAuditoria($pdo);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel de Administración</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-100">

    <!-- Header -->
    <header class="bg-blue-600 text-white p-4 flex justify-between items-center shadow-md">
        <h1 class="text-2xl font-bold">Panel de Administración</h1>
        <div>
            <span class="mr-4">👤 <?= htmlspecialchars($_SESSION['user_name']) ?> (<?= htmlspecialchars($_SESSION['user_rol']) ?>)</span>
            <a href="../logout.php" class="bg-red-500 hover:bg-red-600 px-3 py-2 rounded">Cerrar sesión</a>
        </div>
    </header>

    <!-- Dashboard -->
    <main class="p-6 max-w-7xl mx-auto">
        <h2 class="text-xl font-semibold mb-4">Resumen General</h2>

        <!-- Tarjetas resumen -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white shadow rounded-lg p-6 text-center">
                <h3 class="text-gray-500 text-sm">Usuarios</h3>
                <p class="text-3xl font-bold text-blue-600"><?= $totalUsuarios ?></p>
            </div>
            <div class="bg-white shadow rounded-lg p-6 text-center">
                <h3 class="text-gray-500 text-sm">Productos</h3>
                <p class="text-3xl font-bold text-green-600"><?= $totalProductos ?></p>
            </div>
            <div class="bg-white shadow rounded-lg p-6 text-center">
                <h3 class="text-gray-500 text-sm">Acciones Registradas</h3>
                <p class="text-3xl font-bold text-purple-600"><?= $totalAcciones ?></p>
            </div>
        </div>

        <!-- Gráficas -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <div class="bg-white shadow-lg rounded-lg p-6">
                <h3 class="text-lg font-semibold mb-2">Usuarios vs Productos</h3>
                <canvas id="barChart"></canvas>
            </div>
            <div class="bg-white shadow-lg rounded-lg p-6">
                <h3 class="text-lg font-semibold mb-2">Distribución de Datos</h3>
                <canvas id="pieChart"></canvas>
            </div>
        </div>

        <!-- Tabla de Auditoría -->
        <h2 class="text-xl font-semibold mb-3">Últimos Movimientos</h2>
        <div class="overflow-x-auto bg-white rounded-lg shadow">
            <table class="min-w-full text-sm text-left">
                <thead class="bg-blue-600 text-white">
                    <tr>
                        <th class="px-4 py-2">ID</th>
                        <th class="px-4 py-2">Usuario</th>
                        <th class="px-4 py-2">Acción</th>
                        <th class="px-4 py-2">Fecha</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($auditoria)): ?>
                        <?php foreach ($auditoria as $fila): ?>
                            <tr class="border-b hover:bg-gray-100">
                                <td class="px-4 py-2"><?= htmlspecialchars($fila['id']) ?></td>
                                <td class="px-4 py-2"><?= htmlspecialchars($fila['usuario'] ?? 'Desconocido') ?></td>
                                <td class="px-4 py-2"><?= htmlspecialchars($fila['accion']) ?></td>
                                <td class="px-4 py-2"><?= htmlspecialchars($fila['fecha']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" class="text-center py-3 text-gray-500">No hay registros en la auditoría.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <!-- Gráficas JS -->
    <script>
        const barCtx = document.getElementById('barChart').getContext('2d');
        new Chart(barCtx, {
            type: 'bar',
            data: {
                labels: ['Usuarios', 'Productos', 'Acciones'],
                datasets: [{
                    label: 'Cantidad',
                    data: [<?= $totalUsuarios ?>, <?= $totalProductos ?>, <?= $totalAcciones ?>],
                    backgroundColor: ['#3b82f6', '#22c55e', '#a855f7']
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } }
            }
        });

        const pieCtx = document.getElementById('pieChart').getContext('2d');
        new Chart(pieCtx, {
            type: 'pie',
            data: {
                labels: ['Usuarios', 'Productos', 'Acciones'],
                datasets: [{
                    data: [<?= $totalUsuarios ?>, <?= $totalProductos ?>, <?= $totalAcciones ?>],
                    backgroundColor: ['#3b82f6', '#22c55e', '#a855f7']
                }]
            },
            options: { responsive: true }
        });
    </script>

</body>
</html>
