<?php
// admin/api_graficos_accesos.php
require_once '../includes/init.php';

header('Content-Type: application/json');

$filtros = [];
$sqlBase = "FROM acceso a 
           JOIN registro r ON a.id_registro = r.id 
           JOIN personas p ON r.id_persona = p.id 
           JOIN categoria c ON p.id_categoria = c.id 
           WHERE p.estado = 1";

$where = "";
$params = [];

// Rango de fechas
if (!empty($_POST['fecha_inicio'])) {
    $where .= " AND DATE(a.fecha_acceso) >= ?";
    $params[] = $_POST['fecha_inicio'];
}
if (!empty($_POST['fecha_fin'])) {
    $where .= " AND DATE(a.fecha_acceso) <= ?";
    $params[] = $_POST['fecha_fin'];
}
if (!empty($_POST['categoria'])) {
    $where .= " AND p.id_categoria = ?";
    $params[] = $_POST['categoria'];
}
if (!empty($_POST['empresa'])) {
    $where .= " AND p.empresa = ?";
    $params[] = $_POST['empresa'];
}
if (!empty($_POST['usuario'])) {
    $where .= " AND a.usuario = ?";
    $params[] = $_POST['usuario'];
}

// Accesos por día
$stmt = $conn->prepare("SELECT DATE(a.fecha_acceso) as fecha, COUNT(*) as total {$sqlBase} {$where} GROUP BY DATE(a.fecha_acceso) ORDER BY fecha DESC LIMIT 10");
$stmt->execute($params);
$acciones_diarias = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Por categoría
$stmt = $conn->prepare("SELECT c.categoria, COUNT(*) as total {$sqlBase} {$where} GROUP BY c.categoria");
$stmt->execute($params);
$por_categoria = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'acciones_diarias' => $acciones_diarias,
    'por_categoria' => $por_categoria
]);