<?php
$generatedFileParam = trim((string)($_GET['file'] ?? ''));
$generatedFileLabel = trim((string)($_GET['label'] ?? ''));
if ($generatedFileLabel === '' && $generatedFileParam !== '') {
    $generatedFileLabel = basename(str_replace('\\', '/', $generatedFileParam));
}
?>

<section class="card">
    <h2>7. Nueva imp (PST)</h2>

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

    <form class="data-form" method="post" action="?view=nueva_imp_pst" target="_blank" id="nueva_imp_pst_form">
        <input type="hidden" name="form_type" value="nueva_imp_pst">
        <input type="hidden" name="open_in_blank" value="1">

        <h3>Consulta de EDA</h3>
        <div class="form-grid cols-3">
            <label class="lookup-field-label">
                <span class="lookup-label-row">
                    <span>Codigo EDA</span>
                    <span id="pst_lookup_message" class="lookup-message lookup-message-empty" aria-live="polite"></span>
                </span>
                <div class="lookup-input-row" id="pst_lookup_group">
                    <input type="text" id="pst_codigo_eda" name="pst[codigo_eda]" placeholder="Ej: 061-Z" required>
                    <div class="lookup-actions">
                        <button type="button" id="pst_consultar_btn" class="secondary-btn lookup-btn" aria-label="Consultar EDA" title="Consultar EDA">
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

            <label>Impresora actual
                <input type="text" id="pst_impresora_actual" readonly>
            </label>

            <label>Agente actual
                <input type="text" id="pst_agente_actual" readonly>
            </label>
        </div>

        <div id="pst_resumen" class="table-wrap" style="display:none;">
            <table class="basic-table">
                <thead>
                    <tr>
                        <th>Codigo EDA</th>
                        <th>Estado EDA</th>
                        <th>Placa</th>
                        <th>Agente</th>
                        <th>Cedula</th>
                        <th>Telefono</th>
                        <th>Imp actual</th>
                        <th>Modelo imp actual</th>
                        <th>Serial imp actual</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td id="pst_res_codigo_eda"></td>
                        <td id="pst_res_estado_eda"></td>
                        <td id="pst_res_placa"></td>
                        <td id="pst_res_agente"></td>
                        <td id="pst_res_cedula"></td>
                        <td id="pst_res_telefono"></td>
                        <td id="pst_res_codigo_imp"></td>
                        <td id="pst_res_modelo_imp"></td>
                        <td id="pst_res_serial_imp"></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <h3>Reemplazo con impresora en novedades</h3>
        <div class="form-grid cols-3">
            <label>Selecciona impresora de novedades
                <select id="pst_impresora_nueva" name="pst[codigo_impresora_nueva]" required disabled>
                    <option value="">Primero consulta un codigo EDA Zebra</option>
                </select>
            </label>
            <label>Modelo nueva
                <input type="text" id="pst_modelo_nueva" readonly>
            </label>
            <label>Serial nueva
                <input type="text" id="pst_serial_nueva" readonly>
            </label>
        </div>

        <label>Observaciones (opcional)
            <textarea name="pst[observaciones]" rows="3" placeholder="Detalle adicional del cambio"></textarea>
        </label>

        <h3>Firmas</h3>
        <div class="signature-grid">
            <div class="signature-box">
                <p>Firma de quien recibe</p>
                <canvas id="pst_firma_recibe" class="signature-canvas" width="420" height="140"></canvas>
                <input type="hidden" name="firmas[firma_recibe]" id="pst_firma_recibe_data" required>
                <button type="button" class="secondary-btn" data-sign-open="pst_firma_recibe">Firmar en zoom</button>
                <button type="button" class="secondary-btn" data-clear="pst_firma_recibe">Limpiar</button>
            </div>
            <div class="signature-box">
                <p>Firma de quien entrega</p>
                <canvas id="pst_firma_entrega" class="signature-canvas" width="420" height="140"></canvas>
                <input type="hidden" name="firmas[firma_entrega]" id="pst_firma_entrega_data" required>
                <button type="button" class="secondary-btn" data-sign-open="pst_firma_entrega">Firmar en zoom</button>
                <button type="button" class="secondary-btn" data-clear="pst_firma_entrega">Limpiar</button>
            </div>
        </div>

        <button type="submit" id="pst_submit_btn" disabled>Generar nueva acta PST</button>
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
    const form = document.getElementById('nueva_imp_pst_form');
    const codeInput = document.getElementById('pst_codigo_eda');
    const consultarBtn = document.getElementById('pst_consultar_btn');
    const message = document.getElementById('pst_lookup_message');
    const lookupGroup = document.getElementById('pst_lookup_group');
    const resumen = document.getElementById('pst_resumen');
    const selectNueva = document.getElementById('pst_impresora_nueva');
    const submitBtn = document.getElementById('pst_submit_btn');

    const impActualInput = document.getElementById('pst_impresora_actual');
    const agenteActualInput = document.getElementById('pst_agente_actual');
    const modeloNuevaInput = document.getElementById('pst_modelo_nueva');
    const serialNuevaInput = document.getElementById('pst_serial_nueva');

    const resCodigoEda = document.getElementById('pst_res_codigo_eda');
    const resEstadoEda = document.getElementById('pst_res_estado_eda');
    const resPlaca = document.getElementById('pst_res_placa');
    const resAgente = document.getElementById('pst_res_agente');
    const resCedula = document.getElementById('pst_res_cedula');
    const resTelefono = document.getElementById('pst_res_telefono');
    const resCodigoImp = document.getElementById('pst_res_codigo_imp');
    const resModeloImp = document.getElementById('pst_res_modelo_imp');
    const resSerialImp = document.getElementById('pst_res_serial_imp');

    const signatureTargets = {
        pst_firma_recibe: 'Firma de quien recibe',
        pst_firma_entrega: 'Firma de quien entrega'
    };

    const modal = document.getElementById('signature_modal');
    const modalCanvas = document.getElementById('signature_modal_canvas');
    const modalTitle = document.getElementById('signature_modal_title');
    const modalCloseBtn = document.getElementById('signature_modal_close');
    const modalClearBtn = document.getElementById('signature_modal_clear');
    const modalConfirmBtn = document.getElementById('signature_modal_confirm');
    const modalCtx = modalCanvas ? modalCanvas.getContext('2d') : null;

    let impresorasNovedad = [];
    let codigoImpresoraActual = '';
    let consultaOk = false;
    let modalDrawing = false;
    let activeSignatureId = '';
    let lastDrawPoint = null;
    let lastDrawTime = 0;
    const strokeMin = 2.6;
    const strokeMax = 6.4;
    const strokeSpeedThreshold = 1.2;

    function normalizeText(value) {
        return String(value || '').trim();
    }

    function splitName(data) {
        const nombres = normalizeText(data.nombres_agente);
        const apellidos = normalizeText(data.apellidos_agente);
        if (nombres || apellidos) {
            return { nombres: nombres, apellidos: apellidos };
        }

        const full = normalizeText(data.agente_nombre);
        if (!full) {
            return { nombres: '', apellidos: '' };
        }

        const parts = full.split(/\s+/).filter(Boolean);
        if (parts.length === 1) {
            return { nombres: parts[0], apellidos: '' };
        }

        const pivot = Math.ceil(parts.length / 2);
        return {
            nombres: parts.slice(0, pivot).join(' '),
            apellidos: parts.slice(pivot).join(' ')
        };
    }

    function setLookupMessage(text, type) {
        if (!message || !lookupGroup) return;
        message.textContent = text || '';
        message.classList.remove('lookup-message-empty', 'lookup-message-success', 'lookup-message-error', 'lookup-message-info');
        lookupGroup.classList.remove('lookup-group-error', 'lookup-group-loading', 'lookup-group-success');

        if (!text) {
            message.classList.add('lookup-message-empty');
            return;
        }

        if (type === 'success') {
            message.classList.add('lookup-message-success');
            lookupGroup.classList.add('lookup-group-success');
            return;
        }
        if (type === 'loading') {
            message.classList.add('lookup-message-info');
            lookupGroup.classList.add('lookup-group-loading');
            return;
        }

        message.classList.add(type === 'info' ? 'lookup-message-info' : 'lookup-message-error');
        if (type === 'error') {
            lookupGroup.classList.add('lookup-group-error');
        }
    }

    function clearCanvas(canvas) {
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        if (!ctx) return;
        ctx.clearRect(0, 0, canvas.width, canvas.height);
    }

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

    function clearResumen() {
        consultaOk = false;
        codigoImpresoraActual = '';
        if (resumen) resumen.style.display = 'none';
        if (resCodigoEda) resCodigoEda.textContent = '';
        if (resEstadoEda) resEstadoEda.textContent = '';
        if (resPlaca) resPlaca.textContent = '';
        if (resAgente) resAgente.textContent = '';
        if (resCedula) resCedula.textContent = '';
        if (resTelefono) resTelefono.textContent = '';
        if (resCodigoImp) resCodigoImp.textContent = '';
        if (resModeloImp) resModeloImp.textContent = '';
        if (resSerialImp) resSerialImp.textContent = '';
        if (impActualInput) impActualInput.value = '';
        if (agenteActualInput) agenteActualInput.value = '';
        if (modeloNuevaInput) modeloNuevaInput.value = '';
        if (serialNuevaInput) serialNuevaInput.value = '';
        if (selectNueva) {
            selectNueva.innerHTML = '<option value="">Primero consulta un codigo EDA Zebra</option>';
            selectNueva.disabled = true;
        }
        if (submitBtn) submitBtn.disabled = true;
    }

    function hasSignature(signatureId) {
        const hidden = document.getElementById(signatureId + '_data');
        return hidden && normalizeText(hidden.value) !== '';
    }

    function refreshSubmitAvailability() {
        if (!submitBtn || !selectNueva) return;
        const hasPrinter = consultaOk && !selectNueva.disabled && normalizeText(selectNueva.value) !== '';
        const hasBothSignatures = hasSignature('pst_firma_recibe') && hasSignature('pst_firma_entrega');
        submitBtn.disabled = !(hasPrinter && hasBothSignatures);
    }

    function fillSelectNovedades(items) {
        if (!selectNueva) return;
        selectNueva.innerHTML = '';
        const defaultOption = document.createElement('option');
        defaultOption.value = '';
        defaultOption.textContent = 'Selecciona una impresora';
        selectNueva.appendChild(defaultOption);

        let enabledCount = 0;
        items.forEach(function (item) {
            const code = normalizeText(item.codigo_impresora);
            if (!code) return;
            const opt = document.createElement('option');
            opt.value = code;
            opt.textContent = code + ' - ' + normalizeText(item.modelo) + ' - ' + normalizeText(item.numero_serie) + ' - ' + (normalizeText(item.estado_impresora) || 'Sin estado');
            opt.disabled = (code === codigoImpresoraActual);
            if (opt.disabled) {
                opt.textContent += ' (actual)';
            } else {
                enabledCount++;
            }
            selectNueva.appendChild(opt);
        });

        if (enabledCount === 0) {
            selectNueva.disabled = true;
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = 'No hay impresoras diferentes disponibles en novedades';
            selectNueva.appendChild(opt);
            return;
        }

        selectNueva.disabled = false;
    }

    function fillResumen(equipo) {
        const codigoEda = normalizeText(equipo.codigo_eda || (codeInput ? codeInput.value : ''));
        const estadoEda = normalizeText(equipo.estado_eda);
        const codigoImp = normalizeText(equipo.codigo_impresora_asociada);
        const modeloImp = normalizeText(equipo.modelo_impresora_asociada);
        const serialImp = normalizeText(equipo.numero_serie_impresora_asociada);
        const placa = normalizeText(equipo.placa_agente);
        const cedula = normalizeText(equipo.cedula_agente);
        const celular = normalizeText(equipo.celular_agente);
        const nameParts = splitName(equipo);
        const agente = normalizeText(equipo.agente_nombre || (nameParts.nombres + ' ' + nameParts.apellidos));

        codigoImpresoraActual = codigoImp;

        if (resCodigoEda) resCodigoEda.textContent = codigoEda;
        if (resEstadoEda) resEstadoEda.textContent = estadoEda;
        if (resPlaca) resPlaca.textContent = placa;
        if (resAgente) resAgente.textContent = agente;
        if (resCedula) resCedula.textContent = cedula;
        if (resTelefono) resTelefono.textContent = celular;
        if (resCodigoImp) resCodigoImp.textContent = codigoImp;
        if (resModeloImp) resModeloImp.textContent = modeloImp;
        if (resSerialImp) resSerialImp.textContent = serialImp;
        if (impActualInput) impActualInput.value = codigoImp + (modeloImp ? ' - ' + modeloImp : '');
        if (agenteActualInput) agenteActualInput.value = agente;
        if (resumen) resumen.style.display = 'block';
    }

    function updateNuevaPrinterFields() {
        if (!selectNueva) return;
        const selected = normalizeText(selectNueva.value);
        const printer = impresorasNovedad.find(function (item) {
            return normalizeText(item.codigo_impresora) === selected;
        }) || null;

        if (!printer) {
            if (modeloNuevaInput) modeloNuevaInput.value = '';
            if (serialNuevaInput) serialNuevaInput.value = '';
            refreshSubmitAvailability();
            return;
        }

        if (modeloNuevaInput) modeloNuevaInput.value = normalizeText(printer.modelo);
        if (serialNuevaInput) serialNuevaInput.value = normalizeText(printer.numero_serie);
        refreshSubmitAvailability();
    }

    function openSignatureModal(signatureId) {
        if (!modal || !modalCanvas || !modalCtx) return;
        activeSignatureId = signatureId;
        modalTitle.textContent = signatureTargets[signatureId] || 'Firma';
        clearCanvas(modalCanvas);
        const hidden = document.getElementById(signatureId + '_data');
        if (hidden && hidden.value) {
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
    function startDraw(e) {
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

    function moveDraw(e) {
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

    function stopDraw() {
        modalDrawing = false;
        lastDrawPoint = null;
        lastDrawTime = 0;
    }
async function consultar() {
        const codigo = normalizeText(codeInput ? codeInput.value : '');
        if (!codigo) {
            setLookupMessage('Ingresa codigo', 'error');
            clearResumen();
            return;
        }

        clearResumen();
        setLookupMessage('Consultando...', 'loading');

        try {
            const [resEquipo, resNovedades] = await Promise.all([
                fetch('?api=equipo_por_codigo&codigo_eda=' + encodeURIComponent(codigo), {
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json' }
                }),
                fetch('?api=impresoras_novedad_pst&limit=250', {
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json' }
                })
            ]);

            const payloadEquipo = await resEquipo.json();
            const payloadNovedades = await resNovedades.json();

            if (!resEquipo.ok || !payloadEquipo || payloadEquipo.ok !== true || payloadEquipo.found !== true || !payloadEquipo.data) {
                throw new Error((payloadEquipo && payloadEquipo.message) ? payloadEquipo.message : 'Error en consulta');
            }
            if (!resNovedades.ok || !payloadNovedades || payloadNovedades.ok !== true) {
                throw new Error((payloadNovedades && payloadNovedades.message) ? payloadNovedades.message : 'Error en novedades');
            }

            const equipo = payloadEquipo.data;
            const fuente = normalizeText(equipo.fuente).toLowerCase();
            if (fuente !== 'zebra') {
                throw new Error('Nueva imp (PST) solo aplica para equipos Zebra.');
            }

            fillResumen(equipo);
            impresorasNovedad = Array.isArray(payloadNovedades.items) ? payloadNovedades.items : [];
            fillSelectNovedades(impresorasNovedad);
            consultaOk = true;
            refreshSubmitAvailability();
            setLookupMessage('OK. Elige impresora.', 'success');
        } catch (error) {
            const raw = error instanceof Error ? error.message : 'Error';
            setLookupMessage((raw.includes('-a o -z') || raw.includes('codigo debe terminar')) ? 'Usa codigo -Z' : (raw.includes('no se encontro') ? 'EDA no encontrado' : (raw.includes('solo aplica para equipos zebra') ? 'Solo Zebra (-Z)' : 'Error en consulta')), 'error');
            clearResumen();
        }
    }

    if (consultarBtn) {
        consultarBtn.addEventListener('click', consultar);
    }

    if (codeInput) {
        codeInput.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                consultar();
            }
        });
        codeInput.addEventListener('input', function () {
            clearResumen();
            setLookupMessage('', '');
        });
    }

    if (selectNueva) {
        selectNueva.addEventListener('change', updateNuevaPrinterFields);
    }

    if (modalCanvas) {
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

    if (modalClearBtn) {
        modalClearBtn.addEventListener('click', function () {
            clearCanvas(modalCanvas);
        });
    }

    if (modalConfirmBtn) {
        modalConfirmBtn.addEventListener('click', function () {
            if (!activeSignatureId || !modalCanvas) {
                closeSignatureModal();
                return;
            }
            const dataUrl = modalCanvas.toDataURL('image/png');
            const hidden = document.getElementById(activeSignatureId + '_data');
            const miniCanvas = document.getElementById(activeSignatureId);
            if (hidden) hidden.value = dataUrl;
            if (miniCanvas) drawDataUrlOnCanvas(miniCanvas, dataUrl);
            closeSignatureModal();
            refreshSubmitAvailability();
        });
    }

    if (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target && e.target.classList && e.target.classList.contains('signature-modal-backdrop')) {
                closeSignatureModal();
            }
        });
    }

    Object.keys(signatureTargets).forEach(function (signatureId) {
        const canvas = document.getElementById(signatureId);
        const hidden = document.getElementById(signatureId + '_data');
        const openBtn = document.querySelector('[data-sign-open="' + signatureId + '"]');

        if (canvas) {
            canvas.style.cursor = 'pointer';
            canvas.title = 'Haz clic para firmar en zoom';
            canvas.addEventListener('click', function (e) {
                e.preventDefault();
                openSignatureModal(signatureId);
            });
            canvas.addEventListener('touchstart', function (e) {
                e.preventDefault();
                openSignatureModal(signatureId);
            }, { passive: false });
        }

        if (openBtn) {
            openBtn.addEventListener('click', function () {
                openSignatureModal(signatureId);
            });
        }

        if (canvas && hidden && hidden.value) {
            drawDataUrlOnCanvas(canvas, hidden.value);
        }
    });

    document.addEventListener('click', function (e) {
        const target = e.target;
        if (!(target instanceof HTMLElement)) return;
        const clearId = target.getAttribute('data-clear');
        if (!clearId) return;
        const canvas = document.getElementById(clearId);
        const hidden = document.getElementById(clearId + '_data');
        if (!canvas || !hidden) return;
        clearCanvas(canvas);
        hidden.value = '';
        refreshSubmitAvailability();
    });

    if (form) {
        form.addEventListener('submit', function (event) {
            if (!consultaOk || !selectNueva || selectNueva.disabled || normalizeText(selectNueva.value) === '') {
                event.preventDefault();
                alert('Debes consultar el EDA y seleccionar la nueva impresora disponible.');
                return;
            }
            if (!hasSignature('pst_firma_recibe') || !hasSignature('pst_firma_entrega')) {
                event.preventDefault();
                alert('Debes diligenciar las dos firmas para generar el acta.');
                return;
            }
        });
    }
})();
</script>


