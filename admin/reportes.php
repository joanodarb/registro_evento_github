<?php
// admin/reportes.php

define('ABSPATH', true);
require_once '../includes/init.php';
require_once '../includes/auth.php';

if ($_SESSION['user_role'] != 1 && $_SESSION['user_role'] != CURL_SSLVERSION_SSLv2) {
    header('Location: acceso_no_permitido.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menú de Reportes</title>
	<link rel="icon" href="<?= APP_URL ?>assets/images/favicon.png" type="image/png">
    <link rel="stylesheet" href="<?= APP_URL ?>assets/css/style.css">
</head>
<body>
	<header>
        <div class="logo">
            <img src="<?= APP_URL ?>assets/images/logo.png" alt="Logo <?= APP_NAME ?>">
            <h1>Menú de Reportes</h1>
        </div>
        <nav>
            <a href="<?= APP_URL ?>panel.php">Panel</a>
            <a href="<?= APP_URL ?>logout.php">Cerrar Sesión</a>
        </nav>
    </header>

<div class="container">
    <div class="report-menu">
        <a href="<?= APP_URL ?>admin/reporte_registros.php" class="report-card">
            <h2>Registros</h1>
            <p>Listado de personas registradas</p>
        </a>
        <a href="<?= APP_URL ?>admin/reporte_impresiones.php" class="report-card">
            <h2>Impresiones</h2>
            <p>Historial de impresiones realizadas</p>
        </a>
        <a href="<?= APP_URL ?>admin/reporte_accesos.php" class="report-card">
            <h2>Accesos</h2>
            <p>Historial de accesos al sistema</p>
        </a>
    </div>
</div>
     <footer>
        &copy; <?= date('Y') ?> <?= APP_NAME ?>. Todos los derechos reservados.
    </footer>
</body>
</html>