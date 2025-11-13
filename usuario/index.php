<?php
session_start();
require '../conexion.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Cerrar sesión
if(isset($_GET['logout'])){
    session_destroy();
    header("Location: ../login.php");
    exit;
}

// Agregar productos al carrito
if(isset($_POST['add_to_cart'])){
    $producto_id = intval($_POST['producto_id']);
    $cantidad = max(1,intval($_POST['cantidad']));
    if(isset($_SESSION['cart'][$producto_id])){
        $_SESSION['cart'][$producto_id] += $cantidad;
    }else{
        $_SESSION['cart'][$producto_id] = $cantidad;
    }
}

// Actualizar carrito
if(isset($_POST['update_cart'])){
    foreach($_POST['cantidad'] as $producto_id => $cant){
        $cant = max(0,intval($cant));
        if($cant==0){
            unset($_SESSION['cart'][$producto_id]);
        }else{
            $_SESSION['cart'][$producto_id] = $cant;
        }
    }
}

// Finalizar compra
if(isset($_POST['finalizar_compra']) && !empty($_SESSION['cart'])){
    $bodega_id = intval($_POST['bodega_id']);
    $metodo_pago = $_POST['metodo_pago'];
    $codigo_recibo = 'R-' . rand(1000,9999);
    $fecha = date('Y-m-d H:i:s');

    $total = 0;
    $productos_ids = array_keys($_SESSION['cart']);
    $stmt = $pdo->prepare("SELECT id, precio FROM productos WHERE id IN (".implode(',', $productos_ids).")");
    $stmt->execute();
    $productos = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    foreach($_SESSION['cart'] as $pid => $cant){
        if(isset($productos[$pid])){
            $total += $productos[$pid] * $cant;
        } else {
            unset($_SESSION['cart'][$pid]);
        }
    }

    $stmt = $pdo->prepare("INSERT INTO pedidos (usuario_id, total, bodega_id, codigo_recibo, fecha_pedido, metodo_pago) 
        VALUES (:usuario_id, :total, :bodega_id, :codigo_recibo, :fecha_pedido, :metodo_pago) RETURNING id");
    $stmt->execute([
        ':usuario_id'=>$user_id,
        ':total'=>$total,
        ':bodega_id'=>$bodega_id,
        ':codigo_recibo'=>$codigo_recibo,
        ':fecha_pedido'=>$fecha,
        ':metodo_pago'=>$metodo_pago
    ]);
    $pedido_id = $stmt->fetchColumn();

    $stmt = $pdo->prepare("INSERT INTO pedidos_detalle (pedido_id, producto_id, cantidad, precio) 
                           VALUES (:pedido_id, :producto_id, :cantidad, :precio)");
    foreach($_SESSION['cart'] as $pid => $cant){
        if(isset($productos[$pid])){
            $stmt->execute([
                ':pedido_id'=>$pedido_id,
                ':producto_id'=>$pid,
                ':cantidad'=>$cant,
                ':precio'=>$productos[$pid]
            ]);
        }
    }

    $_SESSION['cart'] = [];
    header("Location: recibo.php?id=$pedido_id");
    exit;
}

// Categorías
$categorias = $pdo->query("SELECT * FROM categorias")->fetchAll(PDO::FETCH_ASSOC);
$filtro_categoria = isset($_GET['categoria']) ? intval($_GET['categoria']) : 0;
if($filtro_categoria){
    $stmt = $pdo->prepare("SELECT * FROM productos WHERE categoria_id = :cat");
    $stmt->execute([':cat'=>$filtro_categoria]);
    $productos = $stmt->fetchAll();
}else{
    $productos = $pdo->query("SELECT * FROM productos")->fetchAll();
}

// Bodegas
$bodegas = $pdo->query("SELECT * FROM bodegas")->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Tienda | Usuario</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
body { font-family:'Poppins', sans-serif; background:#f4f4f9; margin:0; padding:0; }
a { text-decoration:none; }
</style>
</head>
<body>

<header class="bg-blue-600 text-white p-5 flex justify-between items-center flex-wrap">
    <h1 class="text-2xl font-bold">Mi Bodega</h1>
    <div class="text-right">
        <span>Bienvenido, <?= htmlspecialchars($_SESSION['user_name'] ?? 'Usuario') ?></span><br>
        <small>Rol: <?= htmlspecialchars($_SESSION['user_rol'] ?? 'Usuario') ?></small><br>
        <a href="?logout=1" class="inline-block mt-1 px-3 py-1 border border-white rounded hover:bg-white hover:text-blue-600 transition">Cerrar sesión</a>
    </div>
</header>

<div class="max-w-6xl mx-auto p-6">
    <h2 class="text-xl font-semibold mb-3">Filtrar por Categoría</h2>
    <div class="mb-6 space-x-3">
        <a href="index.php" class="bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700">Todas</a>
        <?php foreach($categorias as $cat): ?>
            <a href="index.php?categoria=<?= $cat['id'] ?>" class="bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700"><?= htmlspecialchars($cat['nombre']) ?></a>
        <?php endforeach; ?>
    </div>

    <h2 class="text-xl font-semibold mb-4">Productos Disponibles</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
        <?php 
        $logos = [1=>'🛠️',2=>'🏗️',3=>'💡',4=>'🔧'];
        foreach($productos as $p): 
            $logo = $logos[$p['categoria_id']] ?? '📦';
        ?>
        <div class="bg-white rounded-lg shadow-md p-4 hover:shadow-lg transition">
            <div class="text-5xl text-center mb-2"><?= $logo ?></div>
            <h3 class="text-blue-600 font-bold"><?= htmlspecialchars($p['nombre']) ?></h3>
            <p class="text-sm mb-2"><?= htmlspecialchars($p['descripcion_breve']) ?></p>
            <p class="font-semibold mb-3">Precio: $<?= number_format($p['precio'],2) ?></p>
            <form method="POST" class="flex justify-between items-center">
                <input type="hidden" name="producto_id" value="<?= $p['id'] ?>">
                <input type="number" name="cantidad" value="1" min="1" class="w-16 border rounded px-2 py-1">
                <button type="submit" name="add_to_cart" class="bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700">Agregar</button>
            </form>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if(!empty($_SESSION['cart'])): ?>
    <div class="bg-white rounded-lg shadow-md mt-10 p-5">
        <h2 class="text-xl font-bold mb-4">Tu Carrito</h2>
        <form method="POST">
            <table class="w-full text-sm border-collapse mb-4">
                <thead>
                    <tr class="bg-blue-600 text-white">
                        <th class="p-2 text-left">Producto</th>
                        <th class="p-2">Cantidad</th>
                        <th class="p-2">Precio</th>
                        <th class="p-2">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $total=0;
                    $ids = array_keys($_SESSION['cart']);
                    $stmt=$pdo->query("SELECT id,nombre,precio FROM productos WHERE id IN(".implode(',',$ids).")");
                    $items = $stmt->fetchAll();
                    foreach($items as $item):
                        $cant = $_SESSION['cart'][$item['id']];
                        $subtotal = $item['precio']*$cant;
                        $total+=$subtotal;
                    ?>
                    <tr class="border-b">
                        <td class="p-2"><?= htmlspecialchars($item['nombre']) ?></td>
                        <td class="p-2"><input type="number" name="cantidad[<?= $item['id'] ?>]" value="<?= $cant ?>" min="0" class="border rounded px-2 py-1 w-16"></td>
                        <td class="p-2">$<?= number_format($item['precio'],2) ?></td>
                        <td class="p-2">$<?= number_format($subtotal,2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p class="font-semibold text-right mb-3">Total: $<?= number_format($total,2) ?></p>
            <button type="submit" name="update_cart" class="bg-blue-600 text-white px-4 py-1 rounded hover:bg-blue-700">Actualizar Carrito</button>
        </form>

        <h3 class="text-lg font-bold mt-6 mb-2">Finalizar Compra</h3>
        <form method="POST" class="space-x-3">
            <select name="bodega_id" required class="border rounded px-2 py-1">
                <?php foreach($bodegas as $b): ?>
                <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="metodo_pago" required class="border rounded px-2 py-1">
                <option value="efectivo">Efectivo</option>
                <option value="tarjeta">Tarjeta</option>
                <option value="transferencia">Transferencia</option>
            </select>
            <button type="submit" name="finalizar_compra" class="bg-green-600 text-white px-4 py-1 rounded hover:bg-green-700">Pagar</button>
        </form>
    </div>
    <?php endif; ?>
</div>

<!-- CHATBOT -->
<div id="chatbot" class="fixed bottom-4 right-4">
  <div id="chatbox" class="hidden bg-white w-80 h-96 shadow-lg rounded-lg flex flex-col">
    <div class="bg-blue-600 text-white px-4 py-2 rounded-t-lg flex justify-between items-center">
      <span class="font-bold">Asistente Virtual 🤖</span>
      <button onclick="toggleChat()" class="text-white font-bold">✖</button>
    </div>
    <div id="chat-messages" class="flex-1 p-3 overflow-y-auto text-sm"></div>
    <div class="p-3 border-t">
      <input id="chat-input" type="text" placeholder="Escribe algo..." class="border rounded w-full px-2 py-1" onkeydown="if(event.key==='Enter') sendMessage()">
    </div>
  </div>
  <button id="chat-toggle" onclick="toggleChat()" class="bg-blue-600 text-white p-3 rounded-full shadow-lg hover:bg-blue-700">💬</button>
</div>

<script>
function toggleChat(){
  document.getElementById('chatbox').classList.toggle('hidden');
}

function appendMessage(sender, text){
  const div = document.createElement('div');
  div.className = "mb-2";
  div.innerHTML = `<strong>${sender}:</strong> ${text}`;
  document.getElementById('chat-messages').appendChild(div);
  document.getElementById('chat-messages').scrollTop = document.getElementById('chat-messages').scrollHeight;
}

async function sendMessage(){
  const input = document.getElementById('chat-input');
  const msg = input.value.trim();
  if(!msg) return;
  appendMessage('🧑‍💻 Tú', msg);
  input.value = '';

  try {
    const res = await fetch('chatbot.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ message: msg })
    });
    const data = await res.json();
    appendMessage('🤖 Bot', data.reply);
  } catch (error) {
    appendMessage('🤖 Bot', 'Error al conectar con el asistente.');
  }
}
</script>

</body>
</html>
