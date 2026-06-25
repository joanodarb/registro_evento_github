<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Acceso no permitido</title>
</head>
<body>
    <h1>Acceso no permitido</h1>
    <p>No tienes permiso para acceder a esta página.</p>
    <a href="panel.php">Volver al panel</a>
</body>
</html>