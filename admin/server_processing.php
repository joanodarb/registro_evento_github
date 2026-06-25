<?php
// admin/server_processing.php

define('ABSPATH', true);
require_once '../includes/init.php';
require_once '../includes/auth.php';

// Verificar que sea una solicitud AJAX
if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) != 'xmlhttprequest') {
    http_response_code(403);
    die('Acceso denegado');
}

// Parámetros de DataTables
$draw = intval($_POST['draw'] ?? 1);
$start = intval($_POST['start'] ?? 0);
$length = intval($_POST['length'] ?? 10);
$search = trim($_POST['search']['value'] ?? '');
$order_dir = $_POST['order'][0]['dir'] ?? 'asc';
$column_idx = intval($_POST['order'][0]['column'] ?? 5);

// Mapeo de columnas
$columns = [
    2 => 'p.id',
    3 => 'c.categoria',
    4 => 'd.des_documento',
    5 => 'p.apellido_paterno',
    6 => 'p.apellido_materno',
    7 => 'p.nombres',
    8 => 'p.pais',
    9 => 'p.empresa',
    10 => 'p.cargo',
    11 => 'p.telefono',
    12 => 'p.email',
    13 => 'p.data01',
    14 => 'p.data02',
    15 => 'p.data03',
    16 => 'p.data04',
    17 => 'p.data05'
];

$order_column = $columns[$column_idx] ?? 'p.apellido_paterno';

// Consulta base
$sql = "SELECT 
    p.id,
    p.id_categoria,
    p.id_documento,
    p.nro_documento,
    p.apellido_paterno,
    p.apellido_materno,
    p.nombres,
    p.pais,
    p.empresa,
    p.cargo,
    p.telefono,
    p.email,
    p.data01,
    p.data02,
    p.data03,
    p.data04,
    p.data05,
    c.categoria,
    d.des_documento,
    COALESCE(r.impreso, 0) as impreso
FROM personas p
JOIN categoria c ON p.id_categoria = c.id
JOIN documento d ON p.id_documento = d.id
LEFT JOIN registro r ON p.id = r.id_persona";

// Condición base
$where = " WHERE p.estado = 1 ";
$params = [];

// Búsqueda global
if (!empty($search)) {
    $where .= " AND (
        p.nombres LIKE ? OR 
        p.apellido_paterno LIKE ? OR 
        p.apellido_materno LIKE ? OR 
        p.nro_documento LIKE ? OR
        p.empresa LIKE ? OR
        p.cargo LIKE ? OR
        p.pais LIKE ?
    ) ";
    $search_param = '%' . $search . '%';
    $params = array_fill(0, 7, $search_param);
}

// Orden
$order_sql = " ORDER BY $order_column $order_dir ";

// Total de registros
$total_stmt = $conn->query("SELECT COUNT(*) FROM personas WHERE estado = 1");
$total_records = $total_stmt->fetchColumn();

// Total filtrado
if (!empty($search)) {
    $filtered_sql = "SELECT COUNT(*) FROM personas p 
                     JOIN categoria c ON p.id_categoria = c.id 
                     JOIN documento d ON p.id_documento = d.id 
                     LEFT JOIN registro r ON p.id = r.id_persona $where";
    $filtered_stmt = $conn->prepare($filtered_sql);
    $filtered_stmt->execute($params);
    $total_filtered = $filtered_stmt->fetchColumn();
} else {
    $total_filtered = $total_records;
}

// Consulta final con paginación
$limit = " LIMIT $start, $length ";
$final_sql = $sql . $where . $order_sql . $limit;

$stmt = $conn->prepare($final_sql);
$stmt->execute($params);

$data = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $data[] = [
        $row['impreso'] ? '1' : '0',
        '', // Acciones (se generan en JS)
        $row['id'],
        htmlspecialchars($row['categoria'] ?? ''),
        htmlspecialchars($row['des_documento'] ?? '') . ': ' . htmlspecialchars($row['nro_documento'] ?? ''),
        htmlspecialchars($row['apellido_paterno'] ?? ''),
        htmlspecialchars($row['apellido_materno'] ?? ''),
        htmlspecialchars($row['nombres'] ?? ''),
        htmlspecialchars($row['pais'] ?? ''),
        htmlspecialchars($row['empresa'] ?? ''),
        htmlspecialchars($row['cargo'] ?? ''),
        htmlspecialchars($row['telefono'] ?? ''),
        htmlspecialchars($row['email'] ?? ''),
        htmlspecialchars($row['data01'] ?? ''),
        htmlspecialchars($row['data02'] ?? ''),
        htmlspecialchars($row['data03'] ?? ''),
        htmlspecialchars($row['data04'] ?? ''),
        htmlspecialchars($row['data05'] ?? '')
    ];
}

// Respuesta JSON
echo json_encode([
    'draw' => $draw,
    'recordsTotal' => $total_records,
    'recordsFiltered' => $total_filtered,
    'data' => $data
]);