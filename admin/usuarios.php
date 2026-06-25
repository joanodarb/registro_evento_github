<?php
// admin/usuarios.php

define('ABSPATH', true);
require_once '../includes/init.php';
require_once '../includes/auth.php';

if (!isAdmin()) {
    header('Location: ../acceso_no_permitido.php');
    exit();
}

// Mensajes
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
$usuario_editar = null;
$edit_id = null;

// Cargar niveles de acceso (necesario para formularios)
try {
    $stmt_nivel = $conn->query("SELECT id, des_nivel_acceso FROM nivel_acceso ORDER BY id");
    $niveles = $stmt_nivel->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error al cargar niveles de acceso.");
}

// ==========================
// CREAR USUARIO
// ==========================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'crear') {
    $username = trim($_POST['user_name'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $nivel_acceso = intval($_POST['id_nivel_acceso'] ?? 0);

    if (empty($username) || empty($password) || empty($email) || empty($nivel_acceso)) {
        $response = ['success' => false, 'message' => 'Todos los campos son obligatorios.'];
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $response = ['success' => false, 'message' => 'Correo electrónico inválido.'];
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO usuarios (user_name, password, email, id_nivel_acceso) VALUES (?, ?, ?, ?)");
            $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $email, $nivel_acceso]);
            header('Location: ' . APP_URL . 'admin/usuarios.php?msg=Usuario+creado+correctamente');
            exit();
        } catch (PDOException $e) {
            error_log("Error al crear usuario: " . $e->getMessage());
            $response = ['success' => false, 'message' => 'Error al crear el usuario.'];
        }
    }
}

// ==========================
// EDITAR USUARIO
// ==========================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'editar') {
    $id = intval($_POST['id'] ?? 0);
    $username = trim($_POST['user_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $nivel_acceso = intval($_POST['id_nivel_acceso'] ?? 0);

    if ($id <= 0 || empty($username) || empty($email) || empty($nivel_acceso)) {
        $response = ['success' => false, 'message' => 'Datos inválidos.'];
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $response = ['success' => false, 'message' => 'Correo electrónico inválido.'];
    } else {
        try {
            $stmt = $conn->prepare("UPDATE usuarios SET user_name = ?, email = ?, id_nivel_acceso = ? WHERE id = ?");
            $stmt->execute([$username, $email, $nivel_acceso, $id]);
            header('Location: ' . APP_URL . 'admin/usuarios.php?msg=Usuario+actualizado+correctamente');
            exit();
        } catch (PDOException $e) {
            error_log("Error al actualizar usuario: " . $e->getMessage());
            $response = ['success' => false, 'message' => 'Error al actualizar usuario.'];
        }
    }
}

// Si hay un ID en GET para editar, cargar datos
if (isset($_GET['editar'])) {
    $edit_id = intval($_GET['editar']);
    try {
        $stmt = $conn->prepare("SELECT id, user_name, email, id_nivel_acceso FROM usuarios WHERE id = ?");
        $stmt->execute([$edit_id]);
        $usuario_editar = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$usuario_editar) {
            header('Location: ' . APP_URL . 'admin/usuarios.php?error=Usuario+no+encontrado');
            exit();
        }
    } catch (PDOException $e) {
        error_log("Error al cargar usuario para edición: " . $e->getMessage());
        header('Location: ' . APP_URL . 'admin/usuarios.php?error=Error+al+cargar+usuario');
        exit();
    }
}

// ==========================
// OBTENER LISTA DE USUARIOS
// ==========================
try {
    $stmt = $conn->prepare("SELECT u.id, u.user_name, u.email, n.des_nivel_acceso FROM usuarios u JOIN nivel_acceso n ON u.id_nivel_acceso = n.id ORDER BY u.id DESC");
    $stmt->execute();
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error al obtener usuarios: " . $e->getMessage());
    die("Error al cargar usuarios.");
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios del Sistema - <?= APP_NAME ?></title>
    <link rel="icon" href="<?= APP_URL ?>assets/images/favicon.png" type="image/png">
    <link rel="stylesheet" href="<?= APP_URL ?>assets/css/style.css">
</head>
<body>
    <header>
        <div class="logo">
            <img src="<?= APP_URL ?>assets/images/logo.png" alt="Logo <?= APP_NAME ?>">
            <h1>Usuarios del Sistema</h1>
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

        <h1>👥 Gestión de Usuarios</h1>

        <!-- Botón para nuevo usuario -->
        <?php if (!$usuario_editar): ?>
            <div class="text-end mb-3">
                <button id="btnMostrarCrear" class="btn">➕ Nuevo Usuario</button>
            </div>
        <?php endif; ?>

        <!-- Formulario de creación (oculto por defecto) -->
        <?php if (!$usuario_editar): ?>
            <div id="formCrear" class="card" style="display: none; margin-bottom: 30px;">
                <h2>➕ Crear Nuevo Usuario</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="crear">
                    <label>Nombre de Usuario *</label>
                    <input type="text" name="user_name" required>

                    <label>Contraseña *</label>
                    <input type="password" name="password" required>

                    <label>Email *</label>
                    <input type="email" name="email" required>

                    <label>Nivel de Acceso *</label>
                    <select name="id_nivel_acceso" required>
                        <option value="">Seleccionar...</option>
                        <?php foreach ($niveles as $nivel): ?>
                            <option value="<?= $nivel['id'] ?>"><?= htmlspecialchars($nivel['des_nivel_acceso']) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit">Crear Usuario</button>
                    <button type="button" id="btnCancelarCrear" class="btn" style="margin-left: 10px;">Cancelar</button>
                </form>
            </div>
        <?php endif; ?>

        <!-- Formulario de edición -->
        <?php if ($usuario_editar): ?>
            <div class="card" style="margin-bottom: 30px;">
                <h2>✏️ Editar Usuario: <?= htmlspecialchars($usuario_editar['user_name']) ?></h2>
                <form method="POST">
                    <input type="hidden" name="action" value="editar">
                    <input type="hidden" name="id" value="<?= $usuario_editar['id'] ?>">
                    
                    <label>Nombre de Usuario *</label>
                    <input type="text" name="user_name" value="<?= htmlspecialchars($usuario_editar['user_name']) ?>" required>

                    <label>Email *</label>

                    <input type="email" name="email" value="<?= htmlspecialchars($usuario_editar['email']) ?>" required>

                    <label>Nivel de Acceso *</label>
                    <select name="id_nivel_acceso" required>
                        <option value="">Seleccionar...</option>
                        <?php foreach ($niveles as $nivel): ?>
                            <option value="<?= $nivel['id'] ?>" <?= $usuario_editar['id_nivel_acceso'] == $nivel['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($nivel['des_nivel_acceso']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit">Actualizar Usuario</button>
                    <a href="<?= APP_URL ?>admin/usuarios.php" class="btn" style="margin-left: 10px;">Cancelar</a>
                </form>
            </div>
        <?php endif; ?>

        <!-- Tabla de usuarios -->
        <h2>📋 Usuarios Existentes</h2>
        <?php if (empty($usuarios)): ?>
            <p>No hay usuarios registrados.</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Usuario</th>
                        <th>Email</th>
                        <th>Rol</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $u): ?>
                        <tr>
                            <td><?= $u['id'] ?></td>
                            <td><?= htmlspecialchars($u['user_name']) ?></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><?= htmlspecialchars($u['des_nivel_acceso']) ?></td>
                            <td>
                                <a href="?editar=<?= $u['id'] ?>" class="btn">✏️ Editar</a>
                                <a href="<?= APP_URL ?>admin/eliminar_usuario.php?id=<?= $u['id'] ?>" class="btn btn-danger" onclick="return confirm('¿Estás seguro de eliminar este usuario?')">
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

    <script>
        // Mostrar/ocultar formulario de creación
        document.getElementById('btnMostrarCrear')?.addEventListener('click', function() {
            document.getElementById('formCrear').style.display = 'block';
            this.style.display = 'none';
        });

        document.getElementById('btnCancelarCrear')?.addEventListener('click', function() {
            document.getElementById('formCrear').style.display = 'none';
            document.getElementById('btnMostrarCrear').style.display = 'inline-block';
        });
    </script>
</body>
</html>