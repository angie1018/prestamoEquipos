<?php
// Variables base para prestamo (sin procesamiento por ahora)
$prestamoElementos = [
    'codigo_eda' => '',
    'fecha' => date('Y-m-d'),
    'hora' => '00:00',
    'placa' => '',
    'nombres' => '',
    'apellidos' => '',
    'empresa_unidad' => 'Secretaría de Movilidad',
    'cedula' => '',
    'direccion' => '',
    'celular' => '',
    'clase_equipo' => 'Móvil PDA',
    'modelo_equipo' => '',
    'numero_serie' => '',
    'numero_simcard' => '',
    'observaciones' => '',
];

$datosImpresora = [
    'clase_equipo' => 'Impresora',
    'numero_serie' => '',
    'modelo' => '',
    'codigo_impresora' => '',
];

$checkListDispositivo = [
    'pantalla_tactil' => '',
    'carcasa' => '',
    'baterias' => '',
    'prende' => '',
    'estuche' => '',
    'cargador' => '',
    'cable_datos' => '',
];

$checkListImpresora = [
    'carcasa' => '',
    'tapa' => '',
    'estuche' => '',
    'cargador' => '',
    'bateria' => '',
    'prende' => '',
];

$firmasPrestamo = [
    'firma_recibe' => '',
    'firma_entrega' => '',
];

$logicaGuardadoPrestamo = null;
$logicaGuardadoDevolucion = null;
$signaturesLocked = isset($_GET['ok']) && ((string)$_GET['ok'] === '1');
$generatedFileParam = trim((string)($_GET['file'] ?? ''));
$generatedFileLabel = trim((string)($_GET['label'] ?? ''));
if ($generatedFileLabel === '' && $generatedFileParam !== '') {
    $generatedFileLabel = basename(str_replace('\\', '/', $generatedFileParam));
}
?>

<section class="card">
    <h2>1. Prestamo de Elementos</h2>

    <?php if (isset($_GET['ok']) && ($_GET['ok'] === '1') && $generatedFileParam !== ''): ?>
        <p class="flash-success">
            PDF generado correctamente:
            <a class="pdf-link" href="<?= htmlspecialchars($generatedFileParam, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">
                <img src="assets/img/GCA.png" alt="" class="pdf-link-icon" aria-hidden="true">
                <?= htmlspecialchars($generatedFileLabel, ENT_QUOTES, 'UTF-8') ?>
            </a>
        </p>
        <p class="action-row">
            <a class="secondary-btn action-link action-link-primary" href="?view=asignacion" aria-label="Crear nueva asignacion">+ Nueva asignacion</a>
        </p>
    <?php endif; ?>
    <?php if (!empty($_GET['error'])): ?>
        <p class="flash-error"><?= htmlspecialchars((string)$_GET['error'], ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <p class="action-row">
        <a class="secondary-btn action-link" href="?view=digitalizacion" aria-label="Digitalizar acta fisica">Digitalizar acta fisica</a>
        <a class="secondary-btn action-link" href="?view=copias" aria-label="Generar copia de acta">Crear copia de acta</a>
    </p>

    <form class="data-form" method="post" action="?view=asignacion" target="_blank" data-signatures-locked="<?= $signaturesLocked ? '1' : '0' ?>">
        <input type="hidden" name="form_type" value="prestamo">
        <input type="hidden" name="open_in_blank" value="1">
        <input type="hidden" id="prestamo_fecha" name="prestamo[fecha]" value="<?= htmlspecialchars($prestamoElementos['fecha'], ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" id="prestamo_hora" name="prestamo[hora]" value="<?= htmlspecialchars($prestamoElementos['hora'], ENT_QUOTES, 'UTF-8') ?>">
        <hr>
        <h3>Datos Generales</h3>
        <div class="form-grid cols-3">
            <label>Placa
                <input type="text" name="prestamo[placa]" value="<?= htmlspecialchars($prestamoElementos['placa'], ENT_QUOTES, 'UTF-8') ?>" required>
            </label>
            <label>Nombres
                <input type="text" name="prestamo[nombres]" value="<?= htmlspecialchars($prestamoElementos['nombres'], ENT_QUOTES, 'UTF-8') ?>" required>
            </label>
            <label>Apellidos
                <input type="text" name="prestamo[apellidos]" value="<?= htmlspecialchars($prestamoElementos['apellidos'], ENT_QUOTES, 'UTF-8') ?>" required>
            </label>

            <label>C.C
                <input type="text" name="prestamo[cedula]" value="<?= htmlspecialchars($prestamoElementos['cedula'], ENT_QUOTES, 'UTF-8') ?>" required>
            </label>
            <label>Celular
                <input type="text" name="prestamo[celular]" value="<?= htmlspecialchars($prestamoElementos['celular'], ENT_QUOTES, 'UTF-8') ?>" required>
            </label>
            <label>Empresa/Unidad
                <input type="text" name="prestamo[empresa_unidad]" value="<?= htmlspecialchars($prestamoElementos['empresa_unidad'], ENT_QUOTES, 'UTF-8') ?>" required>
            </label>

            <label>Direccion
                <input type="text" name="prestamo[direccion]" value="<?= htmlspecialchars($prestamoElementos['direccion'], ENT_QUOTES, 'UTF-8') ?>">
            </label>

            <label>Clase de equipo
                <input type="text" name="prestamo[clase_equipo]" value="<?= htmlspecialchars($prestamoElementos['clase_equipo'], ENT_QUOTES, 'UTF-8') ?>" required>
            </label>
            <label class="lookup-field-label">
                <span class="lookup-label-row">
                    <span>Codigo EDA</span>
                    <span id="lookup_codigo_eda_message" class="lookup-message lookup-message-empty" aria-live="polite"></span>
                </span>
                <div class="lookup-input-row" id="lookup_codigo_eda_group">
                    <input type="text" id="prestamo_codigo_eda" name="prestamo[codigo_eda]" placeholder="Ej: 025-A" value="<?= htmlspecialchars($prestamoElementos['codigo_eda'], ENT_QUOTES, 'UTF-8') ?>" required>
                    <div class="lookup-actions">
                        <button type="button" id="btn_consultar_inventario" class="secondary-btn lookup-btn" aria-label="Consultar inventario" title="Consultar inventario">
                            <span class="lookup-btn-icon" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false" aria-hidden="true">
                                    <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                    <path d="M4 6h16"/>
                                    <path d="M6 12h8.5"/>
                                    <path d="M9 18h2"/>
                                    <path d="M15 18c0 .796 .316 1.559 .879 2.121c.563 .563 1.326 .879 2.121 .879c.796 0 1.559 -.316 2.121 -.879c.563 -.563 .879 -1.326 .879 -2.121c0 -.796 -.316 -1.559 -.879 -2.121c-.563 -.563 -1.326 -.879 -2.121 -.879c-.796 0 -1.559 .316 -2.121 .879c-.563 .563 -.879 1.326 -.879 2.121"/>
                                    <path d="M20.2 20.2l1.8 1.8"/>
                                </svg>
                            </span>
                        </button>
                    </div>
                </div>
            </label>

            <label>Numero de serie (movil)
                <input type="text" id="prestamo_numero_serie" name="prestamo[numero_serie]" value="<?= htmlspecialchars($prestamoElementos['numero_serie'], ENT_QUOTES, 'UTF-8') ?>" required>
            </label>
            <label>Numero de Sim card
                <input type="text" id="prestamo_numero_simcard" name="prestamo[numero_simcard]" value="<?= htmlspecialchars($prestamoElementos['numero_simcard'], ENT_QUOTES, 'UTF-8') ?>" required>
            </label>

            <label>Modelo
                <input type="text" id="prestamo_modelo_equipo" name="prestamo[modelo_equipo]" value="<?= htmlspecialchars($prestamoElementos['modelo_equipo'], ENT_QUOTES, 'UTF-8') ?>" required>
            </label>
        </div>

        <h3>Checklist Dispositivo Movil (B/M)</h3>
        <div class="table-wrap">
            <button type="button" class="secondary-btn" id="check_dispositivo_todos_b">Marcar todos B</button>
            <table class="check-table">
                <thead>
                    <tr><th>Parte</th><th>B</th><th>M</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($checkListDispositivo as $parte => $estado): ?>
                        <tr>
                            <td><?= htmlspecialchars(ucwords(str_replace('_', ' ', $parte)), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><input type="radio" name="check_dispositivo[<?= htmlspecialchars($parte, ENT_QUOTES, 'UTF-8') ?>]" value="B" <?= $estado === 'B' ? 'checked' : '' ?>></td>
                            <td><input type="radio" name="check_dispositivo[<?= htmlspecialchars($parte, ENT_QUOTES, 'UTF-8') ?>]" value="M" <?= $estado === 'M' ? 'checked' : '' ?>></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h3>Impresora</h3>
        <input type="hidden" name="impresora[clase_equipo]" value="IMPRESORA">
        <div class="form-grid cols-3">
            <label class="lookup-field-label">
                <span class="lookup-label-row">
                    <span>Codigo de impresora</span>
                    <span id="lookup_codigo_impresora_message" class="lookup-message lookup-message-empty" aria-live="polite"></span>
                </span>
                <div class="lookup-input-row" id="lookup_codigo_impresora_group">
                    <input type="text" id="prestamo_codigo_impresora" name="impresora[codigo_impresora]" placeholder="Ej: IP-025" value="<?= htmlspecialchars($datosImpresora['codigo_impresora'], ENT_QUOTES, 'UTF-8') ?>" required>
                    <div class="lookup-actions">
                        <button type="button" id="btn_consultar_impresora" class="secondary-btn lookup-btn" aria-label="Consultar impresora" title="Consultar impresora">
                            <span class="lookup-btn-icon" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false" aria-hidden="true">
                                    <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                    <path d="M4 6h16"/>
                                    <path d="M6 12h8.5"/>
                                    <path d="M9 18h2"/>
                                    <path d="M15 18c0 .796 .316 1.559 .879 2.121c.563 .563 1.326 .879 2.121 .879c.796 0 1.559 -.316 2.121 -.879c.563 -.563 .879 -1.326 .879 -2.121c0 -.796 -.316 -1.559 -.879 -2.121c-.563 -.563 -1.326 -.879 -2.121 -.879c-.796 0 -1.559 .316 -2.121 .879c-.563 .563 -.879 1.326 -.879 2.121"/>
                                    <path d="M20.2 20.2l1.8 1.8"/>
                                </svg>
                            </span>
                        </button>
                    </div>
                </div>
            </label>
            <label>Modelo
                <input type="text" id="prestamo_modelo_impresora" name="impresora[modelo]" value="<?= htmlspecialchars($datosImpresora['modelo'], ENT_QUOTES, 'UTF-8') ?>" required>
            </label>
            <label>Numero de serie
                <input type="text" id="prestamo_numero_serie_impresora" name="impresora[numero_serie]" value="<?= htmlspecialchars($datosImpresora['numero_serie'], ENT_QUOTES, 'UTF-8') ?>" required>
            </label>
        </div>

        <h3>Checklist Impresora (B/M)</h3>
        <div class="table-wrap">
            <button type="button" class="secondary-btn" id="check_impresora_todos_b">Marcar todos B</button>
            <table class="check-table">
                <thead>
                    <tr><th>Parte</th><th>B</th><th>M</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($checkListImpresora as $parte => $estado): ?>
                        <tr>
                            <td><?= htmlspecialchars(ucwords(str_replace('_', ' ', $parte)), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><input type="radio" name="check_impresora[<?= htmlspecialchars($parte, ENT_QUOTES, 'UTF-8') ?>]" value="B" <?= $estado === 'B' ? 'checked' : '' ?>></td>
                            <td><input type="radio" name="check_impresora[<?= htmlspecialchars($parte, ENT_QUOTES, 'UTF-8') ?>]" value="M" <?= $estado === 'M' ? 'checked' : '' ?>></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <label>Observaciones
            <textarea name="prestamo[observaciones]" rows="4"><?= htmlspecialchars($prestamoElementos['observaciones'], ENT_QUOTES, 'UTF-8') ?></textarea>
        </label>

        <h3>Firmas</h3>
        <div class="signature-grid">
            <div class="signature-box">
                <p>Firma de quien recibe</p>
                <canvas id="prestamo_firma_recibe" class="signature-canvas" width="420" height="140"></canvas>
                <input type="hidden" name="firmas[firma_recibe]" id="prestamo_firma_recibe_data" value="<?= htmlspecialchars($firmasPrestamo['firma_recibe'], ENT_QUOTES, 'UTF-8') ?>" required>
                <button type="button" class="secondary-btn" data-sign-open="prestamo_firma_recibe" <?= $signaturesLocked ? 'disabled' : '' ?>>Firmar en zoom</button>
                <button type="button" class="secondary-btn" data-clear="prestamo_firma_recibe" <?= $signaturesLocked ? 'disabled' : '' ?>>Limpiar</button>
            </div>
            <div class="signature-box">
                <p>Firma de quien entrega</p>
                <canvas id="prestamo_firma_entrega" class="signature-canvas" width="420" height="140"></canvas>
                <input type="hidden" name="firmas[firma_entrega]" id="prestamo_firma_entrega_data" value="<?= htmlspecialchars($firmasPrestamo['firma_entrega'], ENT_QUOTES, 'UTF-8') ?>" required>
                <button type="button" class="secondary-btn" data-sign-open="prestamo_firma_entrega" <?= $signaturesLocked ? 'disabled' : '' ?>>Firmar en zoom</button>
                <button type="button" class="secondary-btn" data-clear="prestamo_firma_entrega" <?= $signaturesLocked ? 'disabled' : '' ?>>Limpiar</button>
            </div>
        </div>

        <div class="capacitacion-toggle-wrap">
            <input type="hidden" name="capacitacion[habilitada]" value="0">
            <label class="capacitacion-switch" for="capacitacion_habilitada">
                <input type="checkbox" id="capacitacion_habilitada" name="capacitacion[habilitada]" value="1">
                <span class="capacitacion-switch-track" aria-hidden="true"><span class="capacitacion-switch-thumb"></span></span>
                <span class="capacitacion-switch-label">Generar tambien actas de capacitacion (GCA y PST)</span>
            </label>
            <p class="capacitacion-help">Si activas esta opcion, se diligencian las dos actas de capacitacion usando cedula y firmas del formulario actual.</p>
        </div>

        <button type="submit">Guardar prestamo</button>
    </form>

    <div id="signature_modal" class="signature-modal" hidden>
        <div class="signature-modal-backdrop"></div>
        <div class="signature-modal-content" role="dialog" aria-modal="true" aria-labelledby="signature_modal_title">
            <h3 id="signature_modal_title">Firma</h3>
            <canvas id="signature_modal_canvas" class="signature-modal-canvas" width="900" height="320"></canvas>
            <div class="signature-modal-actions">
                <button type="button" class="secondary-btn" id="signature_modal_close">Cerrar zoom</button>
                <button type="button" class="secondary-btn" id="signature_modal_clear">Limpiar</button>
                <button type="button" id="signature_modal_confirm">Confirmar firma</button>
            </div>
        </div>
    </div>

    <div id="inventory_list_modal" class="inventory-list-modal" hidden>
        <div class="inventory-list-backdrop"></div>
        <div class="inventory-list-content" role="dialog" aria-modal="true" aria-labelledby="inventory_list_title">
            <div class="inventory-list-header">
                <h3 id="inventory_list_title">Disponibles</h3>
                <div class="inventory-list-controls">
                    <label for="inventory_source_filter" class="inventory-filter-label">Fuente</label>
                    <select id="inventory_source_filter" class="inventory-filter-select" aria-label="Filtrar por fuente">
                        <option value="">Todos</option>
                        <option value="zebra">Solo Zebra</option>
                        <option value="sesdii">Solo Sesdii</option>
                    </select>
                    <button type="button" class="secondary-btn inventory-list-close" id="inventory_list_close">Cerrar</button>
                </div>
            </div>
            <p id="inventory_list_status" class="inventory-list-status" aria-live="polite"></p>
            <div class="table-wrap inventory-list-table-wrap">
                <table class="basic-table inventory-list-table">
                    <thead id="inventory_list_head"></thead>
                    <tbody id="inventory_list_body"></tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="lookup_actions_menu" class="lookup-actions-menu" hidden>
        <button type="button" id="lookup_action_consultar" class="secondary-btn lookup-actions-item">Consultar codigo</button>
        <button type="button" id="lookup_action_disponibles" class="secondary-btn lookup-actions-item">Ver disponibles</button>
    </div>
</section>

<script>
(function () {
    function enableChecklistCellClick() {
        const cells = document.querySelectorAll('.check-table td');
        cells.forEach(function (cell) {
            const radio = cell.querySelector('input[type="radio"]');
            if (!radio) return;
            cell.addEventListener('click', function (e) {
                if (e.target && e.target.tagName === 'INPUT') return;
                radio.checked = true;
                radio.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });
    }

    const signatureTargets = {
        prestamo_firma_recibe: 'Firma de quien recibe',
        prestamo_firma_entrega: 'Firma de quien entrega',
    };

    const modal = document.getElementById('signature_modal');
    const modalCanvas = document.getElementById('signature_modal_canvas');
    const modalTitle = document.getElementById('signature_modal_title');
    const modalCloseBtn = document.getElementById('signature_modal_close');
    const modalClearBtn = document.getElementById('signature_modal_clear');
    const modalConfirmBtn = document.getElementById('signature_modal_confirm');
    const modalCtx = modalCanvas ? modalCanvas.getContext('2d') : null;
    const form = document.querySelector('form.data-form');
    const signaturesLocked = form && form.getAttribute('data-signatures-locked') === '1';
    const codigoEdaInput = document.getElementById('prestamo_codigo_eda');
    const numeroSerieInput = document.getElementById('prestamo_numero_serie');
    const numeroSimInput = document.getElementById('prestamo_numero_simcard');
    const modeloInput = document.getElementById('prestamo_modelo_equipo');
    const lookupCodigoGroup = document.getElementById('lookup_codigo_eda_group');
    const lookupCodigoMessage = document.getElementById('lookup_codigo_eda_message');
    const consultarInventarioBtn = document.getElementById('btn_consultar_inventario');
    const codigoImpresoraInput = document.getElementById('prestamo_codigo_impresora');
    const modeloImpresoraInput = document.getElementById('prestamo_modelo_impresora');
    const numeroSerieImpresoraInput = document.getElementById('prestamo_numero_serie_impresora');
    const lookupCodigoImpresoraGroup = document.getElementById('lookup_codigo_impresora_group');
    const lookupCodigoImpresoraMessage = document.getElementById('lookup_codigo_impresora_message');
    const consultarImpresoraBtn = document.getElementById('btn_consultar_impresora');
    const inventoryListModal = document.getElementById('inventory_list_modal');
    const inventoryListTitle = document.getElementById('inventory_list_title');
    const inventoryListStatus = document.getElementById('inventory_list_status');
    const inventoryListHead = document.getElementById('inventory_list_head');
    const inventoryListBody = document.getElementById('inventory_list_body');
    const inventoryListCloseBtn = document.getElementById('inventory_list_close');
    const inventorySourceFilter = document.getElementById('inventory_source_filter');
    const inventoryListBackdrop = inventoryListModal ? inventoryListModal.querySelector('.inventory-list-backdrop') : null;
    const lookupActionsMenu = document.getElementById('lookup_actions_menu');
    const lookupActionConsultarBtn = document.getElementById('lookup_action_consultar');
    const lookupActionDisponiblesBtn = document.getElementById('lookup_action_disponibles');
    const RELOAD_SIGNAL_KEY = 'prestamoEquipos_reload_view';
    let lookupInProgress = false;
    let lookupImpresoraInProgress = false;
    let inventoryListInProgress = false;
    let currentEdaSource = null;
    let currentImpresoraSource = null;
    let activeInventoryListType = null;
    let activeLookupActionType = null;
    let activeLookupActionButton = null;

    const signatureState = {};
    Object.keys(signatureTargets).forEach(function (signatureId) {
        signatureState[signatureId] = signaturesLocked;
    });
    if (modal) {
        modal.style.display = modal.hidden ? 'none' : 'flex';
    }

    function updateBodyModalState() {
        const signatureOpen = !!(modal && !modal.hidden);
        const listOpen = !!(inventoryListModal && !inventoryListModal.hidden);
        document.body.classList.toggle('modal-open', signatureOpen || listOpen);
    }

    updateBodyModalState();

    window.addEventListener('storage', function (event) {
        if (!event || event.key !== RELOAD_SIGNAL_KEY || !event.newValue) return;
        try {
            const payload = JSON.parse(String(event.newValue));
            if (payload && payload.view === 'asignacion') {
                window.location.href = '?view=asignacion';
            }
        } catch (err) {
            // ignore malformed payloads
        }
    });

    function closeLookupActionsMenu() {
        if (!lookupActionsMenu) return;
        lookupActionsMenu.hidden = true;
        lookupActionsMenu.setAttribute('hidden', 'hidden');
        lookupActionsMenu.style.display = 'none';
        activeLookupActionType = null;
        activeLookupActionButton = null;
    }

    function openLookupActionsMenu(type, triggerButton) {
        if (!(lookupActionsMenu instanceof HTMLElement) || !(triggerButton instanceof HTMLElement)) {
            return;
        }

        activeLookupActionType = type;
        activeLookupActionButton = triggerButton;

        if (lookupActionDisponiblesBtn instanceof HTMLButtonElement) {
            lookupActionDisponiblesBtn.textContent = type === 'eda' ? 'Ver disponibles' : 'Ver disponibles';
        }

        const rect = triggerButton.getBoundingClientRect();
        const menuWidth = 240;
        const left = Math.max(8, Math.min(window.scrollX + rect.left, window.scrollX + window.innerWidth - menuWidth - 8));

        lookupActionsMenu.hidden = false;
        lookupActionsMenu.removeAttribute('hidden');
        lookupActionsMenu.style.display = 'block';
        lookupActionsMenu.style.top = String(window.scrollY + rect.bottom + 8) + 'px';
        lookupActionsMenu.style.left = String(left) + 'px';
    }

    let activeSignatureId = '';
    let drawing = false;
    let lastDrawPoint = null;
    let lastDrawTime = 0;
    const strokeMin = 2.6;
    const strokeMax = 6.4;
    const strokeSpeedThreshold = 1.2;

    function posInCanvas(e, canvas) {
        const rect = canvas.getBoundingClientRect();
        const touch = e.touches ? e.touches[0] : null;
        const clientX = touch ? touch.clientX : e.clientX;
        const clientY = touch ? touch.clientY : e.clientY;
        const scaleX = rect.width > 0 ? (canvas.width / rect.width) : 1;
        const scaleY = rect.height > 0 ? (canvas.height / rect.height) : 1;
        return {
            x: (clientX - rect.left) * scaleX,
            y: (clientY - rect.top) * scaleY,
        };
    }

    function clearCanvas(canvas) {
        const ctx = canvas.getContext('2d');
        if (!ctx) return;
        ctx.clearRect(0, 0, canvas.width, canvas.height);
    }

    function drawDataUrlToCanvas(canvas, dataUrl) {
        clearCanvas(canvas);
        if (!dataUrl) return;
        const ctx = canvas.getContext('2d');
        if (!ctx) return;
        const image = new Image();
        image.onload = function () {
            clearCanvas(canvas);
            const scale = Math.min(canvas.width / image.width, canvas.height / image.height);
            const drawW = image.width * scale;
            const drawH = image.height * scale;
            const drawX = (canvas.width - drawW) / 2;
            const drawY = (canvas.height - drawH) / 2;
            ctx.drawImage(image, drawX, drawY, drawW, drawH);
        };
        image.src = dataUrl;
    }

    function getHiddenInput(signatureId) {
        return document.getElementById(signatureId + '_data');
    }

    function getPreviewCanvas(signatureId) {
        return document.getElementById(signatureId);
    }

    function syncPreview(signatureId) {
        const hidden = getHiddenInput(signatureId);
        const preview = getPreviewCanvas(signatureId);
        if (!hidden || !preview) return;
        drawDataUrlToCanvas(preview, String(hidden.value || ''));
    }

    function isSignatureLocked(signatureId) {
        return signatureState[signatureId] === true;
    }

    function lockSignature(signatureId) {
        signatureState[signatureId] = true;
        const preview = getPreviewCanvas(signatureId);
        const openBtn = document.querySelector('[data-sign-open="' + signatureId + '"]');
        const clearBtn = document.querySelector('[data-clear="' + signatureId + '"]');
        if (preview) {
            preview.classList.add('signature-canvas-locked');
            preview.title = 'Firma bloqueada';
        }
        [openBtn, clearBtn].forEach(function (btn) {
            if (!btn) return;
            btn.disabled = true;
            btn.style.display = 'none';
        });
    }

    function openSignatureModal(signatureId) {
        if (isSignatureLocked(signatureId)) return;
        if (!modal || !modalCanvas || !modalCtx) return;
        activeSignatureId = signatureId;
        if (modalTitle) {
            modalTitle.textContent = signatureTargets[signatureId] || 'Firma';
        }
        const hidden = getHiddenInput(signatureId);
        drawDataUrlToCanvas(modalCanvas, hidden ? String(hidden.value || '') : '');
        modal.hidden = false;
        modal.style.display = 'flex';
        updateBodyModalState();
    }

    function closeSignatureModal() {
        if (!modal) return;
        modal.hidden = true;
        modal.style.display = 'none';
        activeSignatureId = '';
        drawing = false;
        updateBodyModalState();
    }

    function startDraw(e) {
        if (activeSignatureId && isSignatureLocked(activeSignatureId)) return;
        if (!modalCanvas || !modalCtx) return;
        drawing = true;
        const p = posInCanvas(e, modalCanvas);
        lastDrawPoint = p;
        lastDrawTime = Date.now();
        modalCtx.beginPath();
        modalCtx.moveTo(p.x, p.y);
        e.preventDefault();
    }

    function resolveStrokeWidth(p) {
        if (!lastDrawPoint || !lastDrawTime) return strokeMax;
        const now = Date.now();
        const dt = Math.max(1, now - lastDrawTime);
        const dx = p.x - lastDrawPoint.x;
        const dy = p.y - lastDrawPoint.y;
        const distance = Math.sqrt((dx * dx) + (dy * dy));
        const speed = distance / dt;
        const ratio = Math.min(1, speed / strokeSpeedThreshold);
        return strokeMax - ((strokeMax - strokeMin) * ratio);
    }

    function moveDraw(e) {
        if (!drawing || !modalCanvas || !modalCtx) return;
        const p = posInCanvas(e, modalCanvas);
        modalCtx.lineWidth = resolveStrokeWidth(p);
        modalCtx.lineCap = 'round';
        modalCtx.lineJoin = 'round';
        modalCtx.strokeStyle = '#1c2430';
        modalCtx.lineTo(p.x, p.y);
        modalCtx.stroke();
        modalCtx.beginPath();
        modalCtx.moveTo(p.x, p.y);
        lastDrawPoint = p;
        lastDrawTime = Date.now();
        e.preventDefault();
    }

    function stopDraw() {
        drawing = false;
        lastDrawPoint = null;
        lastDrawTime = 0;
    }

    function syncLocalDateTime() {
        const now = new Date();
        const pad = function (value) {
            return String(value).padStart(2, '0');
        };
        const fecha = now.getFullYear() + '-' + pad(now.getMonth() + 1) + '-' + pad(now.getDate());
        const hora = pad(now.getHours()) + ':' + pad(now.getMinutes());
        const fechaInput = document.getElementById('prestamo_fecha');
        const horaInput = document.getElementById('prestamo_hora');
        if (fechaInput) fechaInput.value = fecha;
        if (horaInput) horaInput.value = hora;
    }

    function normalizeCodigo(value) {
        let normalized = String(value || '').trim().toUpperCase().replace(/\s+/g, '');
        if (/^[\w\d]+A$/.test(normalized) && !/-A$/.test(normalized)) {
            normalized = normalized.slice(0, -1) + '-A';
        }
        if (/^[\w\d]+Z$/.test(normalized) && !/-Z$/.test(normalized)) {
            normalized = normalized.slice(0, -1) + '-Z';
        }
        const match = normalized.match(/^(\d+)-(A|Z)$/);
        if (match) {
            normalized = match[1].padStart(3, '0') + '-' + match[2];
        }
        return normalized;
    }

    function hasLookupSuffix(codigo) {
        return /-A$|-Z$/.test(String(codigo || ''));
    }

    function inferEdaSourceFromCode(codigo) {
        const value = String(codigo || '');
        if (/-A$/.test(value)) return 'sesdii';
        if (/-Z$/.test(value)) return 'zebra';
        return null;
    }

    function fillMobileFields(data) {
        if (!data || typeof data !== 'object') return;
        if (numeroSerieInput) numeroSerieInput.value = String(data.numero_serie || '');
        if (numeroSimInput) numeroSimInput.value = String(data.numero_simcard || '');
        if (modeloInput) modeloInput.value = String(data.modelo_equipo || '');
    }

    function setLookupInputState(state) {
        if (!codigoEdaInput) return;
        codigoEdaInput.classList.remove('lookup-input-error', 'lookup-input-loading', 'lookup-input-success');
        if (lookupCodigoGroup) {
            lookupCodigoGroup.classList.remove('lookup-group-error', 'lookup-group-loading', 'lookup-group-success');
        }
        if (state === 'error') codigoEdaInput.classList.add('lookup-input-error');
        if (state === 'loading') codigoEdaInput.classList.add('lookup-input-loading');
        if (state === 'success') codigoEdaInput.classList.add('lookup-input-success');
        if (lookupCodigoGroup && state === 'error') lookupCodigoGroup.classList.add('lookup-group-error');
        if (lookupCodigoGroup && state === 'loading') lookupCodigoGroup.classList.add('lookup-group-loading');
        if (lookupCodigoGroup && state === 'success') lookupCodigoGroup.classList.add('lookup-group-success');
    }

    function setLookupMessage(message, type) {
        if (!lookupCodigoMessage) return;
        if (!message) {
            lookupCodigoMessage.textContent = '';
            lookupCodigoMessage.removeAttribute('title');
            lookupCodigoMessage.classList.remove('lookup-message-info', 'lookup-message-error', 'lookup-message-success');
            lookupCodigoMessage.classList.add('lookup-message-empty');
            return;
        }

        const safeType = ['info', 'error', 'success'].includes(String(type)) ? String(type) : 'info';
        lookupCodigoMessage.textContent = String(message);
        lookupCodigoMessage.setAttribute('title', String(message));
        lookupCodigoMessage.classList.remove('lookup-message-info', 'lookup-message-error', 'lookup-message-success');
        lookupCodigoMessage.classList.remove('lookup-message-empty');
        lookupCodigoMessage.classList.add('lookup-message-' + safeType);
    }

    function setLookupButtonLoading(isLoading) {
        if (!(consultarInventarioBtn instanceof HTMLButtonElement)) return;
        consultarInventarioBtn.disabled = isLoading;
        consultarInventarioBtn.classList.toggle('is-loading', isLoading);
        consultarInventarioBtn.setAttribute('aria-label', isLoading ? 'Cargando consulta de inventario' : 'Consultar inventario');
        consultarInventarioBtn.setAttribute('title', isLoading ? 'Cargando...' : 'Consultar inventario');
    }

    function normalizeCodigoImpresora(value) {
        let normalized = String(value || '').trim().toUpperCase().replace(/\s+/g, '');
        if (/^[\w\d]+B$/.test(normalized) && !/-B$/.test(normalized)) {
            normalized = normalized.slice(0, -1) + '-B';
        }
        return normalized;
    }

    function hasValidPrinterCode(codigo) {
        const value = String(codigo || '');
        return /-B$/.test(value) || /^\d+$/.test(value);
    }

    function inferPrinterSourceFromCode(codigo) {
        const value = String(codigo || '');
        if (/-B$/.test(value)) return 'sesdii';
        if (/^\d+$/.test(value)) return 'zebra';
        return null;
    }

    function sourceLabel(source) {
        return source === 'sesdii' ? 'Sesdii' : 'Zebra';
    }

    function fillPrinterFields(data) {
        if (!data || typeof data !== 'object') return;
        if (modeloImpresoraInput) modeloImpresoraInput.value = String(data.modelo || '');
        if (numeroSerieImpresoraInput) numeroSerieImpresoraInput.value = String(data.numero_serie || '');
    }

    function setLookupImpresoraInputState(state) {
        if (!codigoImpresoraInput) return;
        codigoImpresoraInput.classList.remove('lookup-input-error', 'lookup-input-loading', 'lookup-input-success');
        if (lookupCodigoImpresoraGroup) {
            lookupCodigoImpresoraGroup.classList.remove('lookup-group-error', 'lookup-group-loading', 'lookup-group-success');
        }
        if (state === 'error') codigoImpresoraInput.classList.add('lookup-input-error');
        if (state === 'loading') codigoImpresoraInput.classList.add('lookup-input-loading');
        if (state === 'success') codigoImpresoraInput.classList.add('lookup-input-success');
        if (lookupCodigoImpresoraGroup && state === 'error') lookupCodigoImpresoraGroup.classList.add('lookup-group-error');
        if (lookupCodigoImpresoraGroup && state === 'loading') lookupCodigoImpresoraGroup.classList.add('lookup-group-loading');
        if (lookupCodigoImpresoraGroup && state === 'success') lookupCodigoImpresoraGroup.classList.add('lookup-group-success');
    }

    function setLookupImpresoraMessage(message, type) {
        if (!lookupCodigoImpresoraMessage) return;
        if (!message) {
            lookupCodigoImpresoraMessage.textContent = '';
            lookupCodigoImpresoraMessage.removeAttribute('title');
            lookupCodigoImpresoraMessage.classList.remove('lookup-message-info', 'lookup-message-error', 'lookup-message-success');
            lookupCodigoImpresoraMessage.classList.add('lookup-message-empty');
            return;
        }

        const safeType = ['info', 'error', 'success'].includes(String(type)) ? String(type) : 'info';
        lookupCodigoImpresoraMessage.textContent = String(message);
        lookupCodigoImpresoraMessage.setAttribute('title', String(message));
        lookupCodigoImpresoraMessage.classList.remove('lookup-message-info', 'lookup-message-error', 'lookup-message-success');
        lookupCodigoImpresoraMessage.classList.remove('lookup-message-empty');
        lookupCodigoImpresoraMessage.classList.add('lookup-message-' + safeType);
    }

    function setLookupImpresoraButtonLoading(isLoading) {
        if (!(consultarImpresoraBtn instanceof HTMLButtonElement)) return;
        consultarImpresoraBtn.disabled = isLoading;
        consultarImpresoraBtn.classList.toggle('is-loading', isLoading);
        consultarImpresoraBtn.setAttribute('aria-label', isLoading ? 'Cargando consulta de impresora' : 'Consultar impresora');
        consultarImpresoraBtn.setAttribute('title', isLoading ? 'Cargando...' : 'Consultar impresora');
    }

    function setInventoryListStatus(message, type) {
        if (!inventoryListStatus) return;
        inventoryListStatus.classList.remove('inventory-status-info', 'inventory-status-error', 'inventory-status-success');
        if (message) {
            inventoryListStatus.textContent = String(message);
            const safeType = ['info', 'error', 'success'].includes(String(type)) ? String(type) : 'info';
            inventoryListStatus.classList.add('inventory-status-' + safeType);
            return;
        }
        inventoryListStatus.textContent = '';
    }

    function setInventorySourceFilterLoading(isLoading) {
        if (!(inventorySourceFilter instanceof HTMLSelectElement)) return;
        inventorySourceFilter.disabled = isLoading;
    }

    function getDefaultInventorySourceFilter(type) {
        const pairedSource = type === 'eda' ? currentImpresoraSource : currentEdaSource;
        if (pairedSource === 'zebra' || pairedSource === 'sesdii') {
            return pairedSource;
        }
        return '';
    }

    function openInventoryListModal(type) {
        if (!inventoryListModal) return;
        activeInventoryListType = type;
        inventoryListModal.hidden = false;
        inventoryListModal.removeAttribute('hidden');
        inventoryListModal.style.display = 'flex';
        updateBodyModalState();
    }

    function closeInventoryListModal() {
        if (!inventoryListModal) return;
        inventoryListModal.hidden = true;
        inventoryListModal.setAttribute('hidden', 'hidden');
        inventoryListModal.style.display = 'none';
        activeInventoryListType = null;
        updateBodyModalState();
    }

    function clearInventoryListTable() {
        if (inventoryListHead) inventoryListHead.innerHTML = '';
        if (inventoryListBody) inventoryListBody.innerHTML = '';
    }

    function createHeadRow(labels) {
        if (!inventoryListHead) return;
        const row = document.createElement('tr');
        labels.forEach(function (label) {
            const th = document.createElement('th');
            th.textContent = String(label);
            row.appendChild(th);
        });
        inventoryListHead.innerHTML = '';
        inventoryListHead.appendChild(row);
    }

    function appendCell(row, value) {
        const td = document.createElement('td');
        td.textContent = String(value || '');
        row.appendChild(td);
        return td;
    }

    async function fetchDisponibles(type, source) {
        const endpoint = type === 'impresora' ? 'impresoras_disponibles' : 'equipos_disponibles';
        const params = new URLSearchParams();
        params.set('api', endpoint);
        params.set('limit', '80');
        if (source) {
            params.set('source', source);
        }

        const response = await fetch('?' + params.toString(), {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            credentials: 'same-origin'
        });

        let payload = null;
        try {
            payload = await response.json();
        } catch (err) {
            payload = null;
        }

        if (!response.ok || !payload || payload.ok !== true) {
            const message = payload && payload.message ? String(payload.message) : 'No fue posible cargar los disponibles.';
            throw new Error(message);
        }

        return {
            items: Array.isArray(payload.items) ? payload.items : [],
            pendingEntregaItems: Array.isArray(payload.pending_entrega_items) ? payload.pending_entrega_items : [],
            pendingEntregaCount: Number(payload.pending_entrega_count || 0),
            pendingCount: Number(payload.pending_inventory_sync_count || 0),
            pendingMessage: payload.pending_message ? String(payload.pending_message) : ''
        };
    }

    function createSectionRow(message, colSpan, tone) {
        if (!inventoryListBody) return;
        const row = document.createElement('tr');
        row.className = 'inventory-section-row';
        if (tone) {
            row.classList.add('inventory-section-row-' + tone);
        }
        const cell = document.createElement('td');
        cell.colSpan = colSpan;
        cell.textContent = String(message || '');
        row.appendChild(cell);
        inventoryListBody.appendChild(row);
    }

    function appendDeviceRow(item, type, statusLabel) {
        if (!inventoryListBody) return;

        const row = document.createElement('tr');
        if (type === 'eda') {
            appendCell(row, item.codigo_eda || '');
            appendCell(row, item.modelo_equipo || '');
            appendCell(row, item.numero_serie || '');
            appendCell(row, item.numero_simcard || '');
            appendCell(row, statusLabel || item.estado_eda || '');
        } else {
            appendCell(row, item.codigo_impresora || '');
            appendCell(row, item.modelo || '');
            appendCell(row, item.numero_serie || '');
            appendCell(row, statusLabel || item.estado_impresora || '');
        }

        const actionCell = document.createElement('td');
        const selectBtn = document.createElement('button');
        selectBtn.type = 'button';
        selectBtn.className = 'secondary-btn inventory-select-btn';
        selectBtn.textContent = 'Usar';
        selectBtn.addEventListener('click', function () {
            selectDisponible(item, type);
        });
        actionCell.appendChild(selectBtn);
        row.appendChild(actionCell);
        inventoryListBody.appendChild(row);
    }

    async function selectDisponible(item, type) {
        if (!item || typeof item !== 'object') return;
        if (type === 'eda') {
            if (codigoEdaInput) {
                codigoEdaInput.value = String(item.codigo_eda || '');
            }
            closeInventoryListModal();
            await maybeAutofillFromInventario();
            return;
        }

        if (codigoImpresoraInput) {
            codigoImpresoraInput.value = String(item.codigo_impresora || '');
        }
        closeInventoryListModal();
        await maybeAutofillImpresoraFromInventario();
    }

    function renderDisponibles(items, type, selectedSource, meta) {
        if (!inventoryListBody || !inventoryListTitle) return;

        clearInventoryListTable();
        const sourceFilter = selectedSource || '';
        const sourceSuffix = sourceFilter ? ' (' + sourceLabel(sourceFilter) + ')' : '';
        const pendingEntregaItems = meta && Array.isArray(meta.pendingEntregaItems) ? meta.pendingEntregaItems : [];
        const pendingEntregaCount = meta && Number(meta.pendingEntregaCount || 0) > 0 ? Number(meta.pendingEntregaCount || 0) : 0;

        if (type === 'eda') {
            inventoryListTitle.textContent = 'EDA disponibles' + sourceSuffix;
            createHeadRow(['Codigo EDA', 'Modelo', 'Serial', 'Sim card', 'Estado', 'Accion']);
        } else {
            inventoryListTitle.textContent = 'Impresoras disponibles' + sourceSuffix;
            createHeadRow(['Codigo impresora', 'Modelo', 'Serial', 'Estado', 'Accion']);
        }

        const pendingCount = meta && Number(meta.pendingCount || 0) > 0 ? Number(meta.pendingCount || 0) : 0;
        const pendingMessage = meta && meta.pendingMessage ? String(meta.pendingMessage) : 'Pendiente cambios en el inventario';

        if ((!Array.isArray(items) || items.length === 0) && pendingEntregaCount === 0) {
            if (pendingCount > 0) {
                const suffix = pendingCount === 1 ? ' (1 equipo ya asignado en este proyecto).' : ' (' + pendingCount + ' equipos ya asignados en este proyecto).';
                setInventoryListStatus(pendingMessage + suffix, 'info');
                return;
            }
            setInventoryListStatus('No hay dispositivos disponibles para mostrar.', 'info');
            return;
        }

        if (pendingCount > 0 && pendingEntregaCount > 0) {
            setInventoryListStatus('Selecciona un dispositivo para autollenar. Tambien se muestran equipos en Entrega Pendiente (GCA2). ' + pendingMessage + '.', 'success');
        } else if (pendingEntregaCount > 0) {
            setInventoryListStatus('Selecciona un dispositivo para autollenar. Tambien se muestran equipos en Entrega Pendiente (GCA2).', 'success');
        } else if (pendingCount > 0) {
            setInventoryListStatus('Selecciona un dispositivo para autollenar. ' + pendingMessage + '.', 'success');
        } else {
            setInventoryListStatus('Selecciona un dispositivo para autollenar.', 'success');
        }

        if (Array.isArray(items) && items.length > 0) {
            createSectionRow('Disponibles', type === 'eda' ? 6 : 5, 'available');
            items.forEach(function (item) {
                appendDeviceRow(item, type, 'Disponible');
            });
        }

        if (pendingEntregaCount > 0) {
            createSectionRow('Entrega Pendiente', type === 'eda' ? 6 : 5, 'pending');
            pendingEntregaItems.forEach(function (item) {
                appendDeviceRow(item, type, 'Entrega Pendiente');
            });
        }
    }

    async function refreshDisponibles() {
        if (!activeInventoryListType || inventoryListInProgress) return;
        clearInventoryListTable();
        setInventoryListStatus('Cargando disponibles...', 'info');

        inventoryListInProgress = true;
        setInventorySourceFilterLoading(true);
        try {
            const source = inventorySourceFilter ? String(inventorySourceFilter.value || '') : '';
            const payload = await fetchDisponibles(activeInventoryListType, source);
            renderDisponibles(payload.items, activeInventoryListType, source, payload);
        } catch (error) {
            clearInventoryListTable();
            const message = error instanceof Error ? error.message : 'No fue posible cargar los disponibles.';
            setInventoryListStatus(message, 'error');
        } finally {
            inventoryListInProgress = false;
            setInventorySourceFilterLoading(false);
        }
    }

    async function openDisponibles(type) {
        if (inventoryListInProgress) return;
        openInventoryListModal(type);
        if (inventorySourceFilter instanceof HTMLSelectElement) {
            inventorySourceFilter.value = getDefaultInventorySourceFilter(type);
        }
        await refreshDisponibles();
    }

    async function lookupImpresoraByCodigo(codigo) {
        const url = '?api=impresora_por_codigo&codigo_impresora=' + encodeURIComponent(codigo);
        const response = await fetch(url, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            credentials: 'same-origin'
        });

        let payload = null;
        try {
            payload = await response.json();
        } catch (err) {
            payload = null;
        }

        if (!response.ok) {
            const msg = payload && payload.message ? String(payload.message) : 'No fue posible consultar impresora en este momento.';
            throw new Error(msg);
        }

        return payload;
    }

    async function maybeAutofillImpresoraFromInventario() {
        if (!codigoImpresoraInput || lookupImpresoraInProgress) return;

        const codigo = normalizeCodigoImpresora(codigoImpresoraInput.value);
        if (codigo === '') {
            setLookupImpresoraInputState('error');
            setLookupImpresoraMessage('Ingresa el codigo de impresora.', 'error');
            codigoImpresoraInput.focus();
            return;
        }
        if (!hasValidPrinterCode(codigo)) {
            setLookupImpresoraInputState('error');
            setLookupImpresoraMessage('Formato: -B o numero.', 'error');
            codigoImpresoraInput.focus();
            return;
        }

        const inferredSource = inferPrinterSourceFromCode(codigo);
        if (inferredSource && currentEdaSource && inferredSource !== currentEdaSource) {
            setLookupImpresoraInputState('error');
            setLookupImpresoraMessage('Tipo incompatible.', 'error');
            return;
        }

        codigoImpresoraInput.value = codigo;

        lookupImpresoraInProgress = true;
        setLookupImpresoraButtonLoading(true);
        setLookupImpresoraInputState('loading');
        setLookupImpresoraMessage('Consultando...', 'info');
        try {
            const payload = await lookupImpresoraByCodigo(codigo);
            if (!payload || payload.ok !== true) {
                setLookupImpresoraInputState('error');
                setLookupImpresoraMessage(payload && payload.message ? String(payload.message) : 'No fue posible consultar impresora.', 'error');
                return;
            }

            if (payload.found !== true || !payload.data) {
                setLookupImpresoraInputState('error');
                setLookupImpresoraMessage(payload.message ? String(payload.message) : 'No se encontro la impresora.', 'error');
                return;
            }

            if (payload.data.disponible !== true) {
                setLookupImpresoraInputState('error');
                if (payload.data.pendiente_cambios_inventario === true || payload.pending_inventory_sync === true) {
                    setLookupImpresoraMessage('Pendiente cambios en el inventario', 'error');
                    return;
                }
                const estado = payload.data.estado_impresora ? String(payload.data.estado_impresora) : 'Sin estado';
                setLookupImpresoraMessage('No disponible (' + estado + ')', 'error');
                return;
            }

            const source = String(payload.data.fuente || inferredSource || '');
            if (source !== '' && currentEdaSource && source !== currentEdaSource) {
                setLookupImpresoraInputState('error');
                setLookupImpresoraMessage('Tipo incompatible.', 'error');
                return;
            }
            currentImpresoraSource = source !== '' ? source : inferredSource;

            fillPrinterFields(payload.data);
            setLookupImpresoraInputState('success');
            setLookupImpresoraMessage('Autollenado exitoso.', 'success');
            window.setTimeout(function () {
                if (!lookupImpresoraInProgress) setLookupImpresoraInputState('idle');
            }, 1600);
        } catch (error) {
            setLookupImpresoraInputState('error');
            const message = error instanceof Error ? error.message : 'Error consultando impresora.';
            setLookupImpresoraMessage(message, 'error');
        } finally {
            lookupImpresoraInProgress = false;
            setLookupImpresoraButtonLoading(false);
            if (codigoImpresoraInput && codigoImpresoraInput.classList.contains('lookup-input-loading')) {
                setLookupImpresoraInputState('idle');
            }
        }
    }

    async function lookupEquipoByCodigo(codigo) {
        const url = '?api=equipo_por_codigo&codigo_eda=' + encodeURIComponent(codigo);
        const response = await fetch(url, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            credentials: 'same-origin'
        });

        let payload = null;
        try {
            payload = await response.json();
        } catch (err) {
            payload = null;
        }

        if (!response.ok) {
            const msg = payload && payload.message ? String(payload.message) : 'No fue posible consultar inventario en este momento.';
            throw new Error(msg);
        }

        return payload;
    }

    async function maybeAutofillFromInventario() {
        if (!codigoEdaInput || lookupInProgress) return;

        const codigo = normalizeCodigo(codigoEdaInput.value);
        if (codigo === '') {
            setLookupInputState('error');
            setLookupMessage('Ingresa el codigo EDA para consultar.', 'error');
            codigoEdaInput.focus();
            return;
        }
        if (!hasLookupSuffix(codigo)) {
            setLookupInputState('error');
            setLookupMessage('Usa sufijo -A o -Z.', 'error');
            codigoEdaInput.focus();
            return;
        }

        const inferredSource = inferEdaSourceFromCode(codigo);
        if (inferredSource && currentImpresoraSource && inferredSource !== currentImpresoraSource) {
            setLookupInputState('error');
            setLookupMessage('Tipo incompatible.', 'error');
            return;
        }

        codigoEdaInput.value = codigo;

        lookupInProgress = true;
        setLookupButtonLoading(true);
        setLookupInputState('loading');
        setLookupMessage('Consultando...', 'info');
        try {
            const payload = await lookupEquipoByCodigo(codigo);
            if (!payload || payload.ok !== true) {
                setLookupInputState('error');
                const rawMessage = payload && payload.message ? String(payload.message) : '';
                if (/debe terminar en\s*-A|debe terminar en\s*-Z/i.test(rawMessage)) {
                    setLookupMessage('Usa sufijo -A o -Z.', 'error');
                } else {
                    setLookupMessage(rawMessage || 'No fue posible consultar inventario.', 'error');
                }
                return;
            }

            if (payload.found !== true || !payload.data) {
                setLookupInputState('error');
                setLookupMessage(payload.message ? String(payload.message) : 'No se encontro el equipo.', 'error');
                return;
            }

            if (payload.data.disponible !== true) {
                setLookupInputState('error');
                if (payload.data.pendiente_cambios_inventario === true || payload.pending_inventory_sync === true) {
                    setLookupMessage('Pendiente cambios en el inventario', 'error');
                    return;
                }
                const estado = payload.data.estado_eda ? String(payload.data.estado_eda) : 'Sin estado';
                setLookupMessage('No disponible (' + estado + ')', 'error');
                return;
            }

            const source = String(payload.data.fuente || inferredSource || '');
            if (source !== '' && currentImpresoraSource && source !== currentImpresoraSource) {
                setLookupInputState('error');
                setLookupMessage('Tipo incompatible.', 'error');
                return;
            }
            currentEdaSource = source !== '' ? source : inferredSource;

            fillMobileFields(payload.data);
            setLookupInputState('success');
            setLookupMessage('Autollenado exitoso.', 'success');
            window.setTimeout(function () {
                if (!lookupInProgress) setLookupInputState('idle');
            }, 1600);
        } catch (error) {
            setLookupInputState('error');
            const message = error instanceof Error ? error.message : 'Error consultando inventario.';
            setLookupMessage(message, 'error');
        } finally {
            lookupInProgress = false;
            setLookupButtonLoading(false);
            if (codigoEdaInput && codigoEdaInput.classList.contains('lookup-input-loading')) {
                setLookupInputState('idle');
            }
        }
    }

    Object.keys(signatureTargets).forEach(function (signatureId) {
        syncPreview(signatureId);
        const preview = getPreviewCanvas(signatureId);
        const openBtn = document.querySelector('[data-sign-open="' + signatureId + '"]');
        const clearBtn = document.querySelector('[data-clear="' + signatureId + '"]');
        if (preview && !isSignatureLocked(signatureId)) {
            preview.addEventListener('click', function () {
                openSignatureModal(signatureId);
            });
        }
        if (openBtn && !isSignatureLocked(signatureId)) {
            openBtn.addEventListener('click', function () {
                openSignatureModal(signatureId);
            });
        }
        if (clearBtn && !isSignatureLocked(signatureId)) {
            clearBtn.addEventListener('click', function () {
                const hidden = getHiddenInput(signatureId);
                if (hidden) hidden.value = '';
                syncPreview(signatureId);
            });
        }
        if (isSignatureLocked(signatureId)) {
            lockSignature(signatureId);
        }
    });

    if (modalCanvas && modalCtx) {
        modalCanvas.addEventListener('mousedown', startDraw);
        modalCanvas.addEventListener('mousemove', moveDraw);
        window.addEventListener('mouseup', stopDraw);
        modalCanvas.addEventListener('touchstart', startDraw, { passive: false });
        modalCanvas.addEventListener('touchmove', moveDraw, { passive: false });
        modalCanvas.addEventListener('touchend', stopDraw);
    }

    if (modalCloseBtn) {
        modalCloseBtn.addEventListener('click', closeSignatureModal);
    }
    if (modalClearBtn && modalCanvas) {
        modalClearBtn.addEventListener('click', function () {
            clearCanvas(modalCanvas);
        });
    }
    if (modalConfirmBtn && modalCanvas) {
        modalConfirmBtn.addEventListener('click', function () {
            if (!activeSignatureId) return;
            const hidden = getHiddenInput(activeSignatureId);
            if (!hidden) return;
            hidden.value = modalCanvas.toDataURL('image/png');
            syncPreview(activeSignatureId);
            lockSignature(activeSignatureId);
            closeSignatureModal();
        });
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if (lookupActionsMenu && !lookupActionsMenu.hidden) {
                closeLookupActionsMenu();
            }
            if (modal && !modal.hidden) {
                closeSignatureModal();
            }
            if (inventoryListModal && !inventoryListModal.hidden) {
                closeInventoryListModal();
            }
        }
    });

    enableChecklistCellClick();

    const todosBAgrp = document.getElementById('check_dispositivo_todos_b');
    const todosBImp = document.getElementById('check_impresora_todos_b');
    if (todosBAgrp) {
        todosBAgrp.addEventListener('click', function () {
            document.querySelectorAll('input[name^="check_dispositivo["]').forEach(function (radio) {
                if (radio.value === 'B') radio.checked = true;
            });
        });
    }
    if (todosBImp) {
        todosBImp.addEventListener('click', function () {
            document.querySelectorAll('input[name^="check_impresora["]').forEach(function (radio) {
                if (radio.value === 'B') radio.checked = true;
            });
        });
    }

    syncLocalDateTime();

    if (codigoEdaInput) {
        codigoEdaInput.addEventListener('input', function () {
            currentEdaSource = inferEdaSourceFromCode(normalizeCodigo(codigoEdaInput.value));
            setLookupInputState('idle');
            setLookupMessage('', 'info');
        });
    }

    if (codigoImpresoraInput) {
        codigoImpresoraInput.addEventListener('input', function () {
            currentImpresoraSource = inferPrinterSourceFromCode(normalizeCodigoImpresora(codigoImpresoraInput.value));
            setLookupImpresoraInputState('idle');
            setLookupImpresoraMessage('', 'info');
        });
    }

    if (consultarInventarioBtn) {
        consultarInventarioBtn.addEventListener('click', function () {
            if (lookupInProgress) return;
            openLookupActionsMenu('eda', consultarInventarioBtn);
        });
    }

    if (consultarImpresoraBtn) {
        consultarImpresoraBtn.addEventListener('click', function () {
            if (lookupImpresoraInProgress) return;
            openLookupActionsMenu('impresora', consultarImpresoraBtn);
        });
    }

    if (lookupActionConsultarBtn) {
        lookupActionConsultarBtn.addEventListener('click', function () {
            const selectedType = activeLookupActionType;
            closeLookupActionsMenu();
            if (selectedType === 'eda') {
                maybeAutofillFromInventario();
                return;
            }
            if (selectedType === 'impresora') {
                maybeAutofillImpresoraFromInventario();
            }
        });
    }

    if (lookupActionDisponiblesBtn) {
        lookupActionDisponiblesBtn.addEventListener('click', function () {
            const selectedType = activeLookupActionType;
            closeLookupActionsMenu();
            if (selectedType === 'eda' || selectedType === 'impresora') {
                openDisponibles(selectedType);
            }
        });
    }

    document.addEventListener('click', function (e) {
        if (!lookupActionsMenu || lookupActionsMenu.hidden) return;
        const target = e.target;
        if (!(target instanceof Node)) return;
        const clickedInsideMenu = lookupActionsMenu.contains(target);
        const clickedOnTrigger =
            (consultarInventarioBtn && consultarInventarioBtn.contains(target)) ||
            (consultarImpresoraBtn && consultarImpresoraBtn.contains(target));
        if (!clickedInsideMenu && !clickedOnTrigger) {
            closeLookupActionsMenu();
        }
    });

    window.addEventListener('resize', function () {
        if (lookupActionsMenu && !lookupActionsMenu.hidden) {
            closeLookupActionsMenu();
        }
    });

    window.addEventListener('scroll', function () {
        if (lookupActionsMenu && !lookupActionsMenu.hidden) {
            closeLookupActionsMenu();
        }
    }, true);

    if (inventoryListCloseBtn) {
        inventoryListCloseBtn.addEventListener('click', function () {
            closeInventoryListModal();
        });
    }

    if (inventoryListBackdrop) {
        inventoryListBackdrop.addEventListener('click', function () {
            closeInventoryListModal();
        });
    }

    if (inventorySourceFilter) {
        inventorySourceFilter.addEventListener('change', function () {
            if (inventoryListModal && !inventoryListModal.hidden) {
                refreshDisponibles();
            }
        });
    }

    if (form) {
        form.addEventListener('submit', function (e) {
            if (signaturesLocked) {
                e.preventDefault();
                alert('Las firmas estan bloqueadas para este registro guardado.');
                return;
            }
            if (isSignatureLocked('prestamo_firma_recibe') && isSignatureLocked('prestamo_firma_entrega')) {
                // ambas firmas ya quedaron bloqueadas por confirmacion en zoom
            } else {
                e.preventDefault();
                alert('Debes confirmar y bloquear las dos firmas antes de guardar.');
                return;
            }
            syncLocalDateTime();
            const firmaRecibe = document.getElementById('prestamo_firma_recibe_data');
            const firmaEntrega = document.getElementById('prestamo_firma_entrega_data');
            const emptyRecibe = !firmaRecibe || String(firmaRecibe.value || '').trim() === '';
            const emptyEntrega = !firmaEntrega || String(firmaEntrega.value || '').trim() === '';
            if (emptyRecibe || emptyEntrega) {
                e.preventDefault();
                alert('Debes diligenciar las dos firmas para guardar la asignacion.');
                return;
            }
            document.querySelectorAll('[data-sign-open], [data-clear], #signature_modal_confirm, #signature_modal_clear, #signature_modal_close').forEach(function (btn) {
                if (btn instanceof HTMLButtonElement) btn.disabled = true;
            });
        });
    }
})();
</script>
