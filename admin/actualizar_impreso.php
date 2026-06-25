<?php
// admin/actualizar_impreso.php

define('ABSPATH', true);
require_once '../includes/init.php';
require_once '../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('Método no permitido');
}

$input = json_decode(file_get_contents('php://input'), true);
$id_persona = $input['id_persona'] ?? 0;

if ($id_persona <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID inválido']);
    exit();
}

try {
    // Asegurar que exista el registro
    $stmt_check = $conn->prepare("SELECT id FROM registro WHERE id_persona = ?");
    $stmt_check->execute([$id_persona]);
    if ($stmt_check->fetch()) {
        $stmt = $conn->prepare("UPDATE registro SET impreso = 1 WHERE id_persona = ?");
        $stmt->execute([$id_persona]);
    } else {
        $stmt = $conn->prepare("INSERT INTO registro (id_persona, impreso) VALUES (?, 1)");
        $stmt->execute([$id_persona]);
    }

    // Registrar en logs
    $stmt_log = $conn->prepare("INSERT INTO registros_impresion (id_registro, usuario) VALUES (?, ?)");
    $stmt_log->execute([$id_persona, $_SESSION['user_name']]);

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    error_log("Error al actualizar impreso: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al actualizar']);
}