<?php
// admin/eliminar_categoria.php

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

try {
    $stmt = $conn->prepare("DELETE FROM categoria WHERE id = ?");
    $stmt->execute([$id]);

    header('Location: ' . APP_URL . 'admin/categoria.php?msg=Categoría+eliminada+correctamente');
    exit();
} catch (PDOException $e) {
    error_log("Error al eliminar categoría: " . $e->getMessage());
    header('Location: ' . APP_URL . 'admin/categoria.php?error=No+se+pudo+eliminar+la+categoría.+Puede+estar+en+uso.');
    exit();
}