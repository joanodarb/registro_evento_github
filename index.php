<?php
define('ABSPATH', true);
require_once 'includes/init.php';

if (isset($_SESSION['user_id'])) {
    header("Location: " . APP_URL . "panel.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bienvenido - <?= APP_NAME ?></title>
    <link rel="icon" href="<?= APP_URL ?>assets/images/favicon.png" type="image/png">
    <link rel="stylesheet" href="<?= APP_URL ?>assets/css/style.css">
    <link rel="stylesheet" href="<?= APP_URL ?>assets/css/index.css">
</head>
<body>
    <div class="index-container">
        <div class="logo">
            <img src="<?= APP_URL ?>assets/images/logo.png" alt="Logo <?= APP_NAME ?>">
            <h1><?= APP_NAME ?></h1>
        </div>

        <h1>Bienvenido al Sistema de Registro</h1>
        <p>Por favor, inicia sesión para continuar y gestionar los registros del evento.</p>

        <a href="<?= APP_URL ?>login.php" class="btn">Iniciar Sesión</a>

        <div class="footer">
            <p>&copy; <?= date('Y') ?> <?= APP_NAME ?>. Todos los derechos reservados.</p>
        </div>
    </div>
</body>
</html>