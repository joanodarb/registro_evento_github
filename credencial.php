<?php
// credencial.php

define('ABSPATH', true);
require_once 'includes/init.php';
require_once 'includes/auth.php';

if (!isset($_SESSION['user_id'])) {
    die("Acceso no permitido");
}

$id_persona = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id_persona <= 0) {
    die("ID inválido");
}

try {
    $stmt = $conn->prepare("SELECT p.*, c.categoria, d.des_documento FROM personas p 
                            LEFT JOIN categoria c ON p.id_categoria = c.id
                            LEFT JOIN documento d ON p.id_documento = d.id
                            WHERE p.id = ?");
    $stmt->execute([$id_persona]);
    $persona = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$persona) {
        die("Persona no encontrada");
    }
} catch (PDOException $e) {
    die("Error al cargar datos");
}

// Obtener plantilla desde registro
$id_plantilla = null;
$stmt_reg = $conn->prepare("SELECT id_plantilla FROM registro WHERE id_persona = ? ORDER BY fecha_registro DESC LIMIT 1");
$stmt_reg->execute([$id_persona]);
$row = $stmt_reg->fetch();
if ($row) {
    $id_plantilla = $row['id_plantilla'];
}

$config = null;
if ($id_plantilla) {
    try {
        $stmt = $conn->prepare("SELECT configuracion FROM plantillas_impresion WHERE id = ?");
        $stmt->execute([$id_plantilla]);
        $json = $stmt->fetchColumn();
        $config = json_decode($json, true);
    } catch (PDOException $e) {
        error_log("Error al cargar plantilla: " . $e->getMessage());
    }
}

// ✅ Solo el número del ID (sin "ID:")
$qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode($persona['id']);
$barcode_url = "https://barcode.tec-it.com/barcode.ashx?data={$persona['id']}&code=Code128";
$foto_src = $persona['foto'] ? 'uploads/fotos/' . $persona['foto'] : 'assets/images/logo.png';

// ✅ Marcar como impreso y registrar en logs
try {
    // Asegurar que exista registro
    $stmt_check = $conn->prepare("SELECT id FROM registro WHERE id_persona = ?");
    $stmt_check->execute([$id_persona]);
    if ($stmt_check->fetch()) {
        $stmt_update = $conn->prepare("UPDATE registro SET impreso = 1 WHERE id_persona = ?");
        $stmt_update->execute([$id_persona]);
    } else {
        $stmt_insert = $conn->prepare("INSERT INTO registro (id_persona, impreso) VALUES (?, 1)");
        $stmt_insert->execute([$id_persona]);
    }

    // Registrar en registros_impresion
    $stmt_log = $conn->prepare("INSERT INTO registros_impresion (id_registro, id_plantilla, usuario) VALUES (?, ?, ?)");
    $stmt_log->execute([
        $id_persona,
        $id_plantilla,
        $_SESSION['user_name']
    ]);
} catch (PDOException $e) {
    error_log("Error al registrar impresión: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Credencial - <?= htmlspecialchars($persona['nombres']) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        @page { size: 210mm 297mm; margin: 0; }
        body, html { margin: 0; padding: 0; width: 210mm; height: 297mm; overflow: hidden; }
        .credencial {
            width: 210mm;
            height: 297mm;
            position: relative;
            background-size: cover;
            background-position: center;
            overflow: hidden;
        }
        .elemento {
            position: absolute;
            transform: translate(-50%, -50%);
            white-space: nowrap;
        }
        .elemento.qr, .elemento.barcode, .elemento.foto {
            transform: none;
        }
    </style>
</head>
<body onload="window.print()">
    <div id="credencial" class="credencial"></div>

    <script>
        const config = <?= $config ? json_encode($config) : 'null' ?>;
        const persona = <?= json_encode($persona) ?>;
        const qrUrl = "<?= $qr_url ?>";
        const barcodeUrl = "<?= $barcode_url ?>";
        const fotoSrc = "<?= $foto_src ?>";

        function renderizarCredencial(cfg) {
            if (!cfg) return;
            const credencial = document.getElementById('credencial');
            credencial.innerHTML = '';
            credencial.style.backgroundImage = cfg.fondo ? `url('${cfg.fondo}')` : 'none';

            cfg.campos.forEach(campo => {
                const x = campo.x + 'mm';
                const y = campo.y + 'mm';
                const div = document.createElement('div');
                div.className = 'elemento';

                if (campo.tipo === 'texto') {
                    let valor = '';
                    switch (campo.campo) {
                        case 'nombres': valor = persona.nombres; break;
                        case 'apellido_paterno': valor = persona.apellido_paterno; break;
                        case 'apellido_materno': valor = persona.apellido_materno; break;
                        case 'empresa': valor = persona.empresa; break;
                        case 'cargo': valor = persona.cargo; break;
                        case 'pais': valor = persona.pais; break;
                        case 'categoria': valor = persona.categoria; break;
                        case 'documento': valor = persona.des_documento + ': ' + persona.nro_documento; break;
                        default: valor = campo.campo;
                    }
                    div.innerText = valor;
                    div.style.cssText = `
                        position: absolute; left: ${x}; top: ${y};
                        transform: translate(-50%, -50%);
                        font-size: ${campo.tamaño_fuente}pt;
                        color: ${campo.color};
                        font-family: ${campo.fuente};
                        font-weight: ${campo.negrita ? 'bold' : 'normal'};
                    `;
                } else if (campo.tipo === 'qrcode') {
                    div.innerHTML = `<img src="${qrUrl}" width="${campo.tamaño || 35}">`;
                    div.style.cssText = `position: absolute; left: ${x}; top: ${y};`;
                } else if (campo.tipo === 'barcode') {
                    div.innerHTML = `<img src="${barcodeUrl}" width="${campo.ancho || 60}" height="${campo.alto || 15}">`;
                    div.style.cssText = `position: absolute; left: ${x}; top: ${y};`;
                } else if (campo.tipo === 'foto') {
                    div.innerHTML = `<img src="${fotoSrc}" style="width: 100%; height: 100%; object-fit: cover;">`;
                    div.style.cssText = `position: absolute; left: ${x}; top: ${y}; width: ${campo.ancho}mm; height: ${campo.alto}mm;`;
                }

                credencial.appendChild(div);
            });
        }

        renderizarCredencial(config);
    </script>
</body>
</html>