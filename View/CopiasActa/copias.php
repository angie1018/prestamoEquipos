<?php
$copiasCount = count($actaResults ?? []);
$monthLabels = [
    '01' => 'Enero',
    '02' => 'Febrero',
    '03' => 'Marzo',
    '04' => 'Abril',
    '05' => 'Mayo',
    '06' => 'Junio',
    '07' => 'Julio',
    '08' => 'Agosto',
    '09' => 'Septiembre',
    '10' => 'Octubre',
    '11' => 'Noviembre',
    '12' => 'Diciembre',
];

$checkListMovilCopia = [
    'pantalla_tactil' => '',
    'sim_card'        => '',
    'carcasa'         => '',
    'baterias'        => '',
    'prende'          => '',
    'estuche'         => '',
    'cargador'        => '',
    'cable_datos'     => '',
];

$checkListImpCopia = [
    'carcasa'  => '',
    'tapa'     => '',
    'estuche'  => '',
    'cargador' => '',
    'bateria'  => '',
    'prende'   => '',
];

$signaturesLocked = isset($_GET['ok']) && ((string)$_GET['ok'] === '1');
?>

<section class="card">
    <h2>5. Copia de Acta de Asignacion</h2>

    <p class="pendientes-desc">
        Al generar la copia, el acta original quedara <strong>cerrada automaticamente</strong> (marcada como devuelta)
        y se creara una nueva acta activa con las observaciones en blanco para continuar el registro.
        Debes registrar el estado de devolucion del equipo y las firmas para poder cerrar el original.
    </p>

    <form class="search-form" method="get" action="">
        <input type="hidden" name="view" value="copias">
        <div class="search-fields">
            <label class="search-field search-field-year">
                <span class="search-label">AÃ±o</span>
                <select name="year">
                    <option value="todos" <?= (($actaSearchYear ?? '') === '' || ($actaSearchYear ?? '') === 'todos') ? 'selected' : '' ?>>Todos</option>
                    <?php foreach (($actaYears ?? []) as $year): ?>
                        <option value="<?= htmlspecialchars((string)$year, ENT_QUOTES, 'UTF-8') ?>" <?= ((string)($actaSearchYear ?? '') === (string)$year) ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string)$year, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="search-field search-field-year">
                <span class="search-label">Mes</span>
                <select name="month">
                    <option value="todos" <?= (($actaSearchMonth ?? '') === '' || ($actaSearchMonth ?? '') === 'todos') ? 'selected' : '' ?>>Todos</option>
                    <?php foreach (($actaMonths ?? []) as $month): ?>
                        <?php $monthKey = (string)$month; ?>
                        <option value="<?= htmlspecialchars($monthKey, ENT_QUOTES, 'UTF-8') ?>" <?= ((string)($actaSearchMonth ?? '') === $monthKey) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($monthLabels[$monthKey] ?? $monthKey, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="search-field search-field-query">
                <span class="search-label">Buscar acta origen</span>
                <input type="text" name="q" value="<?= htmlspecialchars((string)($actaSearchQuery ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="EDA, agente, cedula, placa, impresora o serial">
            </label>
        </div>
        <button type="submit" class="search-btn">
            <span>Filtrar</span>
        </button>
    </form>

    <p class="flash-success">Actas asignadas disponibles para copiar: <?= (int)$copiasCount ?></p>

    <?php if (!empty($_GET['error'])): ?>
        <p class="flash-error"><?= htmlspecialchars((string)$_GET['error'], ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form class="data-form" method="post" action="?view=copias" target="_blank" id="copia_acta_form"
          data-signatures-locked="<?= $signaturesLocked ? '1' : '0' ?>">
        <input type="hidden" name="form_type" value="copia_acta">
        <input type="hidden" name="open_in_blank" value="1">
        <input type="hidden" id="copia_devolucion_fecha" name="devolucion_movil[fecha]" value="<?= htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" id="copia_devolucion_hora"  name="devolucion_movil[hora]"  value="<?= htmlspecialchars(date('H:i'),    ENT_QUOTES, 'UTF-8') ?>">

        <label>Acta origen
            <select name="acta_id" required>
                <option value="">Selecciona un acta para copiar</option>
                <?php foreach (($actaYears ?? []) as $year): ?>
                    <?php $actasDelAno = (array)($groupedActaResults[$year] ?? []); ?>
                    <?php if (count($actasDelAno) === 0) continue; ?>
                    <optgroup label="AÃ±o <?= htmlspecialchars((string)$year, ENT_QUOTES, 'UTF-8') ?>">
                        <?php foreach ($actasDelAno as $acta): ?>
                            <option value="<?= htmlspecialchars((string)($acta['id'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars((string)($acta['codigo_eda'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                - <?= htmlspecialchars((string)($acta['agente'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                - <?= htmlspecialchars((string)($acta['cedula'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                - <?= htmlspecialchars((string)($acta['estado'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Observacion de la copia (opcional)
            <textarea name="copia[observacion]" rows="3" placeholder="Se genera copia para continuar registro por falta de espacio en observaciones."></textarea>
        </label>

        <h3>Devolucion del Acta Original</h3>

        <div class="form-grid cols-2">
            <label>Estado devolucion dispositivo
                <select name="devolucion_movil[estado_devolucion]" required>
                    <option value="">Selecciona estado</option>
                    <option value="Bueno">Bueno</option>
                    <option value="Malo">Malo</option>
                </select>
            </label>
            <label>Estado devolucion impresora
                <select name="devolucion_impresora[estado_devolucion]" required>
                    <option value="">Selecciona estado</option>
                    <option value="Bueno">Bueno</option>
                    <option value="Malo">Malo</option>
                </select>
            </label>
        </div>

        <h3>Checklist Dispositivo Movil (B/M)</h3>
        <button type="button" id="copia_check_movil_todos_b" class="secondary-btn">Marcar todos B</button>
        <div class="table-wrap">
            <table class="check-table">
                <thead><tr><th>Parte</th><th>B</th><th>M</th></tr></thead>
                <tbody>
                    <?php foreach ($checkListMovilCopia as $parte => $estado): ?>
                        <tr>
                            <td><?= htmlspecialchars(ucwords(str_replace('_', ' ', $parte)), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><input type="radio" name="check_movil[<?= htmlspecialchars($parte, ENT_QUOTES, 'UTF-8') ?>]" value="B" <?= $estado === 'B' ? 'checked' : '' ?>></td>
                            <td><input type="radio" name="check_movil[<?= htmlspecialchars($parte, ENT_QUOTES, 'UTF-8') ?>]" value="M" <?= $estado === 'M' ? 'checked' : '' ?>></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h3>Checklist Impresora (B/M)</h3>
        <button type="button" id="copia_check_impresora_todos_b" class="secondary-btn">Marcar todos B</button>
        <div class="table-wrap">
            <table class="check-table">
                <thead><tr><th>Parte</th><th>B</th><th>M</th></tr></thead>
                <tbody>
                    <?php foreach ($checkListImpCopia as $parte => $estado): ?>
                        <tr>
                            <td><?= htmlspecialchars(ucwords(str_replace('_', ' ', $parte)), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><input type="radio" name="check_impresora[<?= htmlspecialchars($parte, ENT_QUOTES, 'UTF-8') ?>]" value="B" <?= $estado === 'B' ? 'checked' : '' ?>></td>
                            <td><input type="radio" name="check_impresora[<?= htmlspecialchars($parte, ENT_QUOTES, 'UTF-8') ?>]" value="M" <?= $estado === 'M' ? 'checked' : '' ?>></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h3>Firmas</h3>
        <div class="signature-grid">
            <div class="signature-box">
                <p>Firma de quien recibe</p>
                <canvas id="copia_firma_recibe" class="signature-canvas" width="420" height="140"></canvas>
                <input type="hidden" name="firmas[firma_recibe]" id="copia_firma_recibe_data" value="<?= htmlspecialchars('', ENT_QUOTES, 'UTF-8') ?>">
                <button type="button" class="secondary-btn" data-sign-open="copia_firma_recibe" <?= $signaturesLocked ? 'disabled' : '' ?>>Firmar en zoom</button>
                <button type="button" class="secondary-btn" data-clear="copia_firma_recibe" <?= $signaturesLocked ? 'disabled' : '' ?>>Limpiar</button>
            </div>
            <div class="signature-box">
                <p>Firma de quien entrega</p>
                <canvas id="copia_firma_entrega" class="signature-canvas" width="420" height="140"></canvas>
                <input type="hidden" name="firmas[firma_entrega]" id="copia_firma_entrega_data" value="<?= htmlspecialchars('', ENT_QUOTES, 'UTF-8') ?>">
                <button type="button" class="secondary-btn" data-sign-open="copia_firma_entrega" <?= $signaturesLocked ? 'disabled' : '' ?>>Firmar en zoom</button>
                <button type="button" class="secondary-btn" data-clear="copia_firma_entrega" <?= $signaturesLocked ? 'disabled' : '' ?>>Limpiar</button>
            </div>
        </div>

        <button type="submit">Generar copia y cerrar acta original</button>
    </form>

    <div id="copia_signature_modal" class="signature-modal" hidden>
        <div class="signature-modal-backdrop"></div>
        <div class="signature-modal-content" role="dialog" aria-modal="true" aria-labelledby="copia_signature_modal_title">
            <h3 id="copia_signature_modal_title">Firma</h3>
            <canvas id="copia_signature_modal_canvas" class="signature-modal-canvas" width="900" height="320"></canvas>
            <div class="signature-modal-actions">
                <button type="button" class="secondary-btn" id="copia_signature_modal_close">Cerrar zoom</button>
                <button type="button" class="secondary-btn" id="copia_signature_modal_clear">Limpiar</button>
                <button type="button" id="copia_signature_modal_confirm">Confirmar firma</button>
            </div>
        </div>
    </div>
</section>

<script>
(function () {
    function enableChecklistCellClick() {
        document.querySelectorAll('#copia_acta_form .check-table td').forEach(function (cell) {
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
        copia_firma_recibe:  'Firma de quien recibe',
        copia_firma_entrega: 'Firma de quien entrega',
    };

    const modal        = document.getElementById('copia_signature_modal');
    const modalCanvas  = document.getElementById('copia_signature_modal_canvas');
    const modalTitle   = document.getElementById('copia_signature_modal_title');
    const modalCloseBtn   = document.getElementById('copia_signature_modal_close');
    const modalClearBtn   = document.getElementById('copia_signature_modal_clear');
    const modalConfirmBtn = document.getElementById('copia_signature_modal_confirm');
    const modalCtx = modalCanvas ? modalCanvas.getContext('2d') : null;
    const form = document.getElementById('copia_acta_form');
    const signaturesLocked = form && form.getAttribute('data-signatures-locked') === '1';
    const signatureState = {};
    Object.keys(signatureTargets).forEach(function (id) { signatureState[id] = signaturesLocked; });
    if (modal) modal.style.display = modal.hidden ? 'none' : 'flex';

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
        return {
            x: (clientX - rect.left) * (rect.width  > 0 ? canvas.width  / rect.width  : 1),
            y: (clientY - rect.top)  * (rect.height > 0 ? canvas.height / rect.height : 1),
        };
    }

    function clearCanvas(canvas) {
        const ctx = canvas.getContext('2d');
        if (ctx) ctx.clearRect(0, 0, canvas.width, canvas.height);
    }

    function drawDataUrlToCanvas(canvas, dataUrl) {
        clearCanvas(canvas);
        if (!dataUrl) return;
        const ctx = canvas.getContext('2d');
        if (!ctx) return;
        const img = new Image();
        img.onload = function () {
            clearCanvas(canvas);
            const scale = Math.min(canvas.width / img.width, canvas.height / img.height);
            const dw = img.width * scale, dh = img.height * scale;
            ctx.drawImage(img, (canvas.width - dw) / 2, (canvas.height - dh) / 2, dw, dh);
        };
        img.src = dataUrl;
    }

    function getHidden(id)  { return document.getElementById(id + '_data'); }
    function getPreview(id) { return document.getElementById(id); }

    function syncPreview(id) {
        const h = getHidden(id), p = getPreview(id);
        if (h && p) drawDataUrlToCanvas(p, String(h.value || ''));
    }

    function lockSignature(id) {
        signatureState[id] = true;
        const p = getPreview(id);
        if (p) { p.classList.add('signature-canvas-locked'); p.title = 'Firma bloqueada'; }
        [document.querySelector('[data-sign-open="' + id + '"]'), document.querySelector('[data-clear="' + id + '"]')]
            .forEach(function (btn) { if (btn) { btn.disabled = true; btn.style.display = 'none'; } });
    }

    function openModal(id) {
        if (signatureState[id] || !modal || !modalCanvas || !modalCtx) return;
        activeSignatureId = id;
        if (modalTitle) modalTitle.textContent = signatureTargets[id] || 'Firma';
        const h = getHidden(id);
        drawDataUrlToCanvas(modalCanvas, h ? String(h.value || '') : '');
        modal.hidden = false;
        modal.style.display = 'flex';
        document.body.classList.add('modal-open');
    }

    function closeModal() {
        if (!modal) return;
        modal.hidden = true;
        modal.style.display = 'none';
        activeSignatureId = '';
        drawing = false;
        lastDrawPoint = null;
        lastDrawTime = 0;
        document.body.classList.remove('modal-open');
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

    if (modalCanvas && modalCtx) {
        modalCanvas.addEventListener('mousedown', function (e) {
            if (!modalCtx) return;
            drawing = true;
            const p = posInCanvas(e, modalCanvas);
            lastDrawPoint = p;
            lastDrawTime = Date.now();
            modalCtx.beginPath(); modalCtx.moveTo(p.x, p.y);
            e.preventDefault();
        });
        modalCanvas.addEventListener('mousemove', function (e) {
            if (!drawing || !modalCtx) return;
            const p = posInCanvas(e, modalCanvas);
            modalCtx.lineWidth = resolveStrokeWidth(p); modalCtx.lineCap = 'round'; modalCtx.lineJoin = 'round'; modalCtx.strokeStyle = '#1c2430';
            modalCtx.lineTo(p.x, p.y); modalCtx.stroke();
            modalCtx.beginPath(); modalCtx.moveTo(p.x, p.y);
            lastDrawPoint = p;
            lastDrawTime = Date.now();
            e.preventDefault();
        });
        window.addEventListener('mouseup', function () { drawing = false; lastDrawPoint = null; lastDrawTime = 0; });
        modalCanvas.addEventListener('touchstart', function (e) {
            if (!modalCtx) return;
            drawing = true;
            const p = posInCanvas(e, modalCanvas);
            lastDrawPoint = p;
            lastDrawTime = Date.now();
            modalCtx.beginPath(); modalCtx.moveTo(p.x, p.y);
            e.preventDefault();
        }, { passive: false });
        modalCanvas.addEventListener('touchmove', function (e) {
            if (!drawing || !modalCtx) return;
            const p = posInCanvas(e, modalCanvas);
            modalCtx.lineWidth = resolveStrokeWidth(p); modalCtx.lineCap = 'round'; modalCtx.lineJoin = 'round'; modalCtx.strokeStyle = '#1c2430';
            modalCtx.lineTo(p.x, p.y); modalCtx.stroke();
            modalCtx.beginPath(); modalCtx.moveTo(p.x, p.y);
            lastDrawPoint = p;
            lastDrawTime = Date.now();
            e.preventDefault();
        }, { passive: false });
        modalCanvas.addEventListener('touchend', function () { drawing = false; lastDrawPoint = null; lastDrawTime = 0; });
    }

    if (modalCloseBtn)   modalCloseBtn.addEventListener('click', closeModal);
    if (modalClearBtn && modalCanvas) modalClearBtn.addEventListener('click', function () { clearCanvas(modalCanvas); });
    if (modalConfirmBtn && modalCanvas) {
        modalConfirmBtn.addEventListener('click', function () {
            if (!activeSignatureId) return;
            const h = getHidden(activeSignatureId);
            if (!h) return;
            h.value = modalCanvas.toDataURL('image/png');
            syncPreview(activeSignatureId);
            lockSignature(activeSignatureId);
            closeModal();
        });
    }
    document.addEventListener('keydown', function (e) {
        if (!modal || modal.hidden) return;
        if (e.key === 'Escape') closeModal();
    });

    Object.keys(signatureTargets).forEach(function (id) {
        syncPreview(id);
        const p = getPreview(id);
        const openBtn  = document.querySelector('[data-sign-open="' + id + '"]');
        const clearBtn = document.querySelector('[data-clear="' + id + '"]');
        if (!signatureState[id]) {
            if (p)       p.addEventListener('click', function () { openModal(id); });
            if (openBtn)  openBtn.addEventListener('click',  function () { openModal(id); });
            if (clearBtn) clearBtn.addEventListener('click', function () {
                const h = getHidden(id);
                if (h) h.value = '';
                syncPreview(id);
            });
        } else {
            lockSignature(id);
        }
    });

    // Todos B buttons
    document.getElementById('copia_check_movil_todos_b') &&
        document.getElementById('copia_check_movil_todos_b').addEventListener('click', function () {
            document.querySelectorAll('#copia_acta_form input[name^="check_movil["]').forEach(function (r) {
                if (r.value === 'B') r.checked = true;
            });
        });
    document.getElementById('copia_check_impresora_todos_b') &&
        document.getElementById('copia_check_impresora_todos_b').addEventListener('click', function () {
            document.querySelectorAll('#copia_acta_form input[name^="check_impresora["]').forEach(function (r) {
                if (r.value === 'B') r.checked = true;
            });
        });

    // Sync local date/time
    (function syncLocalDateTime() {
        const now = new Date();
        const pad = function (v) { return String(v).padStart(2, '0'); };
        const fecha = now.getFullYear() + '-' + pad(now.getMonth() + 1) + '-' + pad(now.getDate());
        const hora  = pad(now.getHours()) + ':' + pad(now.getMinutes());
        const fi = document.getElementById('copia_devolucion_fecha');
        const hi = document.getElementById('copia_devolucion_hora');
        if (fi) fi.value = fecha;
        if (hi) hi.value = hora;
    })();

    enableChecklistCellClick();
})();
</script>
