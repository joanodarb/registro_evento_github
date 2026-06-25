<?php
// admin/eliminar_plantilla.php

define('ABSPATH', true);
require_once '../includes/init.php';
require_once '../includes/auth.php';

if (!isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Acceso no permitido']);
    exit();
}

// Leer datos de JSON (AJAX)
$input = json_decode(file_get_contents('php://input'), true);
$id = isset($input['id']) ? intval($input['id']) : 0;

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID inválido']);
    exit();
}

try {
    // Verificar si la plantilla está en uso
    $stmt_check = $conn->prepare("SELECT 1 FROM registro WHERE id_plantilla = ? LIMIT 1");
    $stmt_check->execute([$id]);
    if ($stmt_check->fetch()) {
        echo json_encode(['success' => false, 'message' => 'No se puede eliminar: la plantilla está en uso en registros.']);
        exit();
    }

    $stmt = $conn->prepare("DELETE FROM plantillas_impresion WHERE id = ?");
    $result = $stmt->execute([$id]);

    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Plantilla eliminada correctamente']);
    } else {
        echo json_encode(['success' => false, 'message' => 'No se pudo eliminar la plantilla']);
    }
} catch (PDOException $e) {
    error_log("Error al eliminar plantilla: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
}