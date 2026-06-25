<?php
// acceso.php

define('ABSPATH', true);
require_once 'includes/init.php';
require_once 'includes/auth.php';

if ($_SESSION['user_role'] != 1 && $_SESSION['user_role'] != 3) {
    header('Location: acceso_no_permitido.php');
    exit();
}

$response = [];
$persona = null;
$personas = [];
$mostrar_bienvenida = false;
$id_registro_persona = null;

// Registro de acceso y mostrar bienvenida
if (isset($_POST['registrar_acceso']) && isset($_POST['id_registro'])) {
    $id_registro_persona = intval($_POST['id_registro']); // Este es personas.id
    if ($id_registro_persona > 0) {
        try {
            // ✅ Verificar que la persona exista y esté activa
            $stmt = $conn->prepare("SELECT id, nombres, apellido_paterno, apellido_materno FROM personas WHERE id = ? AND estado = 1");
            $stmt->execute([$id_registro_persona]);
            $persona = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$persona) {
                $response = ['success' => false, 'message' => 'Persona no encontrada o inactiva.'];
            } else {
                // ✅ Buscar si tiene un registro asociado
                $stmt = $conn->prepare("SELECT id FROM registro WHERE id_persona = ? ORDER BY fecha_registro DESC LIMIT 1");
                $stmt->execute([$id_registro_persona]);
                $registro = $stmt->fetch();

                if (!$registro) {
                    // ✅ Persona existe, pero no está registrada en el evento
                    $response = [
                        'success' => false,
                        'message' => "La persona <strong>{$persona['nombres']} {$persona['apellido_paterno']}</strong> está en la base de datos, pero <strong>no tiene registro en este evento</strong>. No se puede registrar acceso."
                    ];
                } else {
                    // ✅ Todo correcto: registrar acceso
                    $id_registro = $registro['id']; // registro.id

                    $stmt = $conn->prepare("INSERT INTO acceso (id_registro, fecha_acceso, usuario) VALUES (?, NOW(), ?)");
                    $stmt->execute([$id_registro, $_SESSION['user_name']]);

                    $mostrar_bienvenida = true;
                }
            }
        } catch (Exception $e) {
            error_log("Error al registrar acceso: " . $e->getMessage());
            $response = ['success' => false, 'message' => 'Error interno al registrar acceso.'];
        }
    }
}

// Búsqueda solo si hay POST y NO es para registrar acceso
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['registrar_acceso'])) {
    $metodo = $_POST['metodo'] ?? '';
    $valor = trim($_POST['valor'] ?? '');

    if (empty($metodo) || empty($valor)) {
        $response = ['success' => false, 'message' => 'Selecciona un método y escribe un valor.'];
    } else {
        // Validar que el método sea uno permitido
        $metodos_validos = ['id', 'documento', 'apellido', 'qr'];
        if (!in_array($metodo, $metodos_validos)) {
            $response = ['success' => false, 'message' => 'Método de búsqueda no válido.'];
        } else {
            try {
                $sql = "";
                $params = [];

                switch ($metodo) {
                    case 'id':
                        $sql = "SELECT p.id, p.nombres, p.apellido_paterno, p.apellido_materno, c.categoria, d.des_documento, p.nro_documento, p.empresa, p.cargo 
                                FROM personas p 
                                JOIN categoria c ON p.id_categoria = c.id 
                                JOIN documento d ON p.id_documento = d.id 
                                WHERE p.id = ? AND p.estado = 1";
                        $params = [$valor];
                        break;

                    case 'documento':
                        $sql = "SELECT p.id, p.nombres, p.apellido_paterno, p.apellido_materno, c.categoria, d.des_documento, p.nro_documento, p.empresa, p.cargo 
                                FROM personas p 
                                JOIN categoria c ON p.id_categoria = c.id 
                                JOIN documento d ON p.id_documento = d.id 
                                WHERE p.nro_documento = ? AND p.estado = 1";
                        $params = [$valor];
                        break;

                    case 'apellido':
                        $sql = "SELECT p.id, p.nombres, p.apellido_paterno, p.apellido_materno, c.categoria, d.des_documento, p.nro_documento, p.empresa, p.cargo 
                                FROM personas p 
                                JOIN categoria c ON p.id_categoria = c.id 
                                JOIN documento d ON p.id_documento = d.id 
                                WHERE p.apellido_paterno LIKE ? AND p.estado = 1 
                                ORDER BY p.apellido_paterno LIMIT 50";
                        $params = ['%' . $valor . '%'];
                        break;

                    case 'qr':
                        $sql = "SELECT p.id, p.nombres, p.apellido_paterno, p.apellido_materno, c.categoria, d.des_documento, p.nro_documento, p.empresa, p.cargo 
                                FROM personas p 
                                JOIN categoria c ON p.id_categoria = c.id 
                                JOIN documento d ON p.id_documento = d.id 
                                WHERE p.id = ? AND p.estado = 1";
                        $params = [$valor];
                        break;
                }

                $stmt = $conn->prepare($sql);
                $stmt->execute($params);
                $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if (empty($resultados)) {
                    $response = ['success' => false, 'message' => 'No se encontró ninguna persona.'];
                } elseif (count($resultados) == 1) {
                    $persona = $resultados[0];
                } else {
                    $personas = $resultados;
                }
            } catch (PDOException $e) {
                error_log("Error en búsqueda: " . $e->getMessage());
                $response = ['success' => false, 'message' => 'Error al buscar persona.'];
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Acceso - <?= APP_NAME ?></title>
    <link rel="icon" href="<?= APP_URL ?>assets/images/favicon.png" type="image/png">
    <link rel="stylesheet" href="<?= APP_URL ?>assets/css/style.css">
    <link rel="stylesheet" href="<?= APP_URL ?>assets/css/acceso.css">
    <style>
        /* Pantalla de bienvenida */
        .bienvenida {
            text-align: center;
            padding: 50px 20px;
            background: linear-gradient(135deg, #004c99, #007BFF);
            color: white;
            height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 9999;
            animation: fadeIn 1s ease-in;
        }

        .bienvenida h1 {
            font-size: 4rem;
            margin: 0;
            text-shadow: 2px 2px 8px rgba(0,0,0,0.3);
        }

        .bienvenida p {
            font-size: 3rem;
            margin: 20px 0 0;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .btn-regresar {
            margin-top: 30px;
            padding: 15px 30px;
            font-size: 1.2rem;
            background: white;
            color: #004c99;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-regresar:hover {
            background: #f0f0f0;
            transform: scale(1.05);
        }

        /* Centrar tarjeta de persona única */
        .card-container {
            display: flex;
            justify-content: center;
            margin: 20px 0;
        }

        .card {
            width: 100%;
            max-width: 600px;
            text-align: left;
        }

        /* Mensaje de error destacado */
        .alert-error-destacado {
            background-color: #f8d7da;
            color: #721c24;
            padding: 1rem;
            border: 2px solid #f5c6cb;
            border-radius: 0.5rem;
            margin: 1rem 0;
            font-weight: bold;
            text-align: center;
        }

        /* Lector QR */
        #lectorQR {
            display: none;
            margin: 20px auto;
            width: 100%;
            max-width: 400px;
        }

        #previewQR {
            width: 100%;
            height: 300px;
            border: 2px solid #004c99;
            border-radius: 10px;
            background: black;
            margin-bottom: 10px;
        }

        .btn-qr {
            background: #28a745;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
            width: 100%;
            margin-bottom: 10px;
        }

        .btn-qr:hover {
            background: #218838;
        }

        .btn-cerrar-qr {
            background: #dc3545;
            color: white;
            padding: 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            width: 100%;
        }
    </style>
</head>
<body>
    <?php if ($mostrar_bienvenida && $persona): ?>
        <div class="bienvenida">
            <h1><?= htmlspecialchars($persona['nombres'] . ' ' . $persona['apellido_paterno']) ?></h1>
            <p>¡Bienvenido(a) al evento!</p>
            <button onclick="window.location='acceso.php'" class="btn-regresar">
                ← Registrar Otro Acceso
            </button>
        </div>
    <?php else: ?>
        <header>
            <div class="logo">
                <img src="<?= APP_URL ?>assets/images/logo.png" alt="Logo <?= APP_NAME ?>">
                <h1>Control de Acceso</h1>
            </div>
            <nav>
                <a href="<?= APP_URL ?>panel.php">Panel</a>
                <a href="<?= APP_URL ?>logout.php">Cerrar Sesión</a>
            </nav>
        </header>

        <div class="container">
            <h1>Buscar Persona</h1>

            <?php if (!empty($response)): ?>
                <div class="alert <?= $response['success'] ? 'success' : 'error' ?>">
                    <?= is_string($response['message']) ? $response['message'] : htmlspecialchars($response['message']) ?>
                </div>
            <?php endif; ?>

            <!-- Selector de método -->
            <form method="POST" id="formularioBusqueda" style="margin-bottom: 30px;">
                <label><strong>Método de Búsqueda:</strong></label>
                <div style="display: flex; gap: 10px; margin: 10px 0; flex-wrap: wrap;">
                    <label style="display: flex; align-items: center; gap: 5px;">
                        <input type="radio" name="metodo" value="id" <?= !isset($_POST['metodo']) || $_POST['metodo'] === 'id' ? 'checked' : '' ?> onchange="toggleCamara()">
                        ID Registro
                    </label>
                    <label style="display: flex; align-items: center; gap: 5px;">
                        <input type="radio" name="metodo" value="documento" <?= $_POST['metodo'] === 'documento' ? 'checked' : '' ?> onchange="toggleCamara()">
                        Documento
                    </label>
                    <label style="display: flex; align-items: center; gap: 5px;">
                        <input type="radio" name="metodo" value="apellido" <?= $_POST['metodo'] === 'apellido' ? 'checked' : '' ?> onchange="toggleCamara()">
                        Apellido
                    </label>
                    <label style="display: flex; align-items: center; gap: 5px;">
                        <input type="radio" name="metodo" value="qr" <?= $_POST['metodo'] === 'qr' ? 'checked' : '' ?> onchange="toggleCamara()">
                        Código QR
                    </label>
                </div>

                <div id="inputValor" style="margin: 15px 0;">
                    <input 
                        type="text" 
                        name="valor" 
                        id="inputTexto"
                        value="<?= htmlspecialchars($_POST['valor'] ?? '') ?>" 
                        placeholder="Escribe el valor aquí"
                        autofocus
                        style="width: 100%; padding: 12px; font-size: 1rem; border: 1px solid #ccc; border-radius: 8px;"
                    >
                </div>

                <div id="lectorQR">
                    <video id="previewQR" autoplay playsinline></video>
                    <button type="button" onclick="detenerCamara()" class="btn-cerrar-qr">Cerrar Cámara</button>
                </div>

                <button type="submit" class="btn">🔍 Buscar</button>
                <button type="button" id="btnAbrirCamara" style="display:none;" class="btn-qr" onclick="iniciarCamara()">
                    📷 Abrir Cámara para QR
                </button>
            </form>

            <!-- Resultados -->
            <?php if (isset($persona) && $persona): ?>
                <div class="card-container">
                    <div class="card">
                        <h3>Datos de la Persona</h3>
                        <p><strong>Nombre:</strong> <?= htmlspecialchars($persona['nombres']) ?> <?= htmlspecialchars($persona['apellido_paterno']) ?> <?= htmlspecialchars($persona['apellido_materno'] ?? '') ?></p>
                        <p><strong>Documento:</strong> <?= htmlspecialchars($persona['des_documento']) ?>: <?= htmlspecialchars($persona['nro_documento']) ?></p>
                        <p><strong>Categoría:</strong> <?= htmlspecialchars($persona['categoria']) ?></p>
                        <p><strong>Empresa:</strong> <?= htmlspecialchars($persona['empresa'] ?? 'No registrada') ?></p>
                        <p><strong>Cargo:</strong> <?= htmlspecialchars($persona['cargo'] ?? 'No registrado') ?></p>

                        <form method="POST" style="margin-top: 20px;">
                            <input type="hidden" name="id_registro" value="<?= $persona['id'] ?>">
                            <button type="submit" name="registrar_acceso" class="btn btn-success">
                                ✅ Registrar Acceso
                            </button>
                        </form>
                    </div>
                </div>
            <?php elseif (isset($personas) && !empty($personas)): ?>
                <h3>Resultados (<?= count($personas) ?> encontrados)</h3>
                <?php foreach ($personas as $p): ?>
                    <div class="result-item">
                        <div>
                            <strong><?= htmlspecialchars($p['nombres']) ?> <?= htmlspecialchars($p['apellido_paterno']) ?> <?= htmlspecialchars($p['apellido_materno'] ?? '') ?></strong><br>
                            <small><strong><?= htmlspecialchars($p['des_documento']) ?>:</strong> <?= htmlspecialchars($p['nro_documento']) ?> | <strong>Empresa:</strong> <?= htmlspecialchars($p['empresa'] ?? 'N/A') ?> | <strong>Cargo:</strong> <?= htmlspecialchars($p['cargo'] ?? 'N/A') ?> | <strong>Cat:</strong> <?= htmlspecialchars($p['categoria']) ?></small>
                        </div>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="id_registro" value="<?= $p['id'] ?>">
                            <button type="submit" name="registrar_acceso" class="btn btn-success btn-small">
                                ✅ Registrar
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <footer>
            &copy; <?= date('Y') ?> <?= APP_NAME ?>. Todos los derechos reservados.
        </footer>
    <?php endif; ?>

    <!-- Script para leer QR desde cámara -->
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
    <script>
        let stream = null;

        function toggleCamara() {
            const metodo = document.querySelector('input[name="metodo"]:checked')?.value;
            const btnCamara = document.getElementById('btnAbrirCamara');
            const inputValor = document.getElementById('inputValor');
            const lectorQR = document.getElementById('lectorQR');

            if (metodo === 'qr' && btnCamara) {
                btnCamara.style.display = 'block';
                inputValor.style.display = 'none';
                lectorQR.style.display = 'block';
            } else {
                btnCamara.style.display = 'none';
                inputValor.style.display = 'block';
                lectorQR.style.display = 'none';
                detenerCamara();
            }
        }

        function iniciarCamara() {
            const video = document.getElementById('previewQR');
            navigator.mediaDevices.getUserMedia({ video: { facingMode: "environment" } })
                .then(function(s) {
                    stream = s;
                    video.srcObject = s;
                    setTimeout(() => escanearQR(), 500);
                })
                .catch(err => {
                    alert("No se pudo acceder a la cámara: " + err.message);
                });
        }

        function detenerCamara() {
            if (stream) {
                stream.getTracks().forEach(track => track.stop());
                stream = null;
            }
            document.getElementById('lectorQR').style.display = 'none';
            document.getElementById('inputValor').style.display = 'block';
        }

        function escanearQR() {
            const video = document.getElementById('previewQR');
            const canvas = document.createElement('canvas');
            const ctx = canvas.getContext('2d');

            if (video.readyState === 4) {
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                
                const code = jsQR(imageData.data, canvas.width, canvas.height, {
                    inversionAttempts: "dontInvert",
                });

                if (code) {
                    const valor = code.data.replace(/^ID:/i, '').trim();
                    document.getElementById('inputTexto').value = valor;
                    document.getElementById('formularioBusqueda').submit();
                    return;
                }
            }

            if (stream) {
                requestAnimationFrame(escanearQR);
            }
        }

        window.onload = function() {
            toggleCamara();
        };
    </script>
</body>
</html>