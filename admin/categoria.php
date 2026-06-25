<?php
// admin/categoria.php

define('ABSPATH', true);
require_once '../includes/init.php';
require_once '../includes/auth.php';

if (!isAdmin()) {
    header('Location: ../acceso_no_permitido.php');
    exit();
}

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

// Crear categoría
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'crear') {
    $categoria = trim($_POST['categoria'] ?? '');
    if (!empty($categoria)) {
        try {
            $stmt = $conn->prepare("INSERT INTO categoria (categoria) VALUES (?)");
            $stmt->execute([$categoria]);
            header('Location: ' . APP_URL . 'admin/categoria.php?msg=Categoría+creada+correctamente');
            exit();
        } catch (PDOException $e) {
            $response = ['success' => false, 'message' => 'Error al crear la categoría.'];
        }
    } else {
        $response = ['success' => false, 'message' => 'El nombre es obligatorio.'];
    }
}

// Editar categoría
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'editar') {
    $id = intval($_POST['id']);
    $categoria = trim($_POST['categoria'] ?? '');
    if ($id > 0 && !empty($categoria)) {
        try {
            $stmt = $conn->prepare("UPDATE categoria SET categoria = ? WHERE id = ?");
            $stmt->execute([$categoria, $id]);
            header('Location: ' . APP_URL . 'admin/categoria.php?msg=Categoría+actualizada+correctamente');
            exit();
        } catch (PDOException $e) {
            $response = ['success' => false, 'message' => 'Error al actualizar.'];
        }
    }
}

// Obtener categorías
try {
    $stmt = $conn->query("SELECT id, categoria FROM categoria ORDER BY categoria");
    $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $response = ['success' => false, 'message' => 'Error al cargar categorías.'];
    $categorias = [];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categorías - <?= APP_NAME ?></title>
    <link rel="icon" href="<?= APP_URL ?>assets/images/favicon.png" type="image/png">
    <link rel="stylesheet" href="<?= APP_URL ?>assets/css/style.css">
</head>
<body>
    <header>
        <div class="logo">
            <img src="<?= APP_URL ?>assets/images/logo.png" alt="Logo <?= APP_NAME ?>">
            <h1>Gestión de Categorías</h1>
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
            <h2>➕ Nueva Categoría</h2>
            <form method="POST">
                <input type="hidden" name="action" value="crear">
                <label>Nombre de la Categoría:</label>
                <input type="text" name="categoria" required>
                <button type="submit">Crear Categoría</button>
            </form>
        </div>

        <!-- Lista de categorías -->
        <h2>📋 Categorías Existentes</h2>
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Categoría</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categorias as $cat): ?>
                    <tr>
                        <td><?= $cat['id'] ?></td>
                        <td><?= htmlspecialchars($cat['categoria']) ?></td>
                        <td>
                            <a href="?editar=<?= $cat['id'] ?>" class="btn">✏️ Editar</a>
                            <a href="<?= APP_URL ?>admin/eliminar_categoria.php?id=<?= $cat['id'] ?>" class="btn btn-danger" onclick="return confirm('¿Eliminar esta categoría?')">🗑️ Eliminar</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Formulario de edición -->
        <?php if (isset($_GET['editar'])): ?>
            <?php
            $id_editar = intval($_GET['editar']);
            $cat_editar = null;
            foreach ($categorias as $c) {
                if ($c['id'] == $id_editar) {
                    $cat_editar = $c;
                    break;
                }
            }
            ?>
            <?php if ($cat_editar): ?>
                <div class="card" style="margin-top: 30px;">
                    <h2>✏️ Editar Categoría</h2>
                    <form method="POST">
                        <input type="hidden" name="action" value="editar">
                        <input type="hidden" name="id" value="<?= $cat_editar['id'] ?>">
                        <label>Nombre:</label>
                        <input type="text" name="categoria" value="<?= htmlspecialchars($cat_editar['categoria']) ?>" required>
                        <button type="submit">Actualizar Categoría</button>
                    </form>
                    <a href="<?= APP_URL ?>admin/categoria.php" class="btn" style="margin-top: 10px;">Cancelar</a>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <footer>
        &copy; <?= date('Y') ?> <?= APP_NAME ?>. Todos los derechos reservados.
    </footer>
</body>
</html>