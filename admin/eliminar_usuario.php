<?php
// admin/eliminar_usuario.php

define('ABSPATH', true);
require_once '../includes/init.php';
require_once '../includes/auth.php';

if (!isAdmin()) {
    header('Location: ../acceso_no_permitido.php');
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    die("ID inválido.");
}

// Evitar eliminar al usuario actual (opcional pero recomendado)
if ($id == $_SESSION['user_id']) {
    header('Location: ' . APP_URL . 'admin/usuarios.php?error=No+puedes+eliminarte+a+ti+mismo');
    exit();
}

try {
    $stmt = $conn->prepare("DELETE FROM usuarios WHERE id = ?");
    $stmt->execute([$id]);

    header('Location: ' . APP_URL . 'admin/usuarios.php?msg=Usuario+eliminado+correctamente');
    exit();
} catch (PDOException $e) {
    error_log("Error al eliminar usuario: " . $e->getMessage());
    header('Location: ' . APP_URL . 'admin/usuarios.php?error=No+se+pudo+eliminar+el+usuario.+Puede+estar+en+uso.');
    exit();
}