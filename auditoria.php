<?php
function registrarAuditoria($pdo, $accion, $detalle = null) {
    if (!isset($_SESSION)) session_start();

    $usuario_id = $_SESSION['user_id'] ?? 0;
    $usuario_nombre = $_SESSION['user_name'] ?? 'Invitado';
    $rol = $_SESSION['user_rol'] ?? 'Invitado';
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'Desconocida';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Desconocido';

    try {
        $stmt = $pdo->prepare("
            INSERT INTO auditoria (usuario_id, usuario_nombre, rol, accion, detalle, ip, user_agent)
            VALUES (:uid, :uname, :rol, :accion, :detalle, :ip, :ua)
        ");
        $stmt->execute([
            ':uid' => $usuario_id,
            ':uname' => $usuario_nombre,
            ':rol' => $rol,
            ':accion' => $accion,
            ':detalle' => $detalle,
            ':ip' => $ip,
            ':ua' => $user_agent
        ]);
    } catch (PDOException $e) {
        // Opcional: log interno si falla la auditoría
        error_log("Error auditoría: " . $e->getMessage());
    }
}
?>
