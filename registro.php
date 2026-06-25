<?php
// registro.php

define('ABSPATH', true);
require_once 'includes/init.php';
require_once 'includes/auth.php';

if ($_SESSION['user_role'] != 2 && $_SESSION['user_role'] != 1) {
    header('Location: acceso_no_permitido.php');
    exit();
}

// Valores previos para rellenar el formulario en caso de error
$prev = [
    'id_categoria' => $_POST['id_categoria'] ?? '',
    'id_documento' => $_POST['id_documento'] ?? '',
    'nro_documento' => $_POST['nro_documento'] ?? '',
    'apellido_paterno' => $_POST['apellido_paterno'] ?? '',
    'apellido_materno' => $_POST['apellido_materno'] ?? '',
    'nombres' => $_POST['nombres'] ?? '',
    'pais' => $_POST['pais'] ?? '',
    'empresa' => $_POST['empresa'] ?? '',
    'cargo' => $_POST['cargo'] ?? '',
    'telefono' => $_POST['telefono'] ?? '',
    'email' => $_POST['email'] ?? '',
    'data01' => $_POST['data01'] ?? '',
    'data02' => $_POST['data02'] ?? '',
    'data03' => $_POST['data03'] ?? '',
    'data04' => $_POST['data04'] ?? '',
    'data05' => $_POST['data05'] ?? '',
    'id_plantilla' => $_POST['id_plantilla'] ?? '',
];

$response = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_categoria = isset($_POST['id_categoria']) ? intval($_POST['id_categoria']) : 0;
    $id_documento = isset($_POST['id_documento']) ? intval($_POST['id_documento']) : 0;
    $nro_documento = trim($_POST['nro_documento'] ?? '');
    $apellido_paterno = trim($_POST['apellido_paterno'] ?? '');
    $apellido_materno = trim($_POST['apellido_materno'] ?? '');
    $nombres = trim($_POST['nombres'] ?? '');
    $pais = trim($_POST['pais'] ?? '');
    $empresa = trim($_POST['empresa'] ?? '');
    $cargo = trim($_POST['cargo'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $data01 = trim($_POST['data01'] ?? '');
    $data02 = trim($_POST['data02'] ?? '');
    $data03 = trim($_POST['data03'] ?? '');
    $data04 = trim($_POST['data04'] ?? '');
    $data05 = trim($_POST['data05'] ?? '');
    $id_plantilla = isset($_POST['id_plantilla']) ? intval($_POST['id_plantilla']) : null;

    if (!$id_categoria || !$id_documento || !$nro_documento || !$apellido_paterno || !$nombres) {
        $response = ['success' => false, 'message' => 'Todos los campos marcados con * son obligatorios.'];
    } else {
        try {
            $stmt = $conn->prepare("SELECT id FROM personas WHERE id_documento = ? AND nro_documento = ?");
            $stmt->execute([$id_documento, $nro_documento]);
            if ($stmt->fetch()) {
                $response = ['success' => false, 'message' => 'Ya existe una persona con este documento registrado.'];
            } else {
                $stmt = $conn->prepare("INSERT INTO personas (id_categoria, id_documento, nro_documento, apellido_paterno, apellido_materno, nombres, pais, empresa, cargo, telefono, email, data01, data02, data03, data04, data05) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $id_categoria, $id_documento, $nro_documento,
                    $apellido_paterno, $apellido_materno, $nombres,
                    $pais, $empresa, $cargo, $telefono, $email,
                    $data01, $data02, $data03, $data04, $data05
                ]);
                $id_persona = $conn->lastInsertId();

                if ($id_plantilla) {
                    $stmt = $conn->prepare("INSERT INTO registro (id_persona, id_plantilla) VALUES (?, ?)");
                    $stmt->execute([$id_persona, $id_plantilla]);
                }

                // Reiniciar $prev tras éxito
                $prev = array_fill_keys(array_keys($prev), '');
                $response = ['success' => true, 'message' => 'Registro completado exitosamente.'];
            }
        } catch (PDOException $e) {
            error_log("Error al registrar persona: " . $e->getMessage());
            $response = ['success' => false, 'message' => 'Error al registrar.'];
        }
    }
}

try {
    $stmt_categorias = $conn->query("SELECT id, categoria FROM categoria ORDER BY categoria");
    $categorias = $stmt_categorias->fetchAll(PDO::FETCH_ASSOC);

    $stmt_documentos = $conn->query("SELECT id, des_documento FROM documento ORDER BY des_documento");
    $documentos = $stmt_documentos->fetchAll(PDO::FETCH_ASSOC);

    $stmt_plantillas = $conn->query("SELECT id, nombre FROM plantillas_impresion ORDER BY nombre");
    $plantillas = $stmt_plantillas->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error al cargar opciones: " . $e->getMessage());
    die("Error al cargar datos del sistema.");
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - <?= APP_NAME ?></title>
    <link rel="icon" href="<?= APP_URL ?>assets/images/favicon.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css"/>
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css"/>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="<?= APP_URL ?>assets/css/registro.css">
</head>
<body>
    <div class="container-fluid">
        <header class="d-flex justify-content-between align-items-center mb-4">
            <div class="logo">
                <img src="<?= APP_URL ?>assets/images/logo.png" alt="Logo <?= APP_NAME ?>" style="height: 50px;">
                <h1>Registro de Participantes</h1>
            </div>
            <nav>
                <a href="<?= APP_URL ?>panel.php" class="btn btn-outline-primary">Panel</a>
                <a href="<?= APP_URL ?>logout.php" class="btn btn-outline-danger">Cerrar Sesión</a>
            </nav>
        </header>

        <div class="text-end mb-3">
            <button id="btnMostrarFormulario" class="btn btn-primary">
                <i class="fas fa-user-plus me-2"></i>Nuevo Registro
            </button>
        </div>

        <div id="formularioRegistro" class="form-section" style="display: none;">
            <h3><i class="fas fa-user-plus me-2"></i> Nuevo Registro</h3>
            <div class="form-container">
                <form method="POST" class="needs-validation" novalidate id="formRegistro">
                    <div class="form-grid">
                        <div class="mb-3">
                            <label for="id_categoria" class="form-label">Categoría *</label>
                            <select id="id_categoria" name="id_categoria" class="form-select" required>
                                <option value="">Seleccionar...</option>
                                <?php foreach ($categorias as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= ($prev['id_categoria'] == $cat['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['categoria']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="id_documento" class="form-label">Tipo de documento *</label>
                            <select id="id_documento" name="id_documento" class="form-select" required>
                                <option value="">Seleccionar...</option>
                                <?php foreach ($documentos as $doc): ?>
                                    <option value="<?= $doc['id'] ?>" <?= ($prev['id_documento'] == $doc['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($doc['des_documento']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="nro_documento" class="form-label">Nro Documento *</label>
                            <input type="text" id="nro_documento" name="nro_documento" class="form-control" value="<?= htmlspecialchars($prev['nro_documento']) ?>" required>
                            <div id="mensajeDocumento" class="text-danger mt-1" style="display: none;"></div>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="mb-3">
                            <label for="apellido_paterno" class="form-label">Apellido Paterno *</label>
                            <input type="text" id="apellido_paterno" name="apellido_paterno" class="form-control" value="<?= htmlspecialchars($prev['apellido_paterno']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="apellido_materno" class="form-label">Apellido Materno</label>
                            <input type="text" id="apellido_materno" name="apellido_materno" class="form-control" value="<?= htmlspecialchars($prev['apellido_materno']) ?>">
                        </div>
                        <div class="mb-3">
                            <label for="nombres" class="form-label">Nombres *</label>
                            <input type="text" id="nombres" name="nombres" class="form-control" value="<?= htmlspecialchars($prev['nombres']) ?>" required>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="mb-3">
                            <label for="pais" class="form-label">País</label>
                            <input type="text" id="pais" name="pais" class="form-control" value="<?= htmlspecialchars($prev['pais']) ?>">
                        </div>
                        <div class="mb-3">
                            <label for="empresa" class="form-label">Empresa</label>
                            <input type="text" id="empresa" name="empresa" class="form-control" value="<?= htmlspecialchars($prev['empresa']) ?>">
                        </div>
                        <div class="mb-3">
                            <label for="cargo" class="form-label">Cargo</label>
                            <input type="text" id="cargo" name="cargo" class="form-control" value="<?= htmlspecialchars($prev['cargo']) ?>">
                        </div>
                    </div>

                    <div class="form-grid form-grid-2">
                        <div class="mb-3">
                            <label for="telefono" class="form-label">Teléfono</label>
                            <input type="text" id="telefono" name="telefono" class="form-control" value="<?= htmlspecialchars($prev['telefono']) ?>">
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Correo electrónico</label>
                            <input type="email" id="email" name="email" class="form-control" value="<?= htmlspecialchars($prev['email']) ?>">
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="mb-3">
                            <label for="data01" class="form-label">Datos adicionales 1</label>
                            <input type="text" id="data01" name="data01" class="form-control" value="<?= htmlspecialchars($prev['data01']) ?>">
                        </div>
                        <div class="mb-3">
                            <label for="data02" class="form-label">Datos adicionales 2</label>
                            <input type="text" id="data02" name="data02" class="form-control" value="<?= htmlspecialchars($prev['data02']) ?>">
                        </div>
                        <div class="mb-3">
                            <label for="data03" class="form-label">Datos adicionales 3</label>
                            <input type="text" id="data03" name="data03" class="form-control" value="<?= htmlspecialchars($prev['data03']) ?>">
                        </div>
                        <div class="mb-3">
                            <label for="data04" class="form-label">Datos adicionales 4</label>
                            <input type="text" id="data04" name="data04" class="form-control" value="<?= htmlspecialchars($prev['data04']) ?>">
                        </div>
                        <div class="mb-3">
                            <label for="data05" class="form-label">Datos adicionales 5</label>
                            <input type="text" id="data05" name="data05" class="form-control" value="<?= htmlspecialchars($prev['data05']) ?>">
                        </div>
                        <div class="mb-3">
                            <label for="id_plantilla" class="form-label">Plantilla Impresión</label>
                            <select id="id_plantilla" name="id_plantilla" class="form-select">
                                <option value="">-- Seleccionar plantilla --</option>
                                <?php foreach ($plantillas as $p): ?>
                                    <option value="<?= $p['id'] ?>" <?= ($prev['id_plantilla'] == $p['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($p['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="text-end mt-4">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-save me-2"></i> Registrar
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabla de registros -->
        <div class="table-section">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3><i class="fas fa-list me-2"></i> Registros Existentes</h3>
                <button type="button" id="btnActualizar" class="btn btn-secondary btn-sm">
                    <i class="fas fa-sync-alt"></i> Actualizar Tabla
                </button>
            </div>
            <div class="table-responsive">
                <table id="tablaRegistros" class="table table-striped table-bordered" style="width:100%">
                    <thead class="table-dark">
                        <tr>
                            <th>Impreso</th>
                            <th>Acciones</th>
                            <th>ID</th>
                            <th>Categoría</th>
                            <th>Documento</th>
                            <th>Apellido Paterno</th>
                            <th>Apellido Materno</th>
                            <th>Nombres</th>
                            <th>País</th>
                            <th>Empresa</th>
                            <th>Cargo</th>
                            <th>Teléfono</th>
                            <th>Email</th>
                            <th>Data01</th>
                            <th>Data02</th>
                            <th>Data03</th>
                            <th>Data04</th>
                            <th>Data05</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.colVis.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(document).ready(function() {
            // === Configuración de DataTables ===
            if ($.fn.DataTable.isDataTable('#tablaRegistros')) {
                $('#tablaRegistros').DataTable().destroy();
            }

            window.table = $('#tablaRegistros').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: 'admin/server_processing.php',
                    type: 'POST'
                },
                responsive: true,
                language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/es-ES.json' },
                pageLength: 10,
                columnDefs: [
                    { targets: 0, orderable: false, searchable: false, render: (data) => data == '1' ? '<span class="badge bg-success">Sí</span>' : '<span class="badge bg-secondary">No</span>' },
                    { 
                        targets: 1, 
                        orderable: false, 
                        searchable: false, 
                        render: function(data, type, row) {
                            let acciones = `<a href="editar_persona.php?id=${row[2]}" class="btn btn-sm btn-warning me-1"><i class="fas fa-edit"></i> Editar</a>
                                            <a href="credencial.php?id=${row[2]}" target="_blank" class="btn btn-sm btn-info"><i class="fas fa-print"></i> Imprimir</a>`;
                            <?php if ($_SESSION['user_role'] == 1): ?>
                                acciones += `<button onclick="eliminarRegistro(${row[2]}, '${row[5]} ${row[6]}')" class="btn btn-sm btn-danger ms-1"><i class="fas fa-trash"></i> Eliminar</button>`;
                            <?php endif; ?>
                            return acciones;
                        }
                    },
                    { targets: '_all', className: 'align-middle' },
                    { targets: [13,14,15,16,17], visible: false }
                ],
                order: [[5, 'asc']],
                dom: '<"row mb-3"<"col-md-6"l><"col-md-6"f>>rtipB',
                buttons: [
                    { extend: 'excel', text: '<i class="fas fa-file-excel me-2"></i>Excel', className: 'btn btn-success' },
                    { extend: 'print', text: '<i class="fas fa-print me-2"></i>Imprimir', className: 'btn btn-info' },
                    { extend: 'colvis', text: '<i class="fas fa-eye me-2"></i>Columnas', className: 'btn btn-primary' }
                ]
            });

            // === Botón actualizar ===
            $('#btnActualizar').on('click', function() {
                window.table.ajax.reload();
            });

            // === Eliminar registro ===
            window.eliminarRegistro = function(id, nombre) {
                Swal.fire({
                    title: '¿Eliminar?',
                    text: `¿Eliminar a "${nombre}"?`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sí',
                    cancelButtonText: 'No'
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch('eliminar_persona.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ id })
                        }).then(r => r.json()).then(data => {
                            if (data.success) {
                                Swal.fire('Eliminado', '', 'success').then(() => window.table.ajax.reload());
                            } else {
                                Swal.fire('Error', data.message || 'No se pudo eliminar', 'error');
                            }
                        });
                    }
                });
            };

            // === Mensajes de respuesta ===
            <?php if (!empty($response)): ?>
                Swal.fire({
                    icon: '<?= $response['success'] ? 'success' : 'error' ?>',
                    title: '<?= $response['success'] ? '¡Éxito!' : 'Error' ?>',
                    text: '<?= addslashes(htmlspecialchars($response['message'])) ?>'
                });
                <?php if (!$response['success']): ?>
                    document.getElementById('formularioRegistro').style.display = 'block';
                    document.getElementById('btnMostrarFormulario').innerHTML = '<i class="fas fa-times me-2"></i>Ocultar Formulario';
                <?php endif; ?>
            <?php endif; ?>

            // === Mostrar/ocultar formulario ===
            document.getElementById('btnMostrarFormulario').addEventListener('click', function() {
                const form = document.getElementById('formularioRegistro');
                const isVisible = form.style.display === 'block';
                form.style.display = isVisible ? 'none' : 'block';
                this.innerHTML = isVisible 
                    ? '<i class="fas fa-user-plus me-2"></i>Nuevo Registro'
                    : '<i class="fas fa-times me-2"></i>Ocultar Formulario';
                if (!isVisible) form.scrollIntoView({ behavior: 'smooth' });
            });

            // === VALIDACIÓN EN TIEMPO REAL DEL DOCUMENTO ===
            const nroDoc = document.getElementById('nro_documento');
            const tipoDoc = document.getElementById('id_documento');
            const msg = document.getElementById('mensajeDocumento');
            const submitBtn = document.querySelector('button[type="submit"]');

            function verificarDocumento() {
    		const idDoc = tipoDoc.value;
    		const numDoc = nroDoc.value.trim();

    		msg.style.display = 'none';
    		submitBtn.disabled = false;

			if (!idDoc || !numDoc) return;

    		fetch('<?= APP_URL ?>verificar_documento.php', {
				method: 'POST',
				headers: {
            	'Content-Type': 'application/x-www-form-urlencoded',
            	'X-Requested-With': 'XMLHttpRequest' // ←←← ¡NO OLVIDES ESTA LÍNEA!
        },
        body: 'id_documento=' + encodeURIComponent(idDoc) + '&nro_documento=' + encodeURIComponent(numDoc)
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Error HTTP: ' + response.status);
        }
        return response.json();
    })
    .then(data => {
        if (data.existe) {
            msg.textContent = '⚠️ Este documento ya está registrado.';
            msg.style.display = 'block';
            submitBtn.disabled = true;
        }
    })
    .catch(err => {
        console.error('Error en validación:', err);
        msg.textContent = '⚠️ No se pudo verificar el documento.';
        msg.style.display = 'block';
    });
}

            nroDoc.addEventListener('blur', verificarDocumento);
            nroDoc.addEventListener('input', () => {
                msg.style.display = 'none';
                submitBtn.disabled = false;
            });
            tipoDoc.addEventListener('change', () => {
                if (nroDoc.value.trim()) verificarDocumento();
            });
        });
    </script>
</body>
</html>