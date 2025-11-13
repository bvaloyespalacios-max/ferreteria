<?php
// register.php - Registro con opción (controlada) para crear administradores
session_start();
require 'conexion.php';

// Cambia este valor por un código seguro que solo tú conozcas
// Si prefieres no usar código, deja la variable en cadena vacía ''.
// Ej: $ADMIN_KEY = 'miCodigoSecreto123';
$ADMIN_KEY = 'ADMIN_SECRET_123';

$mensaje = "";
$exito = "";

// Comprobar si ya existe al menos un administrador en la base de datos
try {
    $stmt = $pdo->query("SELECT COUNT(*) AS cnt FROM usuarios WHERE rol = 'administrador'");
    $res = $stmt->fetch();
    $hayAdmin = ($res && intval($res['cnt']) > 0);
} catch (PDOException $e) {
    // En caso que la tabla no exista o similar, asumimos que no hay admin
    $hayAdmin = false;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $es_admin_checked = isset($_POST['es_admin']) && $_POST['es_admin'] === '1';
    $admin_code = trim($_POST['admin_code'] ?? '');

    if ($nombre === '' || $email === '' || $password === '' || $confirm_password === '') {
        $mensaje = "Por favor complete todos los campos.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensaje = "Ingrese un correo válido.";
    } elseif ($password !== $confirm_password) {
        $mensaje = "Las contraseñas no coinciden.";
    } else {
        // Verificar que no exista el email
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        if ($stmt->fetch()) {
            $mensaje = "⚠️ El correo '{$email}' ya está registrado.";
        } else {
            // Determinar rol
            $rol = 'usuario'; // por defecto
            if ($es_admin_checked) {
                // Si NO hay admin en la BD, permitimos crear el primero sin código
                if (!$hayAdmin) {
                    $rol = 'administrador';
                } else {
                    // Si ya hay admin, requerimos el código secreto
                    if ($ADMIN_KEY !== '' && hash_equals($ADMIN_KEY, $admin_code)) {
                        $rol = 'administrador';
                    } else {
                        $mensaje = "Código de administrador inválido. No se creó como administrador.";
                    }
                }
            }

            // Si no hubo error en validación de rol, insertar usuario
            if ($mensaje === '') {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                try {
                    $stmt = $pdo->prepare("
                        INSERT INTO usuarios (nombre, email, password_hash, estado, fecha_registro, rol, intentos_fallidos)
                        VALUES (:n, :e, :p, TRUE, NOW(), :r, 0)
                        RETURNING id
                    ");
                    $stmt->execute([
                        'n' => $nombre,
                        'e' => $email,
                        'p' => $password_hash,
                        'r' => $rol
                    ]);
                    $nuevoId = $stmt->fetchColumn();

                    if ($nuevoId) {
                        $exito = "✅ Registro exitoso. Ahora puedes iniciar sesión.";
                        // Si quieres iniciar sesión automáticamente:
                        // $_SESSION['user_id'] = $nuevoId;
                        // $_SESSION['user_name'] = $nombre;
                        // $_SESSION['user_rol'] = $rol;
                        // header("Location: " . ($rol === 'administrador' ? 'admin/index.php' : 'usuario/index.php')); exit;
                    } else {
                        $mensaje = "Error al crear el usuario. Intente nuevamente.";
                    }
                } catch (PDOException $e) {
                    $mensaje = "Error en la base de datos: " . $e->getMessage();
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8" />
    <title>Registro | Bodega Ferretería</title>
    <style>
        body { font-family: Arial; background:#f4f6f8; display:flex; justify-content:center; align-items:center; height:100vh; margin:0; }
        .box { background:white; padding:30px; border-radius:8px; box-shadow:0 4px 16px rgba(0,0,0,0.08); width:360px; }
        h2 { margin-top:0; color:#333; }
        input[type="text"], input[type="email"], input[type="password"] {
            width:100%; padding:10px; margin:8px 0; border:1px solid #ccc; border-radius:6px;
        }
        label { display:block; margin-top:10px; font-size:0.9rem; color:#333; }
        .row { display:flex; align-items:center; gap:8px; margin-top:10px; }
        .btn { width:100%; background:#28a745; color:white; padding:10px; border:none; border-radius:6px; cursor:pointer; margin-top:12px; }
        .btn:hover { background:#218838; }
        .small-link { display:block; text-align:center; margin-top:12px; color:#007bff; text-decoration:none; }
        .mensaje { color: #b02a37; margin-top:10px; text-align:center; }
        .exito { color: #0f5132; margin-top:10px; text-align:center; }
        .admin-code { margin-top:8px; display:none; }
    </style>
    <script>
        function toggleAdminCode() {
            const cb = document.getElementById('es_admin');
            const campo = document.getElementById('admin_code_field');
            if (cb.checked) campo.style.display = 'block'; else campo.style.display = 'none';
        }
        // aseguramos el estado al cargar
        window.addEventListener('DOMContentLoaded', () => {
            toggleAdminCode();
        });
    </script>
</head>
<body>
    <div class="box">
        <h2>Registro</h2>

        <?php if ($mensaje): ?>
            <div class="mensaje"><?= htmlspecialchars($mensaje) ?></div>
        <?php endif; ?>

        <?php if ($exito): ?>
            <div class="exito"><?= htmlspecialchars($exito) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <label>Nombre completo</label>
            <input type="text" name="nombre" required value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>">

            <label>Correo electrónico</label>
            <input type="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

            <label>Contraseña</label>
            <input type="password" name="password" required>

            <label>Confirmar contraseña</label>
            <input type="password" name="confirm_password" required>

            <div class="row" style="margin-top:12px;">
                <input type="checkbox" id="es_admin" name="es_admin" value="1" onclick="toggleAdminCode()"
                    <?= isset($_POST['es_admin']) ? 'checked' : '' ?>>
                <label for="es_admin" style="margin:0; cursor:pointer;">Registrar como Administrador</label>
            </div>

            <div id="admin_code_field" class="admin-code">
                <label for="admin_code">Código de administrador (si ya hay admin)</label>
                <input type="text" id="admin_code" name="admin_code" placeholder="Ingresa el código si aplica">
                <small style="color:#666;">Si no existe un administrador en la base de datos, no hace falta código para el primer admin.</small>
            </div>

            <button class="btn" type="submit">Registrarme</button>
        </form>

        <a class="small-link" href="login.php">¿Ya tienes cuenta? Inicia sesión</a>
    </div>
</body>
</html>
