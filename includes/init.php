<?php
// Evitar acceso directo
if (!defined('ABSPATH') || !ABSPATH) {
    exit('Acceso no permitido');
}

// === Paso 0: Forzar HTTPS (antes de cualquier cosa) ===
if (php_sapi_name() !== 'cli' && !empty($_SERVER['HTTP_HOST'])) {
    $is_https = !empty($_SERVER['HTTPS']) 
                || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
                || (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on');

    if (!$is_https) {
        $url = 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
        header("Location: $url", true, 301);
        exit();
    }
}

// === Paso 1: Definir rutas básicas ===
define('BASE_PATH', dirname(__DIR__));
define('INCLUDES_PATH', BASE_PATH . '/includes');
define('ASSETS_PATH', BASE_PATH . '/assets');

// === Paso 2: Cargar configuración ===
$config_file = INCLUDES_PATH . '/config.php';
if (!file_exists($config_file)) {
    die('Error: No se encontró el archivo de configuración: ' . htmlspecialchars($config_file));
}
require_once $config_file;

// === Paso 3: Configurar sesión ===
$session_path = BASE_PATH . '/sessions';
if (!is_dir($session_path)) {
    if (!mkdir($session_path, 0755, true)) {
        die('Error: No se pudo crear la carpeta de sesiones.');
    }
}
if (!is_writable($session_path)) {
    die('Error: La carpeta de sesiones no es escribible: ' . htmlspecialchars($session_path));
}
session_save_path($session_path);

// Detectar HTTPS de forma robusta (para la cookie)
$is_secure = !empty($_SERVER['HTTPS']) 
             || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
             || (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => $_SERVER['HTTP_HOST'] ?? '',
        'secure'   => $is_secure,
        'httponly' => true,
        'samesite' => 'Strict'
    ]);
    session_start();
}

// ✅ Forzar zona horaria a Lima, Perú
date_default_timezone_set('America/Lima');

// === Paso 4: Configuración de errores (desarrollo/producción) ===
error_reporting(E_ALL);
ini_set('display_errors', 0); // Cambia a 1 solo en desarrollo
ini_set('log_errors', 1);

// === Paso 5: Cargar archivos requeridos ===
$required_files = [
    INCLUDES_PATH . '/functions.php',
    INCLUDES_PATH . '/database.php'
];

foreach ($required_files as $file) {
    if (!file_exists($file)) {
        die("Archivo requerido no encontrado: " . htmlspecialchars(basename($file)));
    }
}

try {
    require_once INCLUDES_PATH . '/functions.php';
    require_once INCLUDES_PATH . '/database.php';
} catch (Throwable $e) {
    die("Error al cargar componentes: " . htmlspecialchars($e->getMessage()));
}
?>