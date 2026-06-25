<?php
// guardar_plantilla.php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

define('ABSPATH', true);
require_once 'includes/init.php';

// ✅ Verificación manual de sesión (sin redirigir a login)
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesión expirada. Por favor, inicia sesión nuevamente.']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

// Validación de datos
if (!isset($input['nombre']) || empty(trim($input['nombre']))) {
    echo json_encode(['success' => false, 'message' => 'El nombre es obligatorio.']);
    exit();
}

if (!isset($input['campos']) || !is_array($input['campos']) || count($input['campos']) === 0) {
    echo json_encode(['success' => false, 'message' => 'Debe agregar al menos un campo.']);
    exit();
}

try {
    $nombre = trim($input['nombre']);
    $config_json = json_encode($input, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    if (!empty($input['id'])) {
        // Actualizar
        $stmt = $conn->prepare("UPDATE plantillas_impresion SET nombre = ?, configuracion = ?, fecha_actualizacion = NOW() WHERE id = ?");
        $stmt->execute([$nombre, $config_json, $input['id']]);
        $id = $input['id'];
        $accion = 'actualizó';
    } else {
        // Insertar
        $stmt = $conn->prepare("INSERT INTO plantillas_impresion (nombre, configuracion, fecha_creacion, fecha_actualizacion) VALUES (?, ?, NOW(), NOW())");
        $stmt->execute([$nombre, $config_json]);
        $id = $conn->lastInsertId();
        $accion = 'creó';
    }

    // Registrar en logs
    $stmt_log = $conn->prepare("INSERT INTO logs (id_registro, accion, detalle, fecha) VALUES (?, ?, ?, NOW())");
    $stmt_log->execute([
        $_SESSION['user_id'],
        'PLANTILLA_' . ($accion === 'creó' ? 'CREADA' : 'ACTUALIZADA'),
        'El usuario ' . ($_SESSION['user_name'] ?? 'Desconocido') . ' ' . $accion . ' la plantilla ID: ' . $id
    ]);

    echo json_encode(['success' => true, 'id' => $id]);
} catch (Exception $e) {
    error_log("Error al guardar plantilla: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor.']);
}