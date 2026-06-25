<?php
// admin/server_processing_accesos.php
require_once '../includes/init.php';

$draw = intval($_POST['draw'] ?? 1);
$start = intval($_POST['start'] ?? 0);
$length = intval($_POST['length'] ?? 10);
$search = trim($_POST['search']['value'] ?? '');
$order_dir = $_POST['order'][0]['dir'] ?? 'asc';
$column_idx = intval($_POST['order'][0]['column'] ?? 9);

// Mapeo de columnas
$columns = [
    0 => 'p.id',
    1 => 'CONCAT(p.nombres, " ", p.apellido_paterno)',
    2 => 'c.categoria',
    3 => 'd.des_documento',
    4 => 'p.empresa',
    5 => 'p.cargo',
    6 => 'p.telefono',
    7 => 'p.email',
    8 => 'p.pais',
    9 => 'a.fecha_acceso',
    10 => 'a.usuario'
];
$order_column = $columns[$column_idx] ?? 'a.fecha_acceso';

$sql = "SELECT 
    p.id,
    p.nombres,
    p.apellido_paterno,
    p.apellido_materno,
    p.empresa,
    p.cargo,
    p.telefono,
    p.email,
    p.pais,
    c.categoria,
    d.des_documento,
    a.fecha_acceso,
    a.usuario
FROM acceso a
JOIN registro r ON a.id_registro = r.id
JOIN personas p ON r.id_persona = p.id
JOIN categoria c ON p.id_categoria = c.id
JOIN documento d ON p.id_documento = d.id";

$where = " WHERE p.estado = 1 ";
$params = [];

// Búsqueda global
if (!empty($search)) {
    $where .= " AND (
        p.nombres LIKE ? OR 
        p.apellido_paterno LIKE ? OR 
        p.apellido_materno LIKE ? OR 
        p.empresa LIKE ? OR
        p.cargo LIKE ? OR
        p.pais LIKE ? OR
        a.usuario LIKE ?
    ) ";
    $search_param = '%' . $search . '%';
    $params = array_fill(0, 7, $search_param);
}

// Filtros adicionales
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

// Total registros
$total_stmt = $conn->query("SELECT COUNT(*) FROM acceso a JOIN registro r ON a.id_registro = r.id JOIN personas p ON r.id_persona = p.id WHERE p.estado = 1");
$total_records = $total_stmt->fetchColumn();

// Total filtrado
$filtered_sql = "SELECT COUNT(*) " . substr($sql, strpos($sql, 'FROM')) . " $where";
$filtered_stmt = $conn->prepare($filtered_sql);
$filtered_stmt->execute($params);
$total_filtered = $filtered_stmt->fetchColumn();

// Consulta final
$order_sql = " ORDER BY $order_column $order_dir ";
$limit = " LIMIT $start, $length ";
$final_sql = $sql . $where . $order_sql . $limit;

$stmt = $conn->prepare($final_sql);
$stmt->execute($params);

$data = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $data[] = [
        $row['id'],
        htmlspecialchars($row['nombres'] . ' ' . $row['apellido_paterno'] . ' ' . ($row['apellido_materno'] ?? '')),
        htmlspecialchars($row['categoria']),
        htmlspecialchars($row['des_documento'] . ': ' . $row['nro_documento'] ?? ''),
        htmlspecialchars($row['empresa'] ?? ''),
        htmlspecialchars($row['cargo'] ?? ''),
        htmlspecialchars($row['telefono'] ?? ''),
        htmlspecialchars($row['email'] ?? ''),
        htmlspecialchars($row['pais'] ?? ''),
        htmlspecialchars($row['fecha_acceso']),
        htmlspecialchars($row['usuario'] ?? '')
    ];
}

echo json_encode([
    'draw' => $draw,
    'recordsTotal' => $total_records,
    'recordsFiltered' => $total_filtered,
    'data' => $data
]);