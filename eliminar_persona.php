<?php
// eliminar_persona.php

define('ABSPATH', true);
require_once 'includes/init.php';
require_once 'includes/auth.php';

header('Content-Type: application/json');

if ($_SESSION['user_role'] != 1 && $_SESSION['user_role'] != 2) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
$id = $input['id'] ?? 0;

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID inválido']);
    exit();
}

try {
    $stmt_check = $conn->prepare("SELECT id, nombres, apellido_paterno FROM personas WHERE id = ? AND estado = 1");
    $stmt_check->execute([$id]);
    $persona = $stmt_check->fetch();

    if (!$persona) {
        echo json_encode(['success' => false, 'message' => 'Persona no encontrada']);
        exit();
    }

    $stmt_update = $conn->prepare("UPDATE personas SET estado = 0 WHERE id = ?");
    $stmt_update->execute([$id]);

    $stmt_log = $conn->prepare("INSERT INTO logs (id_registro, accion, detalle, fecha) VALUES (?, 'eliminar', ?, NOW())");
    $detalle = "Persona {$persona['nombres']} {$persona['apellido_paterno']} eliminada por {$_SESSION['user_name']}";
    $stmt_log->execute([$id, $detalle]);

    echo json_encode(['success' => true, 'message' => 'Registro eliminado']);
} catch (PDOException $e) {
    error_log("Error al eliminar persona (ID: $id): " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error al eliminar']);
}