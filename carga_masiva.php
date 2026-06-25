<?php
// carga_masiva.php

define('ABSPATH', true);
require_once 'includes/init.php';
require_once 'includes/auth.php';

if ($_SESSION['user_role'] != 1 && $_SESSION['user_role'] != 2) {
    header('Location: acceso_no_permitido.php');
    exit();
}

$response = [];

// Si se solicita el CSV modelo
if (isset($_GET['descargar_modelo'])) {
    $filename = 'modelo_carga_masiva.csv';
    $headers = [
        'id_categoria', 'id_documento', 'nro_documento', 'apellido_paterno', 'apellido_materno',
        'nombres', 'pais', 'empresa', 'cargo', 'telefono', 'email', 'data01', 'data02', 'data03', 'data04', 'data05'
    ];

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $output = fopen('php://output', 'w');
    fputcsv($output, $headers);
    fputcsv($output, [
        '1', '1', '12345678', 'Pérez', 'Gómez', 'Juan', 'Perú', 'Empresa S.A.', 'Gerente', '999888777', 'juan@empresa.com',
        'Extra1', 'Extra2', 'Extra3', 'Extra4', 'Extra5'
    ]);
    fclose($output);
    exit();
}

// Procesar carga masiva
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['archivo'])) {
    $file = $_FILES['archivo'];

    // Validar archivo
    $allowedExtensions = ['csv'];
    $fileExtension = pathinfo($file['name'], PATHINFO_EXTENSION);

    if (!in_array(strtolower($fileExtension), $allowedExtensions)) {
        $response = ['success' => false, 'message' => 'Solo se permiten archivos CSV.'];
    } elseif ($file['error'] !== UPLOAD_ERR_OK) {
        $response = ['success' => false, 'message' => 'Error al subir el archivo.'];
    } else {
        $uploadDir = __DIR__ . '/uploads/';
        $newFileName = 'carga_' . date('YmdHis') . '.csv';
        $uploadFile = $uploadDir . $newFileName;

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        if (move_uploaded_file($file['tmp_name'], $uploadFile)) {
            $handle = fopen($uploadFile, 'r');
            if ($handle === false) {
                $response = ['success' => false, 'message' => 'No se pudo abrir el archivo.'];
            } else {
                $headers = fgetcsv($handle);
                if ($headers === false || count($headers) < 3) {
                    $response = ['success' => false, 'message' => 'El archivo CSV no tiene el formato correcto.'];
                } else {
                    $conn->beginTransaction();
                    $count = 0;
                    $errors = 0;

                    while (($data = fgetcsv($handle, 1000, ',')) !== false) {
                        if (count($data) < 3 || empty(trim($data[2])) || empty(trim($data[3])) || empty(trim($data[5]))) {
                            $errors++;
                            continue; // nro_documento, apellido_paterno, nombres son obligatorios
                        }

                        $nro_documento = trim($data[2]);
                        $id_documento = intval($data[1]);

                        // Verificar si ya existe
                        try {
                            $stmt_check = $conn->prepare("SELECT id FROM personas WHERE id_documento = ? AND nro_documento = ?");
                            $stmt_check->execute([$id_documento, $nro_documento]);
                            if ($stmt_check->fetch()) {
                                $errors++;
                                continue;
                            }

                            $stmt = $conn->prepare("INSERT INTO personas (
                                id_categoria, id_documento, nro_documento, apellido_paterno, apellido_materno,
                                nombres, pais, empresa, cargo, telefono, email, data01, data02, data03, data04, data05, fecha_ingreso
                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");

                            $params = array_map('trim', array_slice($data, 0, 16));
                            // Rellenar con NULL si faltan campos
                            while (count($params) < 16) $params[] = null;

                            $stmt->execute($params);
                            $count++;
                        } catch (PDOException $e) {
                            error_log("Error al insertar fila: " . $e->getMessage());
                            $errors++;
                            $conn->rollback();
                            break;
                        }
                    }

                    fclose($handle);
                    $conn->commit();

                    $msg = "$count registros insertados.";
                    if ($errors > 0) {
                        $msg .= " $errors registros omitidos (duplicados o faltantes).";
                    }
                    $response = ['success' => true, 'message' => $msg];
                }
            }
        } else {
            $response = ['success' => false, 'message' => 'No se pudo mover el archivo.'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carga Masiva - <?= APP_NAME ?></title>
    <link rel="icon" href="<?= APP_URL ?>assets/images/favicon.png" type="image/png">
    <link rel="stylesheet" href="<?= APP_URL ?>assets/css/csv.css">
</head>
<body>
    <header>
        <div class="logo">
            <img src="<?= APP_URL ?>assets/images/logo.png" alt="Logo <?= APP_NAME ?>">
            <h1>Carga Masiva de Registros</h1>
        </div>
        <nav>
            <a href="<?= APP_URL ?>panel.php" class="btn-nav">Panel</a>
            <a href="<?= APP_URL ?>logout.php" class="btn-nav">Cerrar Sesión</a>
        </nav>
    </header>

    <main class="container">
        <?php if (!empty($response)): ?>
            <div class="alert <?= $response['success'] ? 'success' : 'error' ?>">
                <?= htmlspecialchars($response['message']) ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <h3>📤 Carga Masiva de Participantes</h3>
            <p>Sube un archivo CSV con los datos de los participantes. Usa el modelo para asegurar el formato correcto.</p>

            <a href="?descargar_modelo=1" class="btn-download">
                ⬇️ Descargar Modelo CSV
            </a>

            <form method="POST" enctype="multipart/form-data" class="upload-form">
                <label for="archivo">Seleccionar archivo CSV:</label>
                <input type="file" name="archivo" id="archivo" accept=".csv" required>
                <button type="submit" class="btn-submit">Subir y Procesar</button>
            </form>
        </div>

        <div class="instructions">
            <h4>📌 Instrucciones:</h4>
            <ul>
                <li>El archivo debe estar en formato <strong>CSV (valores separados por comas)</strong>.</li>
                <li>Los campos obligatorios son: <strong>Categoría, Documento, Nro Documento, Apellido Paterno, Nombres</strong>.</li>
                <li>Si un registro ya existe, será omitido.</li>
                <li>Puedes dejar campos vacíos si no aplican.</li>
            </ul>
        </div>
    </main>

    <footer>
        &copy; <?= date('Y') ?> <?= APP_NAME ?>. Todos los derechos reservados.
    </footer>
</body>
</html>