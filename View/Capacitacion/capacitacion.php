<?php
$firmasCapacitacion = [
    'firma_recibe' => '',
    'firma_entrega' => '',
];

$capacitacionManual = [
    'agente' => '',
    'cedula' => '',
    'placa' => '',
    'fecha' => date('Y-m-d'),
];

$signaturesLocked = isset($_GET['ok']) && ((string)$_GET['ok'] === '1');
$generatedFileParam = trim((string)($_GET['file'] ?? ''));
$generatedFileLabel = trim((string)($_GET['label'] ?? ''));
if ($generatedFileLabel === '' && $generatedFileParam !== '') {
    $generatedFileLabel = basename(str_replace('\\', '/', $generatedFileParam));
}
?>

<section class="card">
    <h2>Capacitacion Manual</h2>

    <?php if (isset($_GET['ok']) && ($_GET['ok'] === '1') && $generatedFileParam !== ''): ?>
        <p class="flash-success">
            PDF generado correctamente:
            <a class="pdf-link" href="<?= htmlspecialchars($generatedFileParam, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">
                <img src="assets/img/GCA.png" alt="" class="pdf-link-icon" aria-hidden="true">
                <?= htmlspecialchars($generatedFileLabel, ENT_QUOTES, 'UTF-8') ?>
            </a>
        </p>
    <?php endif; ?>
    <?php if (!empty($_GET['error'])): ?>
        <p class="flash-error"><?= htmlspecialchars((string)$_GET['error'], ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form class="data-form" method="post" action="?view=capacitacion" target="_blank" data-signatures-locked="<?= $signaturesLocked ? '1' : '0' ?>">
        <input type="hidden" name="form_type" value="capacitacion_manual">
        <input type="hidden" name="open_in_blank" value="1">

        <h3>Formatos</h3>
        <div class="capacitacion-manual-options">
            <label class="capacitacion-manual-option">
                <input type="checkbox" name="capacitacion_manual[tipos][gca]" value="1">
                <span>Generar GCA</span>
            </label>
            <label class="capacitacion-manual-option">
                <input type="checkbox" name="capacitacion_manual[tipos][pst]" value="1">
                <span>Generar PST</span>
            </label>
        </div>

        <div class="form-grid cols-2">
            <label>Agente
                <input type="text" name="capacitacion_manual[agente]" value="<?= htmlspecialchars($capacitacionManual['agente'], ENT_QUOTES, 'UTF-8') ?>" required>
            </label>
            <label>Cedula
                <input type="text" name="capacitacion_manual[cedula]" value="<?= htmlspecialchars($capacitacionManual['cedula'], ENT_QUOTES, 'UTF-8') ?>" required>
            </label>
            <label>Placa
                <input type="text" name="capacitacion_manual[placa]" value="<?= htmlspecialchars($capacitacionManual['placa'], ENT_QUOTES, 'UTF-8') ?>" required>
            </label>
            <label>Fecha
                <input type="date" class="capacitacion-manual-date" id="capacitacion_manual_fecha" name="capacitacion_manual[fecha]" value="<?= htmlspecialchars($capacitacionManual['fecha'], ENT_QUOTES, 'UTF-8') ?>" required>
            </label>
        </div>

        <h3>Firmas</h3>
        <div class="signature-grid">
            <div class="signature-box">
                <p>Firma del agente</p>
                <canvas id="capacitacion_firma_recibe" class="signature-canvas" width="420" height="140"></canvas>
                <input type="hidden" name="firmas[firma_recibe]" id="capacitacion_firma_recibe_data" value="<?= htmlspecialchars($firmasCapacitacion['firma_recibe'], ENT_QUOTES, 'UTF-8') ?>" required>
                <button type="button" class="secondary-btn" data-sign-open="capacitacion_firma_recibe" <?= $signaturesLocked ? 'disabled' : '' ?>>Firmar en zoom</button>
                <button type="button" class="secondary-btn" data-clear="capacitacion_firma_recibe" <?= $signaturesLocked ? 'disabled' : '' ?>>Limpiar</button>
            </div>
            <div class="signature-box">
                <p>Firma del formador</p>
                <canvas id="capacitacion_firma_entrega" class="signature-canvas" width="420" height="140"></canvas>
                <input type="hidden" name="firmas[firma_entrega]" id="capacitacion_firma_entrega_data" value="<?= htmlspecialchars($firmasCapacitacion['firma_entrega'], ENT_QUOTES, 'UTF-8') ?>" required>
                <button type="button" class="secondary-btn" data-sign-open="capacitacion_firma_entrega" <?= $signaturesLocked ? 'disabled' : '' ?>>Firmar en zoom</button>
                <button type="button" class="secondary-btn" data-clear="capacitacion_firma_entrega" <?= $signaturesLocked ? 'disabled' : '' ?>>Limpiar</button>
            </div>
        </div>

        <button type="submit">Generar capacitacion</button>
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
    const signatureTargets = {
        capacitacion_firma_recibe: 'Firma del agente',
        capacitacion_firma_entrega: 'Firma del formador',
    };

    const form = document.querySelector('form.data-form');
    const signaturesLocked = form && form.getAttribute('data-signatures-locked') === '1';
    const modal = document.getElementById('signature_modal');
    const modalCanvas = document.getElementById('signature_modal_canvas');
    const modalTitle = document.getElementById('signature_modal_title');
    const modalCloseBtn = document.getElementById('signature_modal_close');
    const modalClearBtn = document.getElementById('signature_modal_clear');
    const modalConfirmBtn = document.getElementById('signature_modal_confirm');
    const modalCtx = modalCanvas ? modalCanvas.getContext('2d') : null;
    const signatureState = {};
    let activeSignatureId = '';
    let drawing = false;
    let lastDrawPoint = null;
    let lastDrawTime = 0;
    const strokeMin = 2.6;
    const strokeMax = 6.4;
    const strokeSpeedThreshold = 1.2;

    Object.keys(signatureTargets).forEach(function (signatureId) {
        signatureState[signatureId] = signaturesLocked;
    });

    function updateModalState() {
        const isOpen = !!(modal && !modal.hidden);
        document.body.classList.toggle('modal-open', isOpen);
        if (modal) {
            modal.style.display = isOpen ? 'flex' : 'none';
        }
    }

    function syncLocalDate() {
        const now = new Date();
        const pad = function (value) {
            return String(value).padStart(2, '0');
        };
        const fecha = now.getFullYear() + '-' + pad(now.getMonth() + 1) + '-' + pad(now.getDate());
        const fechaInput = document.getElementById('capacitacion_manual_fecha');
        if (fechaInput && String(fechaInput.value || '').trim() === '') {
            fechaInput.value = fecha;
        }
    }

    function isSignatureLocked(signatureId) {
        return signatureState[signatureId] === true;
    }

    function getHiddenInput(signatureId) {
        return document.getElementById(signatureId + '_data');
    }

    function getPreviewCanvas(signatureId) {
        return document.getElementById(signatureId);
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

    function syncPreview(signatureId) {
        const hidden = getHiddenInput(signatureId);
        const preview = getPreviewCanvas(signatureId);
        if (!hidden || !preview) return;
        drawDataUrlToCanvas(preview, String(hidden.value || ''));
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
            if (!(btn instanceof HTMLButtonElement)) return;
            btn.disabled = true;
            btn.style.display = 'none';
        });
    }

    function openSignatureModal(signatureId) {
        if (isSignatureLocked(signatureId) || !modal || !modalCanvas || !modalCtx) return;
        activeSignatureId = signatureId;
        if (modalTitle) {
            modalTitle.textContent = signatureTargets[signatureId] || 'Firma';
        }
        const hidden = getHiddenInput(signatureId);
        drawDataUrlToCanvas(modalCanvas, hidden ? String(hidden.value || '') : '');
        modal.hidden = false;
        updateModalState();
    }

    function closeSignatureModal() {
        if (!modal) return;
        modal.hidden = true;
        activeSignatureId = '';
        drawing = false;
        updateModalState();
    }

    function posInCanvas(event, canvas) {
        const rect = canvas.getBoundingClientRect();
        const touch = event.touches ? event.touches[0] : null;
        const clientX = touch ? touch.clientX : event.clientX;
        const clientY = touch ? touch.clientY : event.clientY;
        const scaleX = rect.width > 0 ? (canvas.width / rect.width) : 1;
        const scaleY = rect.height > 0 ? (canvas.height / rect.height) : 1;
        return {
            x: (clientX - rect.left) * scaleX,
            y: (clientY - rect.top) * scaleY,
        };
    }

    function startDraw(event) {
        if (activeSignatureId && isSignatureLocked(activeSignatureId)) return;
        if (!modalCanvas || !modalCtx) return;
        drawing = true;
        const point = posInCanvas(event, modalCanvas);
        lastDrawPoint = point;
        lastDrawTime = Date.now();
        modalCtx.beginPath();
        modalCtx.moveTo(point.x, point.y);
        event.preventDefault();
    }

    function resolveStrokeWidth(point) {
        if (!lastDrawPoint || !lastDrawTime) return strokeMax;
        const now = Date.now();
        const dt = Math.max(1, now - lastDrawTime);
        const dx = point.x - lastDrawPoint.x;
        const dy = point.y - lastDrawPoint.y;
        const distance = Math.sqrt((dx * dx) + (dy * dy));
        const speed = distance / dt;
        const ratio = Math.min(1, speed / strokeSpeedThreshold);
        return strokeMax - ((strokeMax - strokeMin) * ratio);
    }

    function moveDraw(event) {
        if (!drawing || !modalCanvas || !modalCtx) return;
        const point = posInCanvas(event, modalCanvas);
        modalCtx.lineWidth = resolveStrokeWidth(point);
        modalCtx.lineCap = 'round';
        modalCtx.lineJoin = 'round';
        modalCtx.strokeStyle = '#1c2430';
        modalCtx.lineTo(point.x, point.y);
        modalCtx.stroke();
        modalCtx.beginPath();
        modalCtx.moveTo(point.x, point.y);
        lastDrawPoint = point;
        lastDrawTime = Date.now();
        event.preventDefault();
    }

    function stopDraw() {
        drawing = false;
        lastDrawPoint = null;
        lastDrawTime = 0;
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
                if (hidden) {
                    hidden.value = '';
                }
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

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && modal && !modal.hidden) {
            closeSignatureModal();
        }
    });

    if (form) {
        form.addEventListener('submit', function (event) {
            const tipos = form.querySelectorAll('input[name^="capacitacion_manual[tipos]"]:checked');
            if (tipos.length === 0) {
                event.preventDefault();
                alert('Debes seleccionar al menos un formato de capacitacion.');
                return;
            }

            if (signaturesLocked) {
                event.preventDefault();
                alert('Las firmas estan bloqueadas para este registro generado.');
                return;
            }

            if (!(isSignatureLocked('capacitacion_firma_recibe') && isSignatureLocked('capacitacion_firma_entrega'))) {
                event.preventDefault();
                alert('Debes confirmar y bloquear las dos firmas antes de generar la capacitacion.');
                return;
            }

            const firmaRecibe = document.getElementById('capacitacion_firma_recibe_data');
            const firmaEntrega = document.getElementById('capacitacion_firma_entrega_data');
            const emptyRecibe = !firmaRecibe || String(firmaRecibe.value || '').trim() === '';
            const emptyEntrega = !firmaEntrega || String(firmaEntrega.value || '').trim() === '';
            if (emptyRecibe || emptyEntrega) {
                event.preventDefault();
                alert('Debes diligenciar las dos firmas para generar la capacitacion.');
                return;
            }

            syncLocalDate();
            document.querySelectorAll('[data-sign-open], [data-clear], #signature_modal_confirm, #signature_modal_clear, #signature_modal_close').forEach(function (button) {
                if (button instanceof HTMLButtonElement) {
                    button.disabled = true;
                }
            });
        });
    }

    syncLocalDate();
    updateModalState();
})();
</script>
