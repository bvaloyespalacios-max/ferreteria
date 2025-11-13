<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../conexion.php';

$input = file_get_contents("php://input");
$data = json_decode($input, true);
$userMessage = strtolower(trim($data["message"] ?? ""));

$response = "";

if ($userMessage === "") {
    echo json_encode(["reply" => "🤖 Hola, ¿en qué puedo ayudarte hoy?"]);
    exit;
}

if (preg_match('/precio|vale|cuesta|costo|plata|vale el|vale un/i', $userMessage)) {
    preg_match('/(martillo|clavo|cemento|pintura|tornillo|brocha|taladro|alicate|llave)/i', $userMessage, $match);
    if ($match) {
        $producto = strtolower($match[1]);
        $stmt = $pdo->prepare("SELECT nombre, precio FROM productos WHERE LOWER(nombre) LIKE :producto LIMIT 1");
        $stmt->execute([':producto' => "%$producto%"]);
        $prod = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($prod) {
            $response = "💰 El precio del <b>{$prod['nombre']}</b> es de <b>$ {$prod['precio']}</b> pesos.";
        } else {
            $response = "🤖 No encontré ese producto en inventario.";
        }
    } else {
        $response = "🔍 Dime el nombre del producto que deseas consultar.";
    }
}
elseif (preg_match('/tienen|disponible|hay|quedan/i', $userMessage)) {
    preg_match('/(martillo|clavo|cemento|pintura|tornillo|brocha|taladro|alicate|llave)/i', $userMessage, $match);
    if ($match) {
        $producto = strtolower($match[1]);
        $stmt = $pdo->prepare("SELECT nombre, stock FROM productos WHERE LOWER(nombre) LIKE :producto LIMIT 1");
        $stmt->execute([':producto' => "%$producto%"]);
        $prod = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($prod) {
            if ($prod['stock'] > 0) {
                $response = "📦 Sí, tenemos <b>{$prod['stock']}</b> unidades disponibles de <b>{$prod['nombre']}</b>.";
            } else {
                $response = "🚫 Lo siento, no tenemos disponible ese producto ahora.";
            }
        } else {
            $response = "🤖 No encontré ese producto en la base de datos.";
        }
    } else {
        $response = "¿De qué producto quieres saber si hay disponible?";
    }
}
elseif (preg_match('/producto|catálogo|ver|mostrar/i', $userMessage)) {
    $stmt = $pdo->query("SELECT nombre, precio FROM productos LIMIT 6");
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if ($productos) {
        $response = "🧰 Algunos productos disponibles:<br>";
        foreach ($productos as $p) {
            $response .= "• {$p['nombre']} - 💰 $ {$p['precio']}<br>";
        }
    } else {
        $response = "🤖 No hay productos registrados aún.";
    }
}
elseif (preg_match('/pago|pagar|efectivo|tarjeta|transferencia|nequi|daviplata/i', $userMessage)) {
    $response = "💳 Puedes pagar con efectivo, Nequi, Daviplata o transferencia bancaria.";
}
elseif (preg_match('/hora|horario|abren|cierran/i', $userMessage)) {
    $response = "🕒 Nuestro horario es de lunes a sábado de 8:00 a.m. a 6:00 p.m.";
}
elseif (preg_match('/hola|buenas|saludos|hey|ola/i', $userMessage)) {
    $response = "👋 ¡Hola! Soy tu asistente virtual de la ferretería. Pregúntame por precios, disponibilidad o métodos de pago.";
}
else {
    $response = "🤖 No entendí tu pregunta. Puedo ayudarte con:<br>
    - Ver productos 🧰<br>
    - Consultar precios 💰<br>
    - Revisar stock 📦<br>
    - Métodos de pago 💳<br>
    - Horarios de atención 🕒";
}

echo json_encode(["reply" => $response], JSON_UNESCAPED_UNICODE);
?>

