<?php
$novedades = [
    [
        'detalle' => '',
        'firma' => '',
    ],
];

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

$generatedFileParam = trim((string)($_GET['file'] ?? ''));
$generatedFileLabel = trim((string)($_GET['label'] ?? ''));
if ($generatedFileLabel === '' && $generatedFileParam !== '') {
    $generatedFileLabel = basename(str_replace('\\', '/', $generatedFileParam));
}
?>

<section class="card">
    <h2>3. Novedades</h2>

    <form class="search-form" method="get" action="">
        <input type="hidden" name="view" value="novedades">
        <div class="search-fields">
            <label class="search-field search-field-year">
                <span class="search-label">AÃƒÂ±o</span>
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

    <?php if (isset($_GET['ok']) && ($_GET['ok'] === '1') && $generatedFileParam !== ''): ?>
        <p class="flash-success">
            Novedad registrada correctamente en:
            <a class="pdf-link" href="<?= htmlspecialchars($generatedFileParam, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">
                <img src="assets/img/GCA.png" alt="" class="pdf-link-icon" aria-hidden="true">
                <?= htmlspecialchars($generatedFileLabel, ENT_QUOTES, 'UTF-8') ?>
            </a>
        </p>
    <?php endif; ?>
    <?php if (!empty($_GET['error'])): ?>
        <p class="flash-error"><?= htmlspecialchars((string)$_GET['error'], ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form class="data-form" method="post" action="?view=novedades">
        <input type="hidden" name="form_type" value="novedades">

        <label>Equipo asignado a editar
            <select name="acta_id" id="novedades_acta_id" required>
                <option value="">Selecciona un acta en estado prestado</option>
                <?php foreach (($actaYears ?? []) as $year): ?>
                    <?php $actasDelAno = (array)($groupedActaResults[$year] ?? []); ?>
                    <?php if (count($actasDelAno) === 0) continue; ?>
                    <optgroup label="AÃƒÂ±o <?= htmlspecialchars((string)$year, ENT_QUOTES, 'UTF-8') ?>">
                        <?php foreach ($actasDelAno as $acta): ?>
                            <?php $remainingRows = (int)($acta['remaining_rows_observaciones'] ?? 0); ?>
                            <option value="<?= htmlspecialchars((string)$acta['id'], ENT_QUOTES, 'UTF-8') ?>" data-remaining-rows="<?= $remainingRows ?>">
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
        <p id="novedades_limit_msg" class="flash-success" style="display:none;"></p>

        <h3>Agregar Novedad</h3>
        <p class="capacitacion-help">Solo se permite una novedad por registro.</p>
        <div id="novedades_container" class="novedades-grid">
            <?php foreach ($novedades as $idx => $novedad): ?>
                <div class="novedad-item" data-novedad-index="<?= (int)$idx ?>">
                    <div class="form-grid cols-1">
                        <label>Novedad
                            <input type="text" name="novedades[<?= (int)$idx ?>][detalle]" value="<?= htmlspecialchars((string)$novedad['detalle'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Ej: Bateria con desgaste">
                        </label>
                    </div>

                    <div class="novedad-signature-row">
                        <div class="novedad-signature-box">
                            <p>Firma del asignado</p>
                            <canvas id="novedad_firma_<?= (int)$idx ?>" class="signature-canvas signature-canvas-sm" width="280" height="86"></canvas>
                            <input type="hidden" name="novedades[<?= (int)$idx ?>][firma]" id="novedad_firma_<?= (int)$idx ?>_data" value="<?= htmlspecialchars((string)$novedad['firma'], ENT_QUOTES, 'UTF-8') ?>">
                            <button type="button" class="secondary-btn" data-sign-open="novedad_firma_<?= (int)$idx ?>">Firmar en zoom</button>
                            <button type="button" class="secondary-btn" data-clear="novedad_firma_<?= (int)$idx ?>">Limpiar</button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <button type="submit">Guardar novedad</button>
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
    const modal = document.getElementById('signature_modal');
    const modalCanvas = document.getElementById('signature_modal_canvas');
    const modalTitle = document.getElementById('signature_modal_title');
    const modalCloseBtn = document.getElementById('signature_modal_close');
    const modalClearBtn = document.getElementById('signature_modal_clear');
    const modalConfirmBtn = document.getElementById('signature_modal_confirm');
    const modalCtx = modalCanvas ? modalCanvas.getContext('2d') : null;
    const signatureLocked = {};
    let activeSignatureId = '';
    let modalDrawing = false;
    let lastDrawPoint = null;
    let lastDrawTime = 0;
    const strokeMin = 3.4;
    const strokeMax = 8.6;
    const strokeSpeedThreshold = 1.2;

    function drawDataUrlOnCanvas(canvas, dataUrl) {
        if (!canvas || !dataUrl) return;
        const ctx = canvas.getContext('2d');
        if (!ctx) return;
        const image = new Image();
        image.onload = function () {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(image, 0, 0, canvas.width, canvas.height);
        };
        image.src = dataUrl;
    }

    function lockSignature(signatureId) {
        signatureLocked[signatureId] = true;
        const canvas = document.getElementById(signatureId);
        const openBtn = document.querySelector('[data-sign-open="' + signatureId + '"]');
        const clearBtn = document.querySelector('[data-clear="' + signatureId + '"]');
        if (canvas) {
            canvas.classList.add('signature-canvas-locked');
            canvas.title = 'Firma bloqueada';
        }
        if (openBtn) {
            openBtn.disabled = true;
            openBtn.style.display = 'none';
        }
        if (clearBtn) {
            clearBtn.disabled = true;
            clearBtn.style.display = 'none';
        }
    }

    function openSignatureModal(signatureId) {
        if (signatureLocked[signatureId] === true) return;
        if (!modal || !modalCanvas || !modalCtx || !signatureId) return;
        const hidden = document.getElementById(signatureId + '_data');
        const miniCanvas = document.getElementById(signatureId);
        if (!hidden || !miniCanvas) return;

        activeSignatureId = signatureId;
        modalTitle.textContent = 'Firma del asignado';
        modalCtx.clearRect(0, 0, modalCanvas.width, modalCanvas.height);
        if (hidden.value) {
            drawDataUrlOnCanvas(modalCanvas, hidden.value);
        }

        modal.hidden = false;
        modal.style.display = 'flex';
    }

    function closeSignatureModal() {
        if (!modal) return;
        modal.hidden = true;
        modal.style.display = 'none';
        activeSignatureId = '';
    }

    function getModalPos(e) {
        const rect = modalCanvas.getBoundingClientRect();
        const touch = e.touches ? e.touches[0] : null;
        const clientX = touch ? touch.clientX : e.clientX;
        const clientY = touch ? touch.clientY : e.clientY;
        const scaleX = rect.width > 0 ? (modalCanvas.width / rect.width) : 1;
        const scaleY = rect.height > 0 ? (modalCanvas.height / rect.height) : 1;
        return { x: (clientX - rect.left) * scaleX, y: (clientY - rect.top) * scaleY };
    }

    function startModalDraw(e) {
        if (!modalCtx) return;
        modalDrawing = true;
        const p = getModalPos(e);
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

    function moveModalDraw(e) {
        if (!modalCtx || !modalDrawing) return;
        const p = getModalPos(e);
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

    function stopModalDraw() {
        modalDrawing = false;
        lastDrawPoint = null;
        lastDrawTime = 0;
    }

    if (modalCanvas) {
        modalCanvas.addEventListener('mousedown', startModalDraw);
        modalCanvas.addEventListener('mousemove', moveModalDraw);
        window.addEventListener('mouseup', stopModalDraw);

        modalCanvas.addEventListener('touchstart', startModalDraw, { passive: false });
        modalCanvas.addEventListener('touchmove', moveModalDraw, { passive: false });
        modalCanvas.addEventListener('touchend', stopModalDraw);
    }

    if (modalCloseBtn) {
        modalCloseBtn.addEventListener('click', closeSignatureModal);
    }
    if (modalClearBtn) {
        modalClearBtn.addEventListener('click', function () {
            if (!modalCtx || !modalCanvas) return;
            modalCtx.clearRect(0, 0, modalCanvas.width, modalCanvas.height);
        });
    }
    if (modalConfirmBtn) {
        modalConfirmBtn.addEventListener('click', function () {
            if (!activeSignatureId || !modalCanvas) {
                closeSignatureModal();
                return;
            }
            const hidden = document.getElementById(activeSignatureId + '_data');
            const miniCanvas = document.getElementById(activeSignatureId);
            if (hidden && miniCanvas) {
                const dataUrl = modalCanvas.toDataURL('image/png');
                hidden.value = dataUrl;
                drawDataUrlOnCanvas(miniCanvas, dataUrl);
                lockSignature(activeSignatureId);
            }
            closeSignatureModal();
        });
    }

    if (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target && e.target.classList && e.target.classList.contains('signature-modal-backdrop')) {
                closeSignatureModal();
            }
        });
    }

    document.addEventListener('click', function (e) {
        const target = e.target;
        if (!(target instanceof HTMLElement)) return;

        const signatureId = target.getAttribute('data-sign-open');
        if (signatureId) {
            openSignatureModal(signatureId);
            return;
        }

        const clearId = target.getAttribute('data-clear');
        if (!clearId || signatureLocked[clearId] === true) return;
        const canvas = document.getElementById(clearId);
        const hidden = document.getElementById(clearId + '_data');
        if (!canvas || !hidden) return;
        const ctx = canvas.getContext('2d');
        if (!ctx) return;
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        hidden.value = '';
    });

    function initSignature(canvasId) {
        const canvas = document.getElementById(canvasId);
        const hidden = document.getElementById(canvasId + '_data');
        if (!canvas || !hidden) return;

        canvas.style.cursor = 'pointer';
        canvas.title = 'Haz clic para firmar en zoom';

        const openFromCanvas = function (e) {
            e.preventDefault();
            openSignatureModal(canvasId);
        };
        canvas.addEventListener('click', openFromCanvas);
        canvas.addEventListener('touchstart', openFromCanvas, { passive: false });

        if (hidden.value) {
            drawDataUrlOnCanvas(canvas, hidden.value);
        }
    }

    initSignature('novedad_firma_0');

    const novedadesContainer = document.getElementById('novedades_container');
    const actaSelect = document.getElementById('novedades_acta_id');
    const limitMsg = document.getElementById('novedades_limit_msg');
    const form = document.querySelector('form.data-form');
    const MAX_NOVEDADES = 5;

    function getRemainingSlots() {
        if (!actaSelect) return 0;
        const option = actaSelect.options[actaSelect.selectedIndex];
        if (!option) return 0;
        const raw = option.getAttribute('data-remaining-rows') || '0';
        const count = Number.parseInt(raw, 10);
        return Number.isNaN(count) ? 0 : count;
    }

    function updateLimitUi() {
        if (!limitMsg) return;
        const remaining = getRemainingSlots();
        if (!actaSelect || !actaSelect.value) {
            limitMsg.style.display = 'none';
            return;
        }
        limitMsg.style.display = 'block';
        limitMsg.textContent = 'Filas disponibles para novedades: ' + remaining + ' de ' + MAX_NOVEDADES;
        limitMsg.className = remaining === 0 ? 'flash-error' : 'flash-success';
        const detalle = form ? form.querySelector('input[name="novedades[0][detalle]"]') : null;
        const signBtn = form ? form.querySelector('[data-sign-open="novedad_firma_0"]') : null;
        const clearBtn = form ? form.querySelector('[data-clear="novedad_firma_0"]') : null;
        const submitBtn = form ? form.querySelector('button[type="submit"]') : null;
        const disabledByLimit = remaining === 0;
        if (detalle) detalle.disabled = disabledByLimit;
        if (signBtn) signBtn.disabled = disabledByLimit;
        if (clearBtn) clearBtn.disabled = disabledByLimit;
        if (submitBtn) submitBtn.disabled = disabledByLimit;
    }

    if (novedadesContainer && form) {
        form.addEventListener('submit', function (e) {
            const detalleInputs = Array.from(form.querySelectorAll('input[name*="[detalle]"]'));
            const filledNow = detalleInputs.filter(function (input) {
                return String(input.value || '').trim() !== '';
            }).length;
            if (filledNow === 0) {
                e.preventDefault();
                alert('Debes diligenciar una novedad.');
                return;
            }
            if (filledNow > 1) {
                e.preventDefault();
                alert('Solo se permite una novedad por registro.');
                return;
            }
            const firma = form.querySelector('input[name="novedades[0][firma]"]');
            if (!firma || String(firma.value || '').trim() === '') {
                e.preventDefault();
                alert('La firma del asignado es obligatoria.');
                return;
            }
            if (filledNow > getRemainingSlots()) {
                e.preventDefault();
                alert('Superas el cupo disponible de novedades para esta acta.');
            }
        });
    }

    if (actaSelect) {
        actaSelect.addEventListener('change', updateLimitUi);
    }

    function shouldAutoOpenActaSelect() {
        const params = new URLSearchParams(window.location.search);
        const hasQuery = String(params.get('q') || '').trim() !== '';
        const year = String(params.get('year') || '').trim();
        const month = String(params.get('month') || '').trim();
        const hasYear = year !== '' && year !== 'todos';
        const hasMonth = month !== '' && month !== 'todos';
        return hasQuery || hasYear || hasMonth;
    }

    function autoOpenSelectIfSearched(select) {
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

    autoOpenSelectIfSearched(actaSelect);

    updateLimitUi();
})();
</script>
