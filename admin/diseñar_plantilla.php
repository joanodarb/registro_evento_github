<?php
// admin/diseñar_plantilla.php

define('ABSPATH', true);
require_once '../includes/init.php';
require_once '../includes/auth.php';

$id_plantilla = isset($_GET['id']) ? intval($_GET['id']) : null;
$plantilla = null;

if ($id_plantilla) {
    $stmt = $conn->prepare("SELECT id, nombre, configuracion FROM plantillas_impresion WHERE id = ?");
    $stmt->execute([$id_plantilla]);
    $plantilla = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($plantilla) {
        $plantilla['configuracion'] = json_decode($plantilla['configuracion'], true);
    }
}

// Datos de ejemplo para previsualización
$ejemplo = [
    'nombres' => 'Juan',
    'apellido_paterno' => 'Pérez',
    'apellido_materno' => 'Gómez',
    'empresa' => 'Empresa S.A.',
    'cargo' => 'Gerente',
    'categoria' => 'Staff',
    'documento' => 'DNI: 12345678',
    'id' => '123'
];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?= $id_plantilla ? 'Editar' : 'Crear' ?> Plantilla</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f4f6f9; }
        .container { display: flex; gap: 20px; }
        .panel { background: white; padding: 15px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .credencial {
            width: 297mm; height: 210mm;
            border: 1px solid #ccc; position: relative;
            background-size: cover; overflow: hidden;
        }
        .elemento {
            position: absolute; transform: translate(-50%, -50%);
            white-space: nowrap;
        }
        .elemento.qr, .elemento.barcode, .elemento.foto { transform: none; }
        .form-control { margin-bottom: 10px; }
        .btn { padding: 8px 12px; cursor: pointer; border: none; border-radius: 4px; }
        .btn-primary { background: #004c99; color: white; }
        .btn-secondary { background: #6c757d; color: white; }
        .slider { width: 100%; }
        .prop-group { margin: 10px 0; }
    </style>
</head>
<body>
    <h1><?= $id_plantilla ? 'Editar' : 'Crear' ?> Plantilla</h1>

    <div class="container">
        <div class="panel" style="width: 320px">
            <h3>Configuración</h3>
            <div class="form-control">
                <label>Nombre</label>
                <input type="text" id="nombre" class="form-control" 
                       value="<?= $plantilla ? htmlspecialchars($plantilla['nombre']) : '' ?>" 
                       placeholder="Nombre de plantilla" required>
            </div>
            <div class="form-control">
                <label>Fondo</label>
                <select id="fondo" onchange="cambiarFondo()">
                    <option value="">Sin fondo</option>
                    <option value="<?= APP_URL ?>assets/images/fondo1.jpg">Fondo 1</option>
                    <option value="<?= APP_URL ?>assets/images/fondo2.jpg">Fondo 2</option>
                </select>
            </div>

            <h4>Agregar Campo</h4>
            <select id="campoSelect">
                <option value="">-- Seleccionar --</option>
                <option value="nombres">Nombres</option>
                <option value="apellido_paterno">Apellido Paterno</option>
                <option value="apellido_materno">Apellido Materno</option>
                <option value="empresa">Empresa</option>
                <option value="cargo">Cargo</option>
                <option value="categoria">Categoría</option>
                <option value="documento">Documento</option>
                <option value="foto">Foto</option>
                <option value="qrcode">Código QR</option>
                <option value="barcode">Código de Barras</option>
            </select>
            <button onclick="agregarCampo()" class="btn btn-primary">Agregar</button>

            <div id="propiedades"></div>
        </div>

        <div class="panel">
            <h3>Previsualización (Datos de ejemplo)</h3>
            <div id="credencial" class="credencial"></div>
        </div>
    </div>

    <button onclick="guardarPlantilla()" class="btn btn-primary mt-3">Guardar Plantilla</button>
    <a href="<?= APP_URL ?>admin/admin_plantillas.php" class="btn btn-secondary mt-3">Volver</a>

    <script>
        const credencial = document.getElementById('credencial');
        const ejemplo = <?= json_encode($ejemplo) ?>;
        let elementos = <?= $plantilla ? json_encode($plantilla['configuracion']['campos'] ?? []) : '[]' ?>;
        let selected = null;

        function cambiarFondo() {
            const val = document.getElementById('fondo').value;
            credencial.style.backgroundImage = val ? `url('${val}')` : 'none';
        }

        function agregarCampo() {
            const campo = document.getElementById('campoSelect').value;
            if (!campo) return;

            const elem = {
                campo,
                x: 100, y: 100,
                tipo: ['foto','qrcode','barcode'].includes(campo) ? campo : 'texto',
                tamaño_fuente: 12,
                color: '#000000',
                fuente: 'Arial'
            };

            if (elem.tipo === 'qrcode') elem.tamaño = elem.tamaño || 35;
            if (elem.tipo === 'barcode') {
                elem.ancho = elem.ancho || 60;
                elem.alto = elem.alto || 15;
            }
            if (elem.tipo === 'foto') {
                elem.ancho = elem.ancho || 35;
                elem.alto = elem.alto || 45;
            }

            elementos.push(elem);
            renderizar();
            mostrarPropiedades(elem, elementos.length - 1);
        }

        function renderizar() {
            credencial.innerHTML = '';
            elementos.forEach((e, i) => {
                const div = document.createElement('div');
                div.dataset.index = i;
                div.className = 'elemento';

                if (e.tipo === 'texto') {
                    let valor = '';
                    switch (e.campo) {
                        case 'nombres': valor = ejemplo.nombres; break;
                        case 'apellido_paterno': valor = ejemplo.apellido_paterno; break;
                        case 'apellido_materno': valor = ejemplo.apellido_materno; break;
                        case 'empresa': valor = ejemplo.empresa; break;
                        case 'cargo': valor = ejemplo.cargo; break;
                        case 'categoria': valor = ejemplo.categoria; break;
                        case 'documento': valor = ejemplo.documento; break;
                        default: valor = 'Texto';
                    }
                    div.innerText = valor;
                    div.style.cssText = `
                        position: absolute; left: ${e.x}mm; top: ${e.y}mm;
                        transform: translate(-50%, -50%);
                        font-size: ${e.tamaño_fuente}pt; color: ${e.color};
                        font-family: ${e.fuente}; font-weight: ${e.negrita ? 'bold' : 'normal'};
                    `;
                } else if (e.tipo === 'qrcode') {
                    div.innerHTML = `<img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=${encodeURIComponent(ejemplo.id)}" width="${e.tamaño}">`;
                    div.style.cssText = `position: absolute; left: ${e.x}mm; top: ${e.y}mm;`;
                } else if (e.tipo === 'barcode') {
                    div.innerHTML = `<img src="https://barcode.tec-it.com/barcode.ashx?data=${encodeURIComponent(ejemplo.id)}&code=Code128" width="${e.ancho}" height="${e.alto}">`;
                    div.style.cssText = `position: absolute; left: ${e.x}mm; top: ${e.y}mm;`;
                } else if (e.tipo === 'foto') {
                    div.innerHTML = `<img src="<?= APP_URL ?>assets/images/logo.png" style="object-fit: cover; width: 100%; height: 100%;">`;
                    div.style.cssText = `position: absolute; left: ${e.x}mm; top: ${e.y}mm; width: ${e.ancho}mm; height: ${e.alto}mm; border: 1px solid #000;`;
                }

                div.onclick = () => seleccionar(i);
                credencial.appendChild(div);
            });
        }

        function seleccionar(index) {
            selected = index;
            mostrarPropiedades(elementos[index], index);
        }

        function mostrarPropiedades(elem, index) {
            const propDiv = document.getElementById('propiedades');
            let props = `<h4>Propiedades: ${elem.campo}</h4>
                         X: <input type="number" value="${elem.x}" onchange="actualizar(${index},'x',this.value)" style="width:60px">
                         Y: <input type="number" value="${elem.y}" onchange="actualizar(${index},'y',this.value)" style="width:60px"><br>`;

            if (elem.tipo === 'texto') {
                props += `
                    Tamaño: <input type="number" value="${elem.tamaño_fuente}" onchange="actualizar(${index},'tamaño_fuente',this.value)"><br>
                    Color: <input type="color" value="${elem.color}" onchange="actualizar(${index},'color',this.value)"><br>
                    <label><input type="checkbox" ${elem.negrita ? 'checked' : ''} onchange="actualizar(${index},'negrita',this.checked)"> Negrita</label><br>
                `;
            } else if (elem.tipo === 'qrcode') {
                props += `
                    <div class="prop-group">
                        <label>Tamaño: ${elem.tamaño}px</label>
                        <input type="range" min="20" max="100" value="${elem.tamaño}" class="slider" onchange="actualizar(${index},'tamaño',this.value); this.previousElementSibling.textContent='Tamaño: '+this.value+'px'">
                    </div>
                `;
            } else if (elem.tipo === 'barcode') {
                props += `
                    <div class="prop-group">
                        <label>Ancho: ${elem.ancho}px</label>
                        <input type="range" min="40" max="120" value="${elem.ancho}" class="slider" onchange="actualizar(${index},'ancho',this.value); this.previousElementSibling.textContent='Ancho: '+this.value+'px'">
                    </div>
                    <div class="prop-group">
                        <label>Alto: ${elem.alto}px</label>
                        <input type="range" min="10" max="50" value="${elem.alto}" class="slider" onchange="actualizar(${index},'alto',this.value); this.previousElementSibling.textContent='Alto: '+this.value+'px'">
                    </div>
                `;
            } else if (elem.tipo === 'foto') {
                props += `
                    <div class="prop-group">
                        <label>Ancho: ${elem.ancho}mm</label>
                        <input type="range" min="20" max="60" value="${elem.ancho}" class="slider" onchange="actualizar(${index},'ancho',parseFloat(this.value).toFixed(1)); this.previousElementSibling.textContent='Ancho: '+this.value+'mm'">
                    </div>
                    <div class="prop-group">
                        <label>Alto: ${elem.alto}mm</label>
                        <input type="range" min="20" max="80" value="${elem.alto}" class="slider" onchange="actualizar(${index},'alto',parseFloat(this.value).toFixed(1)); this.previousElementSibling.textContent='Alto: '+this.value+'mm'">
                    </div>
                `;
            }

            props += `<button onclick="eliminarCampo(${index})" class="btn btn-danger btn-sm">Eliminar</button>`;
            propDiv.innerHTML = props;
        }

        function actualizar(index, key, value) {
            elementos[index][key] = typeof value === 'string' && !isNaN(value) ? parseFloat(value) : value;
            renderizar();
            if (key !== 'x' && key !== 'y') mostrarPropiedades(elementos[index], index);
        }

        function eliminarCampo(index) {
            if (confirm("¿Eliminar este campo?")) {
                elementos.splice(index, 1);
                renderizar();
                document.getElementById('propiedades').innerHTML = '';
            }
        }

        function guardarPlantilla() {
            const nombre = document.getElementById('nombre').value.trim();
            if (!nombre) {
                alert('El nombre de la plantilla es obligatorio.');
                return;
            }

            const config = {
                nombre: nombre,
                tamaño: 'A6',
                orientación: 'landscape',
                fondo: document.getElementById('fondo').value,
                campos: elementos
            };

            // ✅ Ruta corregida: ../ porque guardar_plantilla.php está en la raíz
            fetch('../guardar_plantilla.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ...config, id: <?= $id_plantilla ?: 'null' ?> })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    alert('¡Plantilla guardada con éxito! ID: ' + data.id);
                    window.location.href = '<?= APP_URL ?>admin/admin_plantillas.php';
                } else {
                    alert('Error: ' + (data.message || 'No se pudo guardar la plantilla.'));
                }
            })
            .catch(err => {
                console.error('Error:', err);
                alert('Error de red: No se pudo conectar con el servidor.');
            });
        }

        // Inicializar
        cambiarFondo();
        renderizar();
    </script>
</body>
</html>