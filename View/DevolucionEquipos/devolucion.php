<?php
// Variables base para devolucion (sin procesamiento por ahora)
$devolucionMovil = [
    'estado_devolucion' => '',
    'fecha' => date('Y-m-d'),
    'hora' => date('H:i'),
];

$checkListMovil = [
    'pantalla_tactil' => '',
    'sim_card' => '',
    'carcasa' => '',
    'baterias' => '',
    'prende' => '',
    'estuche' => '',
    'cargador' => '',
    'cable_datos' => '',
];

$devolucionImpresora = [
    'estado_devolucion' => '',
];

$devolucionGeneral = [
    'observaciones' => '',
];

$checkListImpresora = [
    'carcasa' => '',
    'tapa' => '',
    'estuche' => '',
    'cargador' => '',
    'bateria' => '',
    'prende' => '',
];

$firmasDevolucion = [
    'firma_recibe' => '',
    'firma_entrega' => '',
];
$signaturesLocked = isset($_GET['ok']) && ((string)$_GET['ok'] === '1');
?>

<section class="card">
    <h2>2. Devolucion de Elementos</h2>

    <form class="search-form" method="get" action="">
        <input type="hidden" name="view" value="devolucion">
        <div class="search-fields">
            <label class="search-field search-field-year">
                <span class="search-label">Año</span>
                <select name="year">
                    <option value="todos" <?= (($actaSearchYear ?? '') === '' || ($actaSearchYear ?? '') === 'todos') ? 'selected' : '' ?>>Todos</option>
                    <?php foreach (($actaYears ?? []) as $year): ?>
                        <option value="<?= htmlspecialchars((string)$year, ENT_QUOTES, 'UTF-8') ?>" <?= ((string)($actaSearchYear ?? '') === (string)$year) ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string)$year, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="search-field search-field-query">
                <span class="search-label">Buscar acta</span>
                <input type="text" name="q" value="<?= htmlspecialchars((string)($actaSearchQuery ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="Nombre, cedula, placa, EDA, impresora, serial o modelo">
            </label>
        </div>
        <button type="submit" class="search-btn">
            <span>Buscar</span>
            <span class="search-btn-icon" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false" aria-hidden="true">
                    <path d="M11.1 22H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.706.706l3.589 3.588A2.4 2.4 0 0 1 20 8v3.25"/>
                    <path d="M14 2v5a1 1 0 0 0 1 1h5"/>
                    <path d="m21 22-2.88-2.88"/>
                    <circle cx="16" cy="17" r="3"/>
                </svg>
            </span>
        </button>
    </form>

    <?php if (!empty($_GET['error'])): ?>
        <p class="flash-error"><?= htmlspecialchars((string)$_GET['error'], ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form class="data-form" method="post" action="?view=devolucion" target="_blank" data-signatures-locked="<?= $signaturesLocked ? '1' : '0' ?>">
        <input type="hidden" name="form_type" value="devolucion">
        <input type="hidden" name="open_in_blank" value="1">
        <input type="hidden" id="devolucion_fecha" name="devolucion_movil[fecha]" value="<?= htmlspecialchars($devolucionMovil['fecha'], ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" id="devolucion_hora" name="devolucion_movil[hora]" value="<?= htmlspecialchars($devolucionMovil['hora'], ENT_QUOTES, 'UTF-8') ?>">
        <label>Acta asociada para devolucion
            <select name="acta_id" id="devolucion_acta_id" required>
                <option value="">Selecciona un acta</option>
                <?php foreach (($actaYears ?? []) as $year): ?>
                    <?php $actasDelAno = (array)($groupedActaResults[$year] ?? []); ?>
                    <?php if (count($actasDelAno) === 0) continue; ?>
                    <optgroup label="Año <?= htmlspecialchars((string)$year, ENT_QUOTES, 'UTF-8') ?>">
                        <?php foreach ($actasDelAno as $acta): ?>
                            <option value="<?= htmlspecialchars((string)$acta['id'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars((string)$acta['codigo_eda'], ENT_QUOTES, 'UTF-8') ?>
                                - <?= htmlspecialchars((string)$acta['agente'], ENT_QUOTES, 'UTF-8') ?>
                                - <?= htmlspecialchars((string)$acta['cedula'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                - <?= htmlspecialchars((string)$acta['estado'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>
        </label>

        <h3>Devolucion Dispositivo Movil</h3>
        <div class="form-grid cols-3">
            <label>Estado de devolucion
                <select name="devolucion_movil[estado_devolucion]" required>
                    <option value="">Selecciona estado</option>
                    <option value="Bueno" <?= (($devolucionMovil['estado_devolucion'] ?? '') === 'Bueno') ? 'selected' : '' ?>>Bueno</option>
                    <option value="Malo" <?= (($devolucionMovil['estado_devolucion'] ?? '') === 'Malo') ? 'selected' : '' ?>>Malo</option>
                </select>
            </label>
        </div>

        <h3>Checklist Dispositivo Movil (B/M)</h3>
        <div class="table-wrap">
            <table class="check-table">
                <thead>
                    <tr><th>Parte</th><th>B</th><th>M</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($checkListMovil as $parte => $estado): ?>
                        <tr>
                            <td><?= htmlspecialchars(ucwords(str_replace('_', ' ', $parte)), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><input type="radio" name="check_movil[<?= htmlspecialchars($parte, ENT_QUOTES, 'UTF-8') ?>]" value="B" <?= $estado === 'B' ? 'checked' : '' ?>></td>
                            <td><input type="radio" name="check_movil[<?= htmlspecialchars($parte, ENT_QUOTES, 'UTF-8') ?>]" value="M" <?= $estado === 'M' ? 'checked' : '' ?>></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h3>Devolucion Impresora</h3>
        <div class="form-grid cols-1">
            <label>Estado de devolucion impresora
                <select name="devolucion_impresora[estado_devolucion]" required>
                    <option value="">Selecciona estado</option>
                    <option value="Bueno" <?= (($devolucionImpresora['estado_devolucion'] ?? '') === 'Bueno') ? 'selected' : '' ?>>Bueno</option>
                    <option value="Malo" <?= (($devolucionImpresora['estado_devolucion'] ?? '') === 'Malo') ? 'selected' : '' ?>>Malo</option>
                </select>
            </label>
        </div>

        <h3>Checklist Impresora (B/M)</h3>
        <div class="table-wrap">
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
            <textarea name="devolucion[observaciones]" rows="4" required><?= htmlspecialchars($devolucionGeneral['observaciones'], ENT_QUOTES, 'UTF-8') ?></textarea>
        </label>

        <h3>Firmas</h3>
        <div class="signature-grid">
            <div class="signature-box">
                <p>Firma de quien recibe</p>
                <canvas id="devolucion_firma_recibe" class="signature-canvas" width="420" height="140"></canvas>
                <input type="hidden" name="firmas[firma_recibe]" id="devolucion_firma_recibe_data" value="<?= htmlspecialchars($firmasDevolucion['firma_recibe'], ENT_QUOTES, 'UTF-8') ?>">
                <button type="button" class="secondary-btn" data-sign-open="devolucion_firma_recibe" <?= $signaturesLocked ? 'disabled' : '' ?>>Firmar en zoom</button>
                <button type="button" class="secondary-btn" data-clear="devolucion_firma_recibe" <?= $signaturesLocked ? 'disabled' : '' ?>>Limpiar</button>
            </div>
            <div class="signature-box">
                <p>Firma de quien entrega</p>
                <canvas id="devolucion_firma_entrega" class="signature-canvas" width="420" height="140"></canvas>
                <input type="hidden" name="firmas[firma_entrega]" id="devolucion_firma_entrega_data" value="<?= htmlspecialchars($firmasDevolucion['firma_entrega'], ENT_QUOTES, 'UTF-8') ?>">
                <button type="button" class="secondary-btn" data-sign-open="devolucion_firma_entrega" <?= $signaturesLocked ? 'disabled' : '' ?>>Firmar en zoom</button>
                <button type="button" class="secondary-btn" data-clear="devolucion_firma_entrega" <?= $signaturesLocked ? 'disabled' : '' ?>>Limpiar</button>
            </div>
        </div>

        <button type="submit">Guardar devolucion</button>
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
        devolucion_firma_recibe: 'Firma de quien recibe',
        devolucion_firma_entrega: 'Firma de quien entrega',
    };

    const modal = document.getElementById('signature_modal');
    const modalCanvas = document.getElementById('signature_modal_canvas');
    const modalTitle = document.getElementById('signature_modal_title');
    const modalCloseBtn = document.getElementById('signature_modal_close');
    const modalClearBtn = document.getElementById('signature_modal_clear');
    const modalConfirmBtn = document.getElementById('signature_modal_confirm');
    const modalCtx = modalCanvas ? modalCanvas.getContext('2d') : null;
    const form = document.querySelector('form.data-form');
    const RELOAD_SIGNAL_KEY = 'prestamoEquipos_reload_view';
    const signaturesLocked = form && form.getAttribute('data-signatures-locked') === '1';
    const signatureState = {};
    Object.keys(signatureTargets).forEach(function (signatureId) {
        signatureState[signatureId] = signaturesLocked;
    });
    if (modal) {
        modal.style.display = modal.hidden ? 'none' : 'flex';
    }

    window.addEventListener('storage', function (event) {
        if (!event || event.key !== RELOAD_SIGNAL_KEY || !event.newValue) return;
        try {
            const payload = JSON.parse(String(event.newValue));
            if (payload && payload.view === 'devolucion') {
                window.location.href = '?view=devolucion';
            }
        } catch (err) {
            // ignore malformed payloads
        }
    });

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
        document.body.classList.add('modal-open');
    }

    function closeSignatureModal() {
        if (!modal) return;
        modal.hidden = true;
        modal.style.display = 'none';
        activeSignatureId = '';
        drawing = false;
        document.body.classList.remove('modal-open');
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
        const fechaInput = document.getElementById('devolucion_fecha');
        const horaInput = document.getElementById('devolucion_hora');
        if (fechaInput) fechaInput.value = fecha;
        if (horaInput) horaInput.value = hora;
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
        if (!modal || modal.hidden) return;
        if (e.key === 'Escape') {
            closeSignatureModal();
        }
    });

    enableChecklistCellClick();
    syncLocalDateTime();

    function shouldAutoOpenActaSelect() {
        const params = new URLSearchParams(window.location.search);
        const hasQuery = String(params.get('q') || '').trim() !== '';
        const year = String(params.get('year') || '').trim();
        const hasYear = year !== '' && year !== 'todos';
        return hasQuery || hasYear;
    }

    function autoOpenSelectIfSearched(selectId) {
        const select = document.getElementById(selectId);
        if (!(select instanceof HTMLSelectElement)) return;
        if (!shouldAutoOpenActaSelect()) return;
        if (select.options.length <= 1) return;

        if (!select.value && select.options.length > 1) {
            select.selectedIndex = 1;
        }

        select.focus();
        if (typeof select.showPicker === 'function') {
            try {
                select.showPicker();
                return;
            } catch (err) {
                // fallback below when showPicker is not allowed
            }
        }

        const expandedSize = Math.min(Math.max(4, select.options.length), 10);
        select.size = expandedSize;
        const collapse = function () {
            select.size = 1;
            select.removeEventListener('blur', collapse);
            select.removeEventListener('change', collapse);
        };
        select.addEventListener('blur', collapse);
        select.addEventListener('change', collapse);
        window.setTimeout(collapse, 5000);
    }

    autoOpenSelectIfSearched('devolucion_acta_id');

    if (form) {
        form.addEventListener('submit', function (e) {
            if (signaturesLocked) {
                e.preventDefault();
                alert('Las firmas estan bloqueadas para este registro guardado.');
                return;
            }
            if (isSignatureLocked('devolucion_firma_recibe') && isSignatureLocked('devolucion_firma_entrega')) {
                // ambas firmas ya quedaron bloqueadas por confirmacion en zoom
            } else {
                e.preventDefault();
                alert('Debes confirmar y bloquear las dos firmas antes de guardar.');
                return;
            }
            syncLocalDateTime();
            const firmaRecibe = document.getElementById('devolucion_firma_recibe_data');
            const firmaEntrega = document.getElementById('devolucion_firma_entrega_data');
            const emptyRecibe = !firmaRecibe || String(firmaRecibe.value || '').trim() === '';
            const emptyEntrega = !firmaEntrega || String(firmaEntrega.value || '').trim() === '';
            if (emptyRecibe || emptyEntrega) {
                e.preventDefault();
                alert('Debes diligenciar las dos firmas para guardar la devolucion.');
                return;
            }
            document.querySelectorAll('[data-sign-open], [data-clear], #signature_modal_confirm, #signature_modal_clear, #signature_modal_close').forEach(function (btn) {
                if (btn instanceof HTMLButtonElement) btn.disabled = true;
            });
        });
    }
})();
</script>
