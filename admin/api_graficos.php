<?php
// admin/api_graficos.php
require_once '../includes/init.php';

header('Content-Type: application/json');

$filtros = [];

$sqlBase = "FROM personas p 
           JOIN registro r ON p.id = r.id_persona 
           JOIN categoria c ON p.id_categoria = c.id 
           WHERE p.estado = 1";

$where = "";
$params = [];

// Filtrar por fecha (requiere campo en registro)
if (!empty($_POST['fecha'])) {
    $where .= " AND DATE(r.fecha_registro) = ?";
    $params[] = $_POST['fecha'];
}
if (!empty($_POST['categoria'])) {
    $where .= " AND p.id_categoria = ?";
    $params[] = $_POST['categoria'];
}
if (!empty($_POST['empresa'])) {
    $where .= " AND p.empresa = ?";
    $params[] = $_POST['empresa'];
}
if (isset($_POST['impreso']) && in_array($_POST['impreso'], ['0','1'])) {
    $where .= " AND r.impreso = ?";
    $params[] = $_POST['impreso'];
}

// Categorías
$stmt = $conn->prepare("SELECT c.categoria, COUNT(*) as total {$sqlBase} {$where} GROUP BY c.categoria");
$stmt->execute($params);
$categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Empresas
$stmt = $conn->prepare("SELECT p.empresa, COUNT(*) as total {$sqlBase} {$where} GROUP BY p.empresa ORDER BY total DESC");
$stmt->execute($params);
$empresas = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['categorias' => $categorias, 'empresas' => $empresas]);