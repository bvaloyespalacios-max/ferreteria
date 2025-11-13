function registrarAuditoria($pdo, $usuario_id, $accion, $tabla, $registro_id = null, $descripcion = null){
    $stmt = $pdo->prepare("INSERT INTO auditoria (usuario_id, accion, tabla, registro_id, descripcion) VALUES (:usuario_id, :accion, :tabla, :registro_id, :descripcion)");
    $stmt->execute([
        ':usuario_id' => $usuario_id,
        ':accion' => $accion,
        ':tabla' => $tabla,
        ':registro_id' => $registro_id,
        ':descripcion' => $descripcion
    ]);
}
