<?php
define('ABSPATH', true);
require_once __DIR__ . '/includes/init.php';

if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest') {
    http_response_code(403);
    exit('Acceso no permitido');
}

$id_documento = isset($_POST['id_documento']) ? intval($_POST['id_documento']) : 0;
$nro_documento = isset($_POST['nro_documento']) ? trim($_POST['nro_documento']) : '';

if ($id_documento <= 0 || empty($nro_documento)) {
    echo json_encode(['existe' => false]);
    exit();
}

try {
    $stmt = $conn->prepare("SELECT 1 FROM personas WHERE id_documento = ? AND nro_documento = ? LIMIT 1");
    $stmt->execute([$id_documento, $nro_documento]);
    $existe = (bool) $stmt->fetchColumn();
    echo json_encode(['existe' => $existe]);
} catch (PDOException $e) {
    error_log("Error en verificar_documento.php: " . $e->getMessage());
    echo json_encode(['existe' => false]);
}