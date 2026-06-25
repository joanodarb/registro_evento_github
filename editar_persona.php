<?php
// editar_persona.php

define('ABSPATH', true);
require_once 'includes/init.php';
require_once 'includes/auth.php';

if ($_SESSION['user_role'] != 1 && $_SESSION['user_role'] != 2) {
    header('Location: acceso_no_permitido.php');
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    die("ID inválido.");
}

try {
    $stmt = $conn->prepare("SELECT p.*, c.categoria, d.des_documento FROM personas p 
                            LEFT JOIN categoria c ON p.id_categoria = c.id
                            LEFT JOIN documento d ON p.id_documento = d.id
                            WHERE p.id = ?");
    $stmt->execute([$id]);
    $persona = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$persona) {
        die("Persona no encontrada.");
    }
} catch (PDOException $e) {
    error_log("Error al obtener persona: " . $e->getMessage());
    die("Error al cargar persona.");
}

// Cargar listas
try {
    $stmt_categoria = $conn->query("SELECT id, categoria FROM categoria ORDER BY categoria");
    $categorias = $stmt_categoria->fetchAll(PDO::FETCH_ASSOC);

    $stmt_documento = $conn->query("SELECT id, des_documento FROM documento ORDER BY des_documento");
    $documentos = $stmt_documento->fetchAll(PDO::FETCH_ASSOC);

    // Cargar plantillas
    $stmt_plantillas = $conn->query("SELECT id, nombre FROM plantillas_impresion ORDER BY nombre");
    $plantillas = $stmt_plantillas->fetchAll(PDO::FETCH_ASSOC);

    // Obtener plantilla actual desde `registro`
    $stmt_registro = $conn->prepare("SELECT id_plantilla FROM registro WHERE id_persona = ? ORDER BY fecha_registro DESC LIMIT 1");
    $stmt_registro->execute([$id]);
    $registro = $stmt_registro->fetch(PDO::FETCH_ASSOC);
    $id_plantilla_actual = $registro ? $registro['id_plantilla'] : null;
} catch (PDOException $e) {
    error_log("Error al cargar datos: " . $e->getMessage());
    die("Error al cargar datos.");
}

$response = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'id_categoria' => intval($_POST['id_categoria'] ?? 0),
        'id_documento' => intval($_POST['id_documento'] ?? 0),
        'nro_documento' => trim($_POST['nro_documento'] ?? ''),
        'apellido_paterno' => trim($_POST['apellido_paterno'] ?? ''),
        'apellido_materno' => trim($_POST['apellido_materno'] ?? ''),
        'nombres' => trim($_POST['nombres'] ?? ''),
        'pais' => trim($_POST['pais'] ?? ''),
        'empresa' => trim($_POST['empresa'] ?? ''),
        'cargo' => trim($_POST['cargo'] ?? ''),
        'telefono' => trim($_POST['telefono'] ?? ''),
        'email' => filter_var($_POST['email'], FILTER_VALIDATE_EMAIL) ?: null,
        'data01' => trim($_POST['data01'] ?? ''),
        'data02' => trim($_POST['data02'] ?? ''),
        'data03' => trim($_POST['data03'] ?? ''),
        'data04' => trim($_POST['data04'] ?? ''),
        'data05' => trim($_POST['data05'] ?? ''),
        'estado' => intval($_POST['estado'] ?? 1),
        'foto' => $persona['foto']
    ];

    if (empty($data['apellido_paterno']) || empty($data['nombres'])) {
        $response = ['success' => false, 'message' => 'Apellido paterno y nombre son obligatorios.'];
    } else {
        // Subir nueva foto
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
            $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
            $nombre_foto = 'foto_' . $id . '.' . $ext;
            $ruta = 'uploads/fotos/' . $nombre_foto;
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $ruta)) {
                $data['foto'] = $nombre_foto;
                if ($persona['foto'] && file_exists('uploads/fotos/' . $persona['foto'])) {
                    unlink('uploads/fotos/' . $persona['foto']);
                }
            }
        }

        try {
            $stmt = $conn->prepare("UPDATE personas SET 
                id_categoria = ?, id_documento = ?, nro_documento = ?, 
                apellido_paterno = ?, apellido_materno = ?, nombres = ?, 
                pais = ?, empresa = ?, cargo = ?, telefono = ?, email = ?, 
                data01 = ?, data02 = ?, data03 = ?, data04 = ?, data05 = ?, 
                estado = ?, foto = ? WHERE id = ?");

            $params = array_merge(array_values($data), [$id]);
            $stmt->execute($params);

            // Guardar o actualizar plantilla en `registro`
            $id_plantilla = isset($_POST['id_plantilla']) ? intval($_POST['id_plantilla']) : null;
            $stmt_check = $conn->prepare("SELECT id FROM registro WHERE id_persona = ?");
            $stmt_check->execute([$id]);
            if ($stmt_check->fetch()) {
                $stmt_reg = $conn->prepare("UPDATE registro SET id_plantilla = ? WHERE id_persona = ?");
                $stmt_reg->execute([$id_plantilla, $id]);
            } elseif ($id_plantilla) {
                $stmt_reg = $conn->prepare("INSERT INTO registro (id_persona, id_plantilla) VALUES (?, ?)");
                $stmt_reg->execute([$id, $id_plantilla]);
            }

            $response = ['success' => true, 'message' => 'Persona actualizada correctamente.'];
        } catch (PDOException $e) {
            error_log("Error al actualizar: " . $e->getMessage());
            $response = ['success' => false, 'message' => 'Error al guardar: ' . $e->getMessage()];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Persona - <?= APP_NAME ?></title>
    <link rel="icon" href="<?= APP_URL ?>assets/images/favicon.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="<?= APP_URL ?>assets/css/registro.css">
</head>
<body>
    <div class="container-fluid">
        <header class="d-flex justify-content-between align-items-center mb-4">
            <div class="logo">
                <img src="<?= APP_URL ?>assets/images/logo.png" alt="Logo" style="height: 50px;">
                <h1>Editar: <?= htmlspecialchars($persona['apellido_paterno']) ?></h1>
            </div>
            <nav>
                <a href="<?= APP_URL ?>registro.php" class="btn btn-outline-primary">Volver</a>
                <a href="<?= APP_URL ?>panel.php" class="btn btn-outline-secondary">Panel</a>
                <a href="<?= APP_URL ?>logout.php" class="btn btn-outline-danger">Cerrar</a>
            </nav>
        </header>

        <?php if (!empty($response)): ?>
            <div class="alert alert-<?= $response['success'] ? 'success' : 'danger' ?> alert-dismissible fade show">
                <?= $response['message'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="form-section">
            <h3><i class="fas fa-edit me-2"></i> Editar Participante</h3>
            <div class="form-container">
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-grid">
                        <div class="mb-3">
                            <label class="form-label">Categoría *</label>
                            <select name="id_categoria" class="form-select" required>
                                <?php foreach ($categorias as $c): ?>
                                    <option value="<?= $c['id'] ?>" <?= $persona['id_categoria'] == $c['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['categoria']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tipo de documento *</label>
                            <select name="id_documento" class="form-select" required>
                                <?php foreach ($documentos as $d): ?>
                                    <option value="<?= $d['id'] ?>" <?= $persona['id_documento'] == $d['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($d['des_documento']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nro Documento *</label>
                            <input type="text" name="nro_documento" class="form-control" value="<?= htmlspecialchars($persona['nro_documento']) ?>" required>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="mb-3">
                            <label class="form-label">Apellido Paterno *</label>
                            <input type="text" name="apellido_paterno" class="form-control" value="<?= htmlspecialchars($persona['apellido_paterno']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Apellido Materno</label>
                            <input type="text" name="apellido_materno" class="form-control" value="<?= htmlspecialchars($persona['apellido_materno']) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nombres *</label>
                            <input type="text" name="nombres" class="form-control" value="<?= htmlspecialchars($persona['nombres']) ?>" required>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="mb-3">
                            <label class="form-label">País</label>
                            <input type="text" name="pais" class="form-control" value="<?= htmlspecialchars($persona['pais']) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Empresa</label>
                            <input type="text" name="empresa" class="form-control" value="<?= htmlspecialchars($persona['empresa']) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Cargo</label>
                            <input type="text" name="cargo" class="form-control" value="<?= htmlspecialchars($persona['cargo']) ?>">
                        </div>
                    </div>

                    <div class="form-grid form-grid-2">
                        <div class="mb-3">
                            <label class="form-label">Teléfono</label>
                            <input type="text" name="telefono" class="form-control" value="<?= htmlspecialchars($persona['telefono']) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($persona['email']) ?>">
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="mb-3">
                            <label class="form-label">Foto</label>
                            <?php if ($persona['foto']): ?>
                                <div class="mb-2">
                                    <img src="uploads/fotos/<?= htmlspecialchars($persona['foto']) ?>" width="100" class="rounded">
                                </div>
                            <?php endif; ?>
                            <input type="file" name="foto" class="form-control" accept="image/*">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Estado</label>
                            <select name="estado" class="form-select">
                                <option value="1" <?= $persona['estado'] == 1 ? 'selected' : '' ?>>Activo</option>
                                <option value="0" <?= $persona['estado'] == 0 ? 'selected' : '' ?>>Eliminado</option>
                            </select>
                        </div>
                    </div>

                    <!-- Campo de plantilla de impresión -->
                    <div class="mb-3">
                        <label class="form-label">Plantilla de Impresión</label>
                        <select name="id_plantilla" class="form-select">
                            <option value="">-- Sin plantilla --</option>
                            <?php foreach ($plantillas as $p): ?>
                                <option value="<?= $p['id'] ?>" <?= $id_plantilla_actual == $p['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($p['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="text-end mt-4">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-save me-2"></i> Guardar Cambios
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</body>
</html>