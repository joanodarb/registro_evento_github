<?php
// imprimir.php

ob_start();

require_once 'includes/init.php';
require_once 'includes/auth.php';

$id_persona = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id_persona <= 0) {
    die("ID de persona inválido.");
}

try {
    $stmt = $conn->prepare("SELECT p.*, c.categoria, d.des_documento FROM personas p 
                            LEFT JOIN categoria c ON p.id_categoria = c.id
                            LEFT JOIN documento d ON p.id_documento = d.id
                            WHERE p.id = ?");
    $stmt->execute([$id_persona]);
    $persona = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$persona) {
        die("Persona no encontrada.");
    }
} catch (PDOException $e) {
    error_log("Error al obtener persona: " . $e->getMessage());
    die("Error al cargar datos.");
}

try {
    $stmt = $conn->query("SELECT id, nombre FROM plantillas_impresion ORDER BY nombre");
    $plantillas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $plantillas = [];
}

$id_plantilla = isset($_GET['id_plantilla']) ? intval($_GET['id_plantilla']) : null;
if (!$id_plantilla && !empty($plantillas)) {
    $id_plantilla = $plantillas[0]['id'];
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

$generar_pdf = isset($_GET['pdf']) && $_GET['pdf'] == '1';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Imprimir Credencial - <?= htmlspecialchars($persona['nombres']) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <style>
        @page { size: 210mm 297mm; margin: 0; }
        body { margin: 0; padding: 0; background: #f0f0f9; font-family: Arial, sans-serif; color: #333; }
        .container-fluid { padding: 20px; max-width: 1400px; margin: 0 auto; }
        header { background: #004c99; color: white; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; }
        .logo { display: flex; align-items: center; gap: 1rem; }
        .logo img { height: 40px; }
        .credencial { width: 210mm; height: 297mm; position: relative; box-shadow: 0 0 15px rgba(0,0,0,0.2); background-size: cover; background-position: center; overflow: hidden; page-break-inside: avoid; }
        .controls { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .btn { padding: 10px 16px; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; text-decoration: none; display: inline-block; margin: 0 5px; }
        .btn-primary { background: #004c99; color: white; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-pdf { background: #28a745; color: white; }
        select, input { padding: 8px; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; width: 100%; }
        @media print { .controls, .btn-print { display: none; } }
    </style>
</head>
<body>
<div class="container-fluid">
    <header>
        <div class="logo">
            <img src="<?= APP_URL ?>assets/images/logo.png" alt="Logo">
            <h1>Imprimir Credencial</h1>
        </div>
        <div>
            <a href="<?= APP_URL ?>registro.php" class="btn btn-secondary">Volver</a>
            <button onclick="imprimirYActualizar()" class="btn btn-primary">🖨️ Imprimir</button>
            <a href="?id=<?= $id_persona ?>&id_plantilla=<?= $id_plantilla ?>&pdf=1" class="btn btn-pdf">📄 Descargar PDF</a>
        </div>
    </header>

    <div class="row">
        <div class="col-md-4">
            <div class="controls">
                <h4><i class="fas fa-cog"></i> Opciones</h4>
                <div class="mb-3">
                    <label>Plantilla:</label>
                    <select onchange="cambiarPlantilla(this.value)" class="form-control">
                        <?php foreach ($plantillas as $p): ?>
                            <option value="<?= $p['id'] ?>" <?= $id_plantilla == $p['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label>Persona:</label>
                    <input type="text" value="<?= htmlspecialchars($persona['nombres'] . ' ' . $persona['apellido_paterno']) ?>" disabled>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div id="credencial-vista" class="credencial"></div>
        </div>
    </div>
</div>

<script>
    const config = <?= $config ? json_encode($config) : 'null' ?>;
    const persona = <?= json_encode($persona) ?>;
    const qrUrl = "<?= $qr_url ?>";
    const barcodeUrl = "<?= $barcode_url ?>";
    const fotoSrc = "<?= $foto_src ?>";

    function renderizarCredencial(cfg) {
        if (!cfg) {
            document.getElementById('credencial-vista').innerHTML = '<div style="color:red; padding:20px;">No hay plantilla seleccionada.</div>';
            return;
        }
        const credencial = document.getElementById('credencial-vista');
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
                div.style.cssText = `position: absolute; left: ${x}; top: ${y}; transform: translate(-50%, -50%); font-size: ${campo.tamaño_fuente}pt; color: ${campo.color}; font-family: ${campo.fuente}; font-weight: ${campo.negrita ? 'bold' : 'normal'}; white-space: nowrap;`;
            } else if (campo.tipo === 'qrcode') {
                div.innerHTML = `<img src="${qrUrl}" width="${campo.tamaño || 35}">`;
                div.style.cssText = `position: absolute; left: ${x}; top: ${y};`;
            } else if (campo.tipo === 'barcode') {
                div.innerHTML = `<img src="${barcodeUrl}" width="${campo.ancho || 60}" height="${campo.alto || 15}">`;
                div.style.cssText = `position: absolute; left: ${x}; top: ${y};`;
            } else if (campo.tipo === 'foto') {
                div.innerHTML = `<img src="${fotoSrc}" style="width: ${campo.ancho}mm; height: ${campo.alto}mm; object-fit: cover; border: 1px solid #000;">`;
                div.style.cssText = `position: absolute; left: ${x}; top: ${y};`;
            }
            credencial.appendChild(div);
        });
    }

    function cambiarPlantilla(id) {
        if (!id) return;
        window.location.href = `<?= APP_URL ?>imprimir.php?id=<?= $id_persona ?>&id_plantilla=\${id}`;
    }

    // ✅ Imprimir y actualizar automáticamente
    function imprimirYActualizar() {
        window.print();
        
        // Enviar AJAX para marcar como impreso
        fetch('<?= APP_URL ?>admin/actualizar_impreso.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id_persona: <?= $id_persona ?> })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                console.log('✅ Impreso actualizado');
                
                // Intentar actualizar la tabla en registro.php
                if (window.opener && window.opener.table) {
                    window.opener.table.ajax.reload(null, false); // No vuelve a la primera página
                }
            }
        })
        .catch(err => {
            console.error('Error al actualizar impreso:', err);
        });
    }

    window.onload = () => {
        renderizarCredencial(config);
        <?php if ($generar_pdf): ?>setTimeout(() => window.print(), 1000);<?php endif; ?>;
    };
</script>

<?php
if ($generar_pdf) {
    require_once 'vendor/dompdf/dompdf/autoload.inc.php';
    $dompdf = new \Dompdf\Dompdf();
    $dompdf->setPaper([0, 0, 210,