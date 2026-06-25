<?php
// admin/admin_plantillas.php

define('ABSPATH', true);
require_once '../includes/init.php';
require_once '../includes/auth.php';

if ($_SESSION['user_role'] != 1 && $_SESSION['user_role'] != 2) {
    header('Location: ../acceso_no_permitido.php');
    exit();
}

// Mensajes de operaciones (por si hay redirección)
$mensaje = '';
$tipo_mensaje = '';

if (isset($_GET['msg'])) {
    $mensaje = urldecode($_GET['msg']);
    $tipo_mensaje = 'success';
} elseif (isset($_GET['error'])) {
    $mensaje = urldecode($_GET['error']);
    $tipo_mensaje = 'error';
}

// Obtener plantillas
try {
    $stmt = $conn->prepare("SELECT id, nombre, fecha_creacion, fecha_actualizacion FROM plantillas_impresion ORDER BY fecha_creacion DESC");
    $stmt->execute();
    $plantillas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error al cargar plantillas: " . $e->getMessage());
    $plantillas = [];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Plantillas - <?= APP_NAME ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="<?= APP_URL ?>assets/images/favicon.png" type="image/png">
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <!-- DataTables CSS -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css"/>
    
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <style>
        body { background: #f4f6f9; }
        .container-fluid { padding: 20px; }
        header {
            background: #004c99;
            color: white;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .logo img { height: 40px; }
        .btn { padding: 10px 16px; border: none; border-radius: 5px; cursor: pointer; }
        .btn-primary { background: #004c99; color: white; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-sm { padding: 8px 12px; font-size: 14px; }
        .table { background: white; }
        .table th, .table td { vertical-align: middle; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <header>
            <div class="logo">
                <img src="<?= APP_URL ?>assets/images/logo.png" alt="Logo">
                <h1>Plantillas de Impresión</h1>
            </div>
            <div>
                <a href="<?= APP_URL ?>panel.php" class="btn btn-secondary">Panel</a>
                <a href="<?= APP_URL ?>logout.php" class="btn btn-secondary">Cerrar Sesión</a>
            </div>
        </header>

        <?php if ($mensaje): ?>
            <div class="alert alert-<?= $tipo_mensaje ?> alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($mensaje) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card mb-4">
            <div class="card-body">
                <a href="<?= APP_URL ?>admin/diseñar_plantilla.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Nueva Plantilla
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table id="tablaPlantillas" class="table table-striped table-bordered" style="width:100%">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Fecha Creación</th>
                                <th>Última Actualización</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($plantillas as $p): ?>
                                <tr>
                                    <td><?= $p['id'] ?></td>
                                    <td><?= htmlspecialchars($p['nombre']) ?></td>
                                    <td><?= $p['fecha_creacion'] ?></td>
                                    <td><?= $p['fecha_actualizacion'] ?></td>
                                    <td>
                                        <a href="<?= APP_URL ?>admin/diseñar_plantilla.php?id=<?= $p['id'] ?>" 
                                           class="btn btn-sm btn-warning me-1">
                                            <i class="fas fa-edit"></i> Editar
                                        </a>
                                        <button onclick="eliminarPlantilla(<?= $p['id'] ?>, '<?= addslashes($p['nombre']) ?>')" 
                                                class="btn btn-sm btn-danger">
                                            <i class="fas fa-trash"></i> Eliminar
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(document).ready(function() {
            $('#tablaPlantillas').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/es-ES.json'
                },
                order: [[0, 'desc']],
                responsive: true
            });
        });

        function eliminarPlantilla(id, nombre) {
            Swal.fire({
                title: '¿Eliminar plantilla?',
                text: `¿Estás seguro de eliminar "${nombre}"?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#dc3545'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('<?= APP_URL ?>admin/eliminar_plantilla.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id: id })
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Eliminado', data.message, 'success')
                            .then(() => location.reload());
                        } else {
                            Swal.fire('Error', data.message || 'No se pudo eliminar', 'error');
                        }
                    })
                    .catch(err => {
                        console.error('Error:', err);
                        Swal.fire('Error', 'No se pudo conectar al servidor', 'error');
                    });
                }
            });
        }
    </script>
</body>
</html>