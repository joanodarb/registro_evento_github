<?php
// admin/reporte_registros.php
define('ABSPATH', true);
require_once '../includes/init.php';
require_once '../includes/auth.php';

if ($_SESSION['user_role'] != 1 && $_SESSION['user_role'] != 3) {
    header('Location: acceso_no_permitido.php');
    exit();
}

// === Recibir filtros ===
$fecha_desde = $_GET['fecha_desde'] ?? '';
$fecha_hasta = $_GET['fecha_hasta'] ?? '';
$empresa = $_GET['empresa'] ?? '';
$categoria = $_GET['categoria'] ?? '';

// === Consulta base con filtros ===
$sql = "
    SELECT 
        p.id AS id_persona,
        p.nombres,
        p.apellido_paterno,
        p.apellido_materno,
        p.nro_documento,
        d.des_documento,
        p.pais,
        p.empresa,
        p.cargo,
        p.telefono,
        p.email,
        c.categoria,
        r.fecha_registro,
        r.impreso
    FROM personas p
    JOIN categoria c ON p.id_categoria = c.id
    LEFT JOIN documento d ON p.id_documento = d.id
    LEFT JOIN registro r ON p.id = r.id_persona
    WHERE p.estado = 1
";

$params = [];

// Filtro: fecha desde
if (!empty($fecha_desde)) {
    $sql .= " AND r.fecha_registro >= ?";
    $params[] = $fecha_desde . ' 00:00:00';
}

// Filtro: fecha hasta
if (!empty($fecha_hasta)) {
    $sql .= " AND r.fecha_registro <= ?";
    $params[] = $fecha_hasta . ' 23:59:59';
}

// Filtro: empresa
if (!empty($empresa)) {
    $sql .= " AND p.empresa LIKE ?";
    $params[] = '%' . $empresa . '%';
}

// Filtro: categoría
if (!empty($categoria)) {
    $sql .= " AND c.id = ?";
    $params[] = $categoria;
}

$sql .= " ORDER BY r.fecha_registro DESC";

try {
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error al obtener registros: " . $e->getMessage());
    $registros = [];
    $error = "Error al cargar el reporte. Contacte al administrador.";
}

// Obtener categorías para filtro
$stmt_categorias = $conn->query("SELECT id, categoria FROM categoria ORDER BY categoria");
$categorias = $stmt_categorias->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Registros - <?= APP_NAME ?></title>
    <link rel="icon" href="<?= APP_URL ?>assets/images/favicon.png" type="image/png">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <!-- DataTables CSS -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css"/>
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css"/>

    <style>
        body {
            background: #f4f6f9;
            color: #333;
            font-family: 'Segoe UI', sans-serif;
        }
        header {
            background: #004c99;
            color: white;
            padding: 1rem 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .logo img {
            height: 40px;
        }
        .data-table {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
        .btn-volver {
            background: #6c757d;
            color: white;
            padding: 0.6rem 1.2rem;
            text-decoration: none;
            border-radius: 5px;
            font-size: 0.9rem;
        }
        .btn-volver:hover {
            background: #5a6268;
        }
        .table thead th {
            background: #004c99;
            color: white;
            text-align: center;
        }
        .table td {
            vertical-align: middle;
        }
        .filter-group {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
            border: 1px solid #dee2e6;
            margin-bottom: 1.5rem;
        }
        footer {
            text-align: center;
            padding: 1.5rem;
            color: #6c757d;
            font-size: 0.9rem;
            margin-top: 2rem;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <header>
            <div class="logo">
                <img src="<?= APP_URL ?>assets/images/logo.png" alt="Logo">
                <h1>Reporte de Registros</h1>
            </div>
            <a href="<?= APP_URL ?>admin/reportes.php" class="btn-volver">
                <i class="fas fa-arrow-left"></i> Volver a Reportes
            </a>
        </header>

        <!-- Filtros -->
        <form method="GET" class="filter-group">
            <div class="row g-3">
                <div class="col-md-3">
                    <label for="fecha_desde" class="form-label">Desde</label>
                    <input type="date" name="fecha_desde" id="fecha_desde" class="form-control" value="<?= htmlspecialchars($fecha_desde) ?>">
                </div>
                <div class="col-md-3">
                    <label for="fecha_hasta" class="form-label">Hasta</label>
                    <input type="date" name="fecha_hasta" id="fecha_hasta" class="form-control" value="<?= htmlspecialchars($fecha_hasta) ?>">
                </div>
                <div class="col-md-3">
                    <label for="empresa" class="form-label">Empresa</label>
                    <input type="text" name="empresa" id="empresa" class="form-control" placeholder="Buscar por empresa" value="<?= htmlspecialchars($empresa) ?>">
                </div>
                <div class="col-md-3">
                    <label for="categoria" class="form-label">Categoría</label>
                    <select name="categoria" id="categoria" class="form-select">
                        <option value="">Todas</option>
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $categoria == $cat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['categoria']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </form>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php elseif (empty($registros)): ?>
            <div class="alert alert-info text-center">
                <i class="fas fa-info-circle"></i> No se encontraron registros con los filtros aplicados.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table id="tablaRegistros" class="table table-striped table-bordered data-table" style="width:100%">
                    <thead>
                        <tr>
                            <th>ID Persona</th>
                            <th>Nombres</th>
                            <th>Apellido Paterno</th>
                            <th>Apellido Materno</th>
                            <th>Documento</th>
                            <th>Nro Documento</th>
                            <th>País</th>
                            <th>Empresa</th>
                            <th>Cargo</th>
                            <th>Teléfono</th>
                            <th>Email</th>
                            <th>Categoría</th>
                            <th>Impreso</th>
                            <th>Fecha Registro</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($registros as $r): ?>

                            <tr>
                                <td><?= htmlspecialchars($r['id_persona']) ?></td>
                                <td><?= htmlspecialchars($r['nombres']) ?></td>
                                <td><?= htmlspecialchars($r['apellido_paterno']) ?></td>
                                <td><?= htmlspecialchars($r['apellido_materno']) ?></td>
                                <td><?= htmlspecialchars($r['des_documento'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($r['nro_documento']) ?></td>
                                <td><?= htmlspecialchars($r['pais'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($r['empresa'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($r['cargo'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($r['telefono'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($r['email'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($r['categoria']) ?></td>
                                <td><?= $r['impreso'] ? 'Sí' : 'No' ?></td>
                                <td><?= htmlspecialchars($r['fecha_registro']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <footer>
            &copy; <?= date('Y') ?> <?= APP_NAME ?>. Todos los derechos reservados.
        </footer>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.colVis.min.js"></script>

    <script>
        $(document).ready(function() {
            $('#tablaRegistros').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/es-ES.json'
                },
                pageLength: 10,
                responsive: true,
                dom: '<"row mb-3"<"col-md-6"l><"col-md-6"f>>rt<"row mt-3"<"col-md-6"i><"col-md-6"p>>B',
                buttons: [
                    {
                        extend: 'excel',
                        text: '<i class="fas fa-file-excel"></i> Excel',
                        className: 'btn btn-success btn-sm',
                        exportOptions: { columns: ':visible' }
                    },
                    {
                        extend: 'print',
                        text: '<i class="fas fa-print"></i> Imprimir',
                        className: 'btn btn-info btn-sm',
                        exportOptions: { columns: ':visible' }
                    },
                    {
                        extend: 'colvis',
                        text: '<i class="fas fa-eye"></i> Columnas',
                        className: 'btn btn-primary btn-sm'
                    }
                ],
                order: [[13, 'desc']] // Fecha de registro
            });
        });
    </script>
</body>
</html>