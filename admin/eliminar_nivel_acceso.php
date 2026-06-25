<?php
// admin/eliminar_nivel_acceso.php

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

// Evitar eliminar niveles asignados a usuarios (opcional pero recomendado)
try {
    $stmt_check = $conn->prepare("SELECT 1 FROM usuarios WHERE id_nivel_acceso = ? LIMIT 1");
    $stmt_check->execute([$id]);
    if ($stmt_check->fetch()) {
        header('Location: ' . APP_URL . 'admin/nivel_acceso.php?error=No+se+puede+eliminar+el+nivel.+Hay+usuarios+asignados.');
        exit();
    }
} catch (PDOException $e) {
    error_log("Error al verificar usuarios: " . $e->getMessage());
}

try {
    $stmt = $conn->prepare("DELETE FROM nivel_acceso WHERE id = ?");
    $stmt->execute([$id]);

    header('Location: ' . APP_URL . 'admin/nivel_acceso.php?msg=Nivel+eliminado+correctamente');
    exit();
} catch (PDOException $e) {
    error_log("Error al eliminar nivel: " . $e->getMessage());
    header('Location: ' . APP_URL . 'admin/nivel_acceso.php?error=No+se+pudo+eliminar+el+nivel.');
    exit();
}