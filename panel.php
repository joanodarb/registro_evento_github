<?php
// panel.php

define('ABSPATH', true);
require_once 'includes/init.php';
require_once 'includes/auth.php';

try {
    $stmt = $conn->query("SELECT COUNT(*) FROM personas WHERE estado = 1");
    $totalPersonas = $stmt->fetchColumn();

    $stmt = $conn->query("SELECT COUNT(*) FROM registro");
    $totalRegistros = $stmt->fetchColumn();

    $stmt = $conn->query("SELECT COUNT(*) FROM usuarios");
    $totalUsuarios = $stmt->fetchColumn();
} catch (PDOException $e) {
    error_log("Error al obtener estadísticas: " . $e->getMessage());
    die("Ha ocurrido un error al cargar el panel.");
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración - <?= APP_NAME ?></title>
    <link rel="icon" href="<?= APP_URL ?>assets/images/favicon.png" type="image/png">
    <link rel="stylesheet" href="<?= APP_URL ?>assets/css/style.css"> <!-- Estilos generales -->
    <link rel="stylesheet" href="<?= APP_URL ?>assets/css/panel.css">  <!-- Estilos específicos del panel -->
</head>
<body>
    <header>
        <div class="logo">
            <img src="<?= APP_URL ?>assets/images/logo.png" alt="Logo <?= APP_NAME ?>">
            <h1>Panel de Administración</h1>
        </div>
        <nav>
            <a href="<?= APP_URL ?>panel.php">Panel</a>
            <a href="<?= APP_URL ?>logout.php">Cerrar Sesión</a>
        </nav>
    </header>

    <div class="container">
        <h1>Bienvenido, <?= htmlspecialchars($_SESSION['user_name']) ?> 👋</h1>

        <!-- Menú por Rol -->
        <div class="actions">
            <?php if ($_SESSION['user_role'] == 1): // ADMINISTRADOR ?>
                <a href="<?= APP_URL ?>registro.php">📝 Registrar Persona</a>
                <a href="<?= APP_URL ?>admin/categoria.php">🏷️ Categorías</a>
                <a href="<?= APP_URL ?>admin/documento.php">📄 Tipos de Documento</a>
                <a href="<?= APP_URL ?>admin/nivel_acceso.php">🔐 Niveles de Acceso</a>
                <a href="<?= APP_URL ?>admin/usuarios.php">👥 Usuarios del Sistema</a>
                <a href="<?= APP_URL ?>admin/admin_plantillas.php">🎨 Plantillas de Impresión</a>
                <a href="<?= APP_URL ?>admin/reportes.php">📊 Reportes</a>
                <a href="<?= APP_URL ?>carga_masiva.php">📥 Carga Masiva</a>
				<a href="<?= APP_URL ?>listado_eliminados.php">🗑️ Listado Eliminados</a>
                <a href="<?= APP_URL ?>acceso.php">👁️ Control Acceso</a>

            <?php elseif ($_SESSION['user_role'] == 2): // REGISTRO ?>
                <a href="<?= APP_URL ?>registro.php">📝 Registrar Persona</a>
                <a href="<?= APP_URL ?>admin/reportes.php">📊 Ver Reportes</a>

            <?php elseif ($_SESSION['user_role'] == 3): // ACCESO ?>
                <a href="<?= APP_URL ?>acceso.php">👁️ Control Acceso</a>
                <a href="<?= APP_URL ?>admin/reportes.php">📊 Ver Reportes</a>

            <?php else: ?>
                <p>No tienes permisos asignados.</p>
            <?php endif; ?>
        </div>

        <!-- Estadísticas (ahora debajo de los botones) -->
        <div class="stats">
            <div class="card">
                <h3>Personas Registradas</h3>
                <p><?= $totalPersonas ?></p>
            </div>
            <div class="card">
                <h3>Registros Totales</h3>
                <p><?= $totalRegistros ?></p>
            </div>
            <div class="card">
                <h3>Usuarios del Sistema</h3>
                <p><?= $totalUsuarios ?></p>
            </div>
        </div>
    </div>

    <footer>
        &copy; <?= date('Y') ?> <?= APP_NAME ?>. Todos los derechos reservados.
    </footer>
</body>
</html>