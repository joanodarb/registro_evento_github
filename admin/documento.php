<?php
// admin/documento.php

define('ABSPATH', true);
require_once '../includes/init.php';
require_once '../includes/auth.php';

if (!isAdmin()) {
    header('Location: ../acceso_no_permitido.php');
    exit();
}

// Mensajes de operaciones (crear, editar, eliminar)
$mensaje = '';
$tipo_mensaje = '';

if (isset($_GET['msg'])) {
    $mensaje = urldecode($_GET['msg']);
    $tipo_mensaje = 'success';
} elseif (isset($_GET['error'])) {
    $mensaje = urldecode($_GET['error']);
    $tipo_mensaje = 'error';
}

$response = [];

// Crear documento
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'crear') {
    $des_documento = trim($_POST['des_documento'] ?? '');

    if (empty($des_documento)) {
        $response = ['success' => false, 'message' => 'El nombre del documento es obligatorio.'];
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO documento (des_documento) VALUES (?)");
            $stmt->execute([$des_documento]);
            header('Location: ' . APP_URL . 'admin/documento.php?msg=Tipo+de+documento+creado+correctamente');
            exit();
        } catch (PDOException $e) {
            error_log("Error al crear documento: " . $e->getMessage());
            $response = ['success' => false, 'message' => 'Error al crear el tipo de documento.'];
        }
    }
}

// Editar documento
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'editar') {
    $id = intval($_POST['id']);
    $des_documento = trim($_POST['des_documento'] ?? '');

    if ($id <= 0 || empty($des_documento)) {
        $response = ['success' => false, 'message' => 'Datos inválidos.'];
    } else {
        try {
            $stmt = $conn->prepare("UPDATE documento SET des_documento = ? WHERE id = ?");
            $stmt->execute([$des_documento, $id]);
            header('Location: ' . APP_URL . 'admin/documento.php?msg=Documento+actualizado+correctamente');
            exit();
        } catch (PDOException $e) {
            error_log("Error al actualizar documento: " . $e->getMessage());
            $response = ['success' => false, 'message' => 'Error al actualizar el documento.'];
        }
    }
}

// Obtener todos los documentos
try {
    $stmt = $conn->query("SELECT id, des_documento FROM documento ORDER BY des_documento");
    $documentos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error al obtener documentos: " . $e->getMessage());
    $response = ['success' => false, 'message' => 'Error al cargar tipos de documento.'];
    $documentos = [];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Tipos de Documento</title>
    <link rel="icon" href="<?= APP_URL ?>assets/images/favicon.png" type="image/png">
    <link rel="stylesheet" href="<?= APP_URL ?>assets/css/style.css">
</head>
<body>
    <header>
        <div class="logo">
            <img src="<?= APP_URL ?>assets/images/logo.png" alt="Logo <?= APP_NAME ?>">
            <h1>📄 Tipos de Documento</h1>
        </div>
        <nav>
            <a href="<?= APP_URL ?>panel.php">Panel</a>
            <a href="<?= APP_URL ?>logout.php">Cerrar Sesión</a>
        </nav>
    </header>
    
    <div class="container">
        <?php if ($mensaje): ?>
            <div class="alert <?= $tipo_mensaje ?>"><?= htmlspecialchars($mensaje) ?></div>
        <?php elseif (!empty($response)): ?>
            <div class="alert <?= $response['success'] ? 'success' : 'error' ?>">
                <?= $response['message'] ?>
            </div>
        <?php endif; ?>

        <!-- Formulario de creación -->
        <div class="card">
            <h2>➕ Nuevo Documento</h2>	
            <form method="POST">
                <input type="hidden" name="action" value="crear">
                <label>Nuevo Tipo de Documento:</label>
                <input type="text" name="des_documento" required>
                <button type="submit">Crear Documento</button>
            </form>
        </div>

        <!-- Lista de documentos -->
        <h2>Documentos Existentes</h2>
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tipo de Documento</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($documentos as $doc): ?>
                    <tr>
                        <td><?= $doc['id'] ?></td>
                        <td><?= htmlspecialchars($doc['des_documento']) ?></td>
                        <td>
                            <a href="?editar=<?= $doc['id'] ?>" class="btn">Editar</a>
                            <a href="<?= APP_URL ?>admin/eliminar_documento.php?id=<?= $doc['id'] ?>" class="btn btn-danger" onclick="return confirm('¿Eliminar este tipo de documento?')">Eliminar</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Formulario de edición -->
        <?php if (isset($_GET['editar'])): ?>
            <?php
            $id_editar = intval($_GET['editar']);
            $doc_editar = null;
            foreach ($documentos as $d) {
                if ($d['id'] == $id_editar) {
                    $doc_editar = $d;
                    break;
                }
            }

            if (!$doc_editar): ?>
                <p>Documento no encontrado.</p>
            <?php else: ?>
                <div class="card" style="margin-top: 30px;">
                    <h3>✏️ Editar Tipo de Documento</h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="editar">
                        <input type="hidden" name="id" value="<?= $doc_editar['id'] ?>">
                        <label>Nombre del Documento:</label>
                        <input type="text" name="des_documento" value="<?= htmlspecialchars($doc_editar['des_documento']) ?>" required>
                        <button type="submit">Actualizar</button>
                        <a href="<?= APP_URL ?>admin/documento.php" class="btn" style="margin-top: 10px;">Cancelar</a>
                    </form>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <footer>
        &copy; <?= date('Y') ?> <?= APP_NAME ?>. Todos los derechos reservados.
    </footer>
</body>
</html>