<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require __DIR__ . '/conexion.php'; // ✅ Ruta absoluta recomendada
session_start();

// Mensaje por defecto
$mensaje = null;

// Crear tabla de control de bloqueos (solo se ejecuta si no existe)
$pdo->exec("
CREATE TABLE IF NOT EXISTS intentos_login (
    email VARCHAR(255) PRIMARY KEY,
    intentos INT DEFAULT 0,
    ultimo_intento TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $mensaje = "Por favor, complete todos los campos.";
    } else {
        try {
            // Verificar si el usuario está bloqueado
            $stmt = $pdo->prepare("SELECT intentos, ultimo_intento FROM intentos_login WHERE email = :email");
            $stmt->execute([':email' => $email]);
            $bloqueo = $stmt->fetch();

            $bloqueado = false;
            if ($bloqueo && $bloqueo['intentos'] >= 3) {
                $ultimo = strtotime($bloqueo['ultimo_intento']);
                $ahora = time();
                $minutos_pasados = ($ahora - $ultimo) / 60;

                if ($minutos_pasados < 20) {
                    $bloqueado = true;
                    $restante = 20 - floor($minutos_pasados);
                    $mensaje = "Cuenta bloqueada. Espere {$restante} minutos para volver a intentar.";
                } else {
                    // Reiniciar bloqueo después de 20 minutos
                    $pdo->prepare("UPDATE intentos_login SET intentos = 0 WHERE email = :email")->execute([':email' => $email]);
                }
            }

            if (!$bloqueado) {
                // Buscar usuario activo
                $stmt = $pdo->prepare("SELECT id, nombre, password_hash, rol FROM usuarios WHERE email = :email AND estado = TRUE");
                $stmt->execute([':email' => $email]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password_hash'])) {
                    // ✅ Login correcto: limpiar intentos y crear sesión
                    $pdo->prepare("DELETE FROM intentos_login WHERE email = :email")->execute([':email' => $email]);

                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['nombre'];
                    $_SESSION['user_rol'] = $user['rol'];

                    // 🔁 Redirección según el rol
                    if (strtolower($user['rol']) === 'admin' || strtolower($user['rol']) === 'administrador') {
                        header("Location: admin/index.php"); // ✅ ruta correcta
                    } else {
                        header("Location: usuario/index.php"); // ✅ ruta correcta
                    }
                    exit;
                } else {
                    // ❌ Credenciales incorrectas
                    $pdo->prepare("
                        INSERT INTO intentos_login (email, intentos, ultimo_intento) 
                        VALUES (:email, 1, CURRENT_TIMESTAMP)
                        ON CONFLICT (email) DO UPDATE 
                        SET intentos = intentos_login.intentos + 1, ultimo_intento = CURRENT_TIMESTAMP
                    ")->execute([':email' => $email]);

                    $mensaje = "Correo o contraseña incorrectos.";
                }
            }
        } catch (PDOException $e) {
            $mensaje = "Error en la conexión o consulta: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Iniciar Sesión | Sistema de Inventario</title>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #007bff, #00c6ff);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .login-container {
            background: white;
            padding: 40px 45px;
            border-radius: 15px;
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
            width: 380px;
            text-align: center;
        }
        h1 {
            color: #007bff;
            margin-bottom: 20px;
        }
        label {
            display: block;
            text-align: left;
            margin-top: 10px;
            color: #555;
            font-weight: bold;
        }
        input {
            width: 100%;
            padding: 12px;
            margin-top: 5px;
            border-radius: 8px;
            border: 1px solid #ccc;
            font-size: 14px;
        }
        button {
            margin-top: 20px;
            width: 100%;
            padding: 12px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            transition: 0.3s;
        }
        button:hover {
            background-color: #0056b3;
        }
        .mensaje {
            color: red;
            font-weight: bold;
            margin-bottom: 10px;
        }
        .links {
            margin-top: 15px;
        }
        .links a {
            color: #007bff;
            text-decoration: none;
        }
        .links a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h1>Iniciar Sesión</h1>

        <?php if ($mensaje): ?>
            <p class="mensaje"><?= htmlspecialchars($mensaje) ?></p>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <label for="email">Correo electrónico:</label>
            <input type="email" name="email" id="email" required>

            <label for="password">Contraseña:</label>
            <input type="password" name="password" id="password" required>

            <button type="submit">Ingresar</button>
        </form>

        <div class="links">
            <p><a href="register.php">¿No tienes cuenta? Regístrate</a></p>
        </div>
    </div>
</body>
</html>
