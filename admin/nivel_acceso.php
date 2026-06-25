<?php
// admin/nivel_acceso.php

define('ABSPATH', true);
require_once '../includes/init.php';
require_once '../includes/auth.php';

if (!isAdmin()) {
    header('Location: ../acceso_no_permitido.php');
    exit();
}

// Mensajes de operaciones (eliminar, etc.)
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
$nivel_editar = null;

// Crear nivel
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'crear') {
    $des_nivel_acceso = trim($_POST['des_nivel_acceso'] ?? '');
    if (empty($des_nivel_acceso)) {
        $response = ['success' => false, 'message' => 'El nombre del nivel es obligatorio.'];
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO nivel_acceso (des_nivel_acceso) VALUES (?)");
            $stmt->execute([$des_nivel_acceso]);
            header('Location: ' . APP_URL . 'admin/nivel_acceso.php?msg=Nivel+de+acceso+creado+correctamente');
            exit();
        } catch (PDOException $e) {
            error_log("Error al crear nivel: " . $e->getMessage());
            $response = ['success' => false, 'message' => 'Error al crear el nivel.'];
        }
    }
}

// Editar nivel
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'editar') {
    $id = intval($_POST['id']);
    $des_nivel_acceso = trim($_POST['des_nivel_acceso'] ?? '');
    if ($id <= 0 || empty($des_nivel_acceso)) {
        $response = ['success' => false, 'message' => 'Datos inválidos.'];
    } else {
        try {
            $stmt = $conn->prepare("UPDATE nivel_acceso SET des_nivel_acceso = ? WHERE id = ?");
            $stmt->execute([$des_nivel_acceso, $id]);
            header('Location: ' . APP_URL . 'admin/nivel_acceso.php?msg=Nivel+actualizado+correctamente');
            exit();
        } catch (PDOException $e) {
            error_log("Error al actualizar nivel: " . $e->getMessage());
            $response = ['success' => false, 'message' => 'Error al actualizar el nivel.'];
        }
    }
}

// Cargar niveles
try {
    $stmt = $conn->query("SELECT id, des_nivel_acceso FROM nivel_acceso ORDER BY des_nivel_acceso");
    $niveles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error al obtener niveles: " . $e->getMessage());
    $response = ['success' => false, 'message' => 'Error al cargar niveles de acceso.'];
    $niveles = [];
}

// Cargar nivel para edición
if (isset($_GET['editar'])) {
    $id_editar = intval($_GET['editar']);
    foreach ($niveles as $n) {
        if ($n['id'] == $id_editar) {
            $nivel_editar = $n;
            break;
        }
    }
    if (!$nivel_editar) {
        header('Location: ' . APP_URL . 'admin/nivel_acceso.php?error=Nivel+no+encontrado');
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Niveles de Acceso</title>
    <link rel="icon" href="<?= APP_URL ?>assets/images/favicon.png" type="image/png">
    <link rel="stylesheet" href="<?= APP_URL ?>assets/css/style.css">
</head>
<body>
    <header>
        <div class="logo">
            <img src="<?= APP_URL ?>assets/images/logo.png" alt="Logo <?= APP_NAME ?>">
            <h1>🔐 Niveles de Acceso</h1>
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
        <?php if (!$nivel_editar): ?>
            <div class="card">
                <h2>➕ Nuevo Nivel de Acceso</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="crear">
                    <label>Nombre del Nivel:</label>
                    <input type="text" name="des_nivel_acceso" required>
                    <button type="submit">Crear Nivel</button>
                </form>
            </div>
        <?php endif; ?>

        <!-- Formulario de edición -->
        <?php if ($nivel_editar): ?>
            <div class="card" style="margin: 30px 0;">
                <h2>✏️ Editar Nivel: <?= htmlspecialchars($nivel_editar['des_nivel_acceso']) ?></h2>
                <form method="POST">
                    <input type="hidden" name="action" value="editar">
                    <input type="hidden" name="id" value="<?= $nivel_editar['id'] ?>">
                    <label>Nombre del Nivel:</label>
                    <input type="text" name="des_nivel_acceso" value="<?= htmlspecialchars($nivel_editar['des_nivel_acceso']) ?>" required>
                    <button type="submit">Actualizar Nivel</button>
                    <a href="<?= APP_URL ?>admin/nivel_acceso.php" class="btn" style="margin-left: 10px;">Cancelar</a>
                </form>
            </div>
        <?php endif; ?>

        <!-- Lista de niveles -->
        <h2>📋 Niveles Existentes</h2>
        <?php if (empty($niveles)): ?>
            <p>No hay niveles de acceso registrados.</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nivel de Acceso</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($niveles as $nivel): ?>
                        <tr>
                            <td><?= $nivel['id'] ?></td>
                            <td><?= htmlspecialchars($nivel['des_nivel_acceso']) ?></td>
                            <td>
                                <a href="?editar=<?= $nivel['id'] ?>" class="btn">✏️ Editar</a>
                                <a href="<?= APP_URL ?>admin/eliminar_nivel_acceso.php?id=<?= $nivel['id'] ?>" class="btn btn-danger" onclick="return confirm('¿Eliminar este nivel?\\n⚠️ Esto puede afectar a usuarios asignados.')">
                                    🗑️ Eliminar
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <footer>
        &copy; <?= date('Y') ?> <?= APP_NAME ?>. Todos los derechos reservados.
    </footer>
</body>
</html>