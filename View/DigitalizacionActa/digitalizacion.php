<?php
$digitalizacionData = [
    'codigo_eda' => '',
    'fecha' => date('Y-m-d'),
    'hora' => '00:00',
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

$firmasDigitalizacion = [
    'firma_recibe' => '',
    'firma_entrega' => '',
];

$generatedFileParam = trim((string)($_GET['file'] ?? ''));
$generatedFileLabel = trim((string)($_GET['label'] ?? ''));
if ($generatedFileLabel === '' && $generatedFileParam !== '') {
    $generatedFileLabel = basename(str_replace('\\', '/', $generatedFileParam));
}
?>

<section class="card">
    <h2>6. Digitalizar Acta Fisica</h2>

    <?php if (isset($_GET['ok']) && ($_GET['ok'] === '1') && $generatedFileParam !== ''): ?>
        <p class="flash-success">
            Acta digitalizada correctamente:
            <a class="pdf-link" href="<?= htmlspecialchars($generatedFileParam, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">
                <img src="assets/img/GCA.png" alt="" class="pdf-link-icon" aria-hidden="true">
                <?= htmlspecialchars($generatedFileLabel, ENT_QUOTES, 'UTF-8') ?>
            </a>
        </p>
    <?php endif; ?>

    <?php if (!empty($_GET['error'])): ?>
        <p class="flash-error"><?= htmlspecialchars((string)$_GET['error'], ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form class="data-form" method="post" action="?view=digitalizacion" target="_blank" id="digitalizacion_form">
        <input type="hidden" name="form_type" value="digitalizacion_acta">
        <input type="hidden" name="open_in_blank" value="1">
        <input type="hidden" name="digitalizacion[consultado]" id="digitalizacion_consultado" value="0">
        <input type="hidden" name="capacitacion[fecha_inventario]" id="digital_fecha_capacitacion_inventario" value="">

        <input type="hidden" name="prestamo[fecha]" id="digital_fecha_asignacion" value="<?= htmlspecialchars($digitalizacionData['fecha'], ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="prestamo[placa]" id="digital_placa" value="">
        <input type="hidden" name="prestamo[nombres]" id="digital_nombres" value="">
        <input type="hidden" name="prestamo[apellidos]" id="digital_apellidos" value="">
        <input type="hidden" name="prestamo[cedula]" id="digital_cedula" value="">
        <input type="hidden" name="prestamo[celular]" id="digital_celular" value="">
        <input type="hidden" name="prestamo[empresa_unidad]" id="digital_empresa_unidad" value="TrÃ¡nsito">
        <input type="hidden" name="prestamo[clase_equipo]" value="Movil PDA">
        <input type="hidden" name="prestamo[modelo_equipo]" id="digital_modelo_eda" value="">
        <input type="hidden" name="prestamo[numero_serie]" id="digital_serial_eda" value="">
        <input type="hidden" name="prestamo[numero_simcard]" id="digital_numero_sim" value="">

        <input type="hidden" name="impresora[clase_equipo]" value="IMPRESORA">
        <input type="hidden" name="impresora[codigo_impresora]" id="digital_codigo_impresora" value="">
        <input type="hidden" name="impresora[modelo]" id="digital_modelo_impresora" value="">
        <input type="hidden" name="impresora[numero_serie]" id="digital_serial_impresora" value="">

        <h3>Consulta inicial</h3>
        <div class="form-grid cols-3">
            <label class="lookup-field-label">
                <span class="lookup-label-row">
                    <span>Codigo EDA</span>
                    <span id="digitalizacion_lookup_message" class="lookup-message lookup-message-empty" aria-live="polite"></span>
                </span>
                <div class="lookup-input-row" id="digitalizacion_lookup_group">
                    <input type="text" id="digitalizacion_codigo_eda" name="prestamo[codigo_eda]" placeholder="Ej: 025-A" value="<?= htmlspecialchars($digitalizacionData['codigo_eda'], ENT_QUOTES, 'UTF-8') ?>" required>
                    <div class="lookup-actions">
                        <button type="button" id="digitalizacion_consultar_btn" class="secondary-btn lookup-btn" aria-label="Consultar EDA" title="Consultar EDA">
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

            <label>Fecha de asignacion (consulta)
                <input type="text" id="digital_fecha_mostrada" value="" readonly>
            </label>

            <label>Hora de asignacion (manual)
                <input type="time" name="prestamo[hora]" id="digital_hora_asignacion" value="00:00" required>
            </label>
        </div>

        <div id="digitalizacion_resumen" class="table-wrap" style="display:none;">
            <table class="basic-table">
                <thead>
                    <tr>
                        <th>Codigo EDA</th>
                        <th>Estado EDA</th>
                        <th>Codigo imp</th>
                        <th>Estado imp</th>
                        <th>Placa agente</th>
                        <th>Nombre agente</th>
                            <th>Cedula</th>
                            <th>Telefono</th>
                        <th>Fecha asignacion</th>
                        <th>Fecha capacitacion actual</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td id="res_codigo_eda"></td>
                        <td id="res_estado_eda"></td>
                        <td id="res_codigo_impresora"></td>
                        <td id="res_estado_impresora"></td>
                        <td id="res_placa_agente"></td>
                        <td id="res_nombre_agente"></td>
                            <td id="res_cedula_agente"></td>
                            <td id="res_telefono_agente"></td>
                        <td id="res_fecha_asignacion"></td>
                        <td id="res_fecha_capacitacion_actual"></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <label class="confirmation-checkbox-label">
            <input type="checkbox" name="digitalizacion[confirmado]" id="digitalizacion_confirmado" value="1" required>
            <span>âœ“ Confirmo que los datos consultados corresponden al acta fisica y deseo generar el formato digital.</span>
        </label>
        <p id="digital_confirm_warning" class="flash-error" style="display:none; font-weight: bold; font-size: 1.05rem;">âš ï¸ Marca la confirmaciÃ³n</p>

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
            <textarea name="prestamo[observaciones]" rows="4"></textarea>
        </label>

        <h3>Firmas</h3>
        <div class="signature-grid">
            <div class="signature-box">
                <p>Firma de quien recibe</p>
                <canvas id="digital_firma_recibe" class="signature-canvas" width="420" height="140"></canvas>
                <input type="hidden" name="firmas[firma_recibe]" id="digital_firma_recibe_data" value="<?= htmlspecialchars($firmasDigitalizacion['firma_recibe'], ENT_QUOTES, 'UTF-8') ?>" required>
                <button type="button" class="secondary-btn" data-sign-open="digital_firma_recibe">Firmar en zoom</button>
                <button type="button" class="secondary-btn" data-clear="digital_firma_recibe">Limpiar</button>
            </div>
            <div class="signature-box">
                <p>Firma de quien entrega</p>
                <canvas id="digital_firma_entrega" class="signature-canvas" width="420" height="140"></canvas>
                <input type="hidden" name="firmas[firma_entrega]" id="digital_firma_entrega_data" value="<?= htmlspecialchars($firmasDigitalizacion['firma_entrega'], ENT_QUOTES, 'UTF-8') ?>" required>
                <button type="button" class="secondary-btn" data-sign-open="digital_firma_entrega">Firmar en zoom</button>
                <button type="button" class="secondary-btn" data-clear="digital_firma_entrega">Limpiar</button>
            </div>
        </div>

        <div class="capacitacion-toggle-wrap">
            <input type="hidden" name="capacitacion[habilitada]" value="0">
            <label class="capacitacion-switch" for="digital_capacitacion_habilitada">
                <input type="checkbox" id="digital_capacitacion_habilitada" name="capacitacion[habilitada]" value="1">
                <span class="capacitacion-switch-track" aria-hidden="true"><span class="capacitacion-switch-thumb"></span></span>
                <span class="capacitacion-switch-label">Generar tambien actas de capacitacion (GCA y PST)</span>
            </label>
        </div>

        <button type="submit" id="digital_submit_btn" disabled>Generar acta digitalizada</button>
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
// Inicializar hora a 00:00
window.addEventListener('DOMContentLoaded', function () {
    const horaInput = document.getElementById('digital_hora_asignacion');
    if (horaInput) {
        horaInput.value = '00:00';
    }
});
</script>

<script>
(function () {
    const codeInput = document.getElementById('digitalizacion_codigo_eda');
    const lookupBtn = document.getElementById('digitalizacion_consultar_btn');
    const message = document.getElementById('digitalizacion_lookup_message');
    const lookupGroup = document.getElementById('digitalizacion_lookup_group');
    const resumen = document.getElementById('digitalizacion_resumen');
    const confirmCheck = document.getElementById('digitalizacion_confirmado');
    const submitBtn = document.getElementById('digital_submit_btn');
    const consultedInput = document.getElementById('digitalizacion_consultado');

    const fechaHidden = document.getElementById('digital_fecha_asignacion');
    const fechaShown = document.getElementById('digital_fecha_mostrada');
    const fechaCapInvHidden = document.getElementById('digital_fecha_capacitacion_inventario');

    const placaInput = document.getElementById('digital_placa');
    const nombresInput = document.getElementById('digital_nombres');
    const apellidosInput = document.getElementById('digital_apellidos');
    const cedulaInput = document.getElementById('digital_cedula');
    const celularInput = document.getElementById('digital_celular');

    const modeloEda = document.getElementById('digital_modelo_eda');
    const serialEda = document.getElementById('digital_serial_eda');
    const simEda = document.getElementById('digital_numero_sim');
    const codigoImp = document.getElementById('digital_codigo_impresora');
    const modeloImp = document.getElementById('digital_modelo_impresora');
    const serialImp = document.getElementById('digital_serial_impresora');

    const resCodigoEda = document.getElementById('res_codigo_eda');
    const resEstadoEda = document.getElementById('res_estado_eda');
    const resCodigoImp = document.getElementById('res_codigo_impresora');
    const resEstadoImp = document.getElementById('res_estado_impresora');
    const resPlaca = document.getElementById('res_placa_agente');
    const resNombre = document.getElementById('res_nombre_agente');
    const resCedula = document.getElementById('res_cedula_agente');
    const resTelefono = document.getElementById('res_telefono_agente');
    const resFecha = document.getElementById('res_fecha_asignacion');
    const resFechaCapActual = document.getElementById('res_fecha_capacitacion_actual');

    const capToggle = document.getElementById('digital_capacitacion_habilitada');

    let inventoryValidated = false;

    function enableChecklistCellClick() {
        const cells = document.querySelectorAll('.check-table td');
        cells.forEach(function (cell) {
            const radio = cell.querySelector('input[type="radio"]');
            if (!radio) return;
            cell.addEventListener('click', function (event) {
                if (event.target && event.target.tagName === 'INPUT') return;
                radio.checked = true;
                radio.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });
    }

    function normalizeText(value) {
        return String(value || '').trim().toLowerCase();
    }

    function isProduccion(estado) {
        return normalizeText(estado).includes('produccion');
    }

    function normalizeDate(value) {
        const raw = String(value || '').trim();
        if (!raw) return '';
        if (/^\d{4}-\d{2}-\d{2}$/.test(raw)) return raw;
        const fromIso = raw.split('T')[0];
        if (/^\d{4}-\d{2}-\d{2}$/.test(fromIso)) return fromIso;
        const fromSpace = raw.split(' ')[0];
        if (/^\d{4}-\d{2}-\d{2}$/.test(fromSpace)) return fromSpace;
        const parsed = new Date(raw);
        if (!Number.isNaN(parsed.getTime())) {
            const y = parsed.getFullYear();
            const m = String(parsed.getMonth() + 1).padStart(2, '0');
            const d = String(parsed.getDate()).padStart(2, '0');
            return y + '-' + m + '-' + d;
        }
        return '';
    }

    function splitName(data) {
        const n = String(data.nombres_agente || '').trim();
        const a = String(data.apellidos_agente || '').trim();
        if (n || a) {
            return { nombres: n, apellidos: a };
        }

        const full = String(data.agente_nombre || '').trim();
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
            apellidos: parts.slice(pivot).join(' '),
        };
    }

    function setLookupMessage(text, type) {
        if (!message || !lookupGroup) return;
        message.textContent = text || '';
        message.classList.remove('lookup-message-empty', 'lookup-message-success', 'lookup-message-error', 'lookup-message-info');
        lookupGroup.classList.remove('lookup-state-success', 'lookup-state-error', 'lookup-state-loading');

        if (!text) {
            message.classList.add('lookup-message-empty');
            return;
        }
        if (type === 'success') {
            message.classList.add('lookup-message-success');
            lookupGroup.classList.add('lookup-state-success');
            return;
        }
        if (type === 'loading') {
            message.classList.add('lookup-message-info');
            lookupGroup.classList.add('lookup-state-loading');
            return;
        }

        message.classList.add(type === 'info' ? 'lookup-message-info' : 'lookup-message-error');
        if (type === 'error') {
            lookupGroup.classList.add('lookup-state-error');
        }
    }

    function clearConsultedData() {
        if (fechaHidden) fechaHidden.value = '';
        if (fechaShown) fechaShown.value = '';
        if (placaInput) placaInput.value = '';
        if (nombresInput) nombresInput.value = '';
        if (apellidosInput) apellidosInput.value = '';
        if (cedulaInput) cedulaInput.value = '';
        if (celularInput) celularInput.value = '';
        if (serialEda) serialEda.value = '';
        if (simEda) simEda.value = '';
        if (codigoImp) codigoImp.value = '';
        if (modeloImp) modeloImp.value = '';
        if (serialImp) serialImp.value = '';

        if (resumen) resumen.style.display = 'none';
        if (resFechaCapActual) resFechaCapActual.textContent = '';
        if (fechaCapInvHidden) fechaCapInvHidden.value = '';
        if (consultedInput) consultedInput.value = '0';
        inventoryValidated = false;
        if (confirmCheck) confirmCheck.checked = false;
        if (submitBtn) submitBtn.disabled = true;
    }

    function updateSubmitAvailability() {
        if (!submitBtn) return;
        submitBtn.disabled = !(inventoryValidated && confirmCheck && confirmCheck.checked);
    }

    function fillConsultedData(data) {
        const codigoEda = String(data.codigo_eda || '').trim();
        const estadoEda = String(data.estado_eda || '').trim();
        const codigoImpresora = String(data.codigo_impresora_asociada || '').trim();
        const estadoImpresora = String(data.estado_impresora_asociada || '').trim();

        if (!isProduccion(estadoEda)) {
            throw new Error('Equipo no disponible');
        }
        if (!isProduccion(estadoImpresora)) {
            throw new Error('Impresora no disponible');
        }
        if (!codigoImpresora) {
            throw new Error('Sin impresora asociada');
        }

        const fechaAsignacion = normalizeDate(data.fecha_asignacion || '');
        if (!fechaAsignacion) {
            throw new Error('Sin fecha de asignaciÃ³n');
        }

        const fechaCapActual = normalizeDate(data.fecha_capacitacion_eda || data.fecha_capacitacion_impresora || '');

        const plate = String(data.placa_agente || '').trim();
        const nameParts = splitName(data);
        const fullName = String((data.agente_nombre || (nameParts.nombres + ' ' + nameParts.apellidos))).trim();

        if (!nameParts.nombres || !nameParts.apellidos) {
            throw new Error('Datos de agente incompletos');
        }

        if (codeInput) codeInput.value = codigoEda;
        if (fechaHidden) fechaHidden.value = fechaAsignacion;
        if (fechaShown) fechaShown.value = fechaAsignacion;
        if (fechaCapInvHidden) fechaCapInvHidden.value = fechaAsignacion;

        if (placaInput) placaInput.value = plate;
        if (nombresInput) nombresInput.value = nameParts.nombres;
        if (apellidosInput) apellidosInput.value = nameParts.apellidos;
        if (cedulaInput) cedulaInput.value = String(data.cedula_agente || '').trim();
        if (celularInput) celularInput.value = String(data.celular_agente || '').trim();

        if (modeloEda) modeloEda.value = String(data.modelo_equipo || '').trim();
        if (serialEda) serialEda.value = String(data.numero_serie || '').trim();
        if (simEda) simEda.value = String(data.numero_simcard || '').trim();
        if (codigoImp) codigoImp.value = codigoImpresora;
        if (modeloImp) modeloImp.value = String(data.modelo_impresora_asociada || '').trim();
        if (serialImp) serialImp.value = String(data.numero_serie_impresora_asociada || '').trim();

        if (resCodigoEda) resCodigoEda.textContent = codigoEda;
        if (resEstadoEda) resEstadoEda.textContent = estadoEda;
        if (resCodigoImp) resCodigoImp.textContent = codigoImpresora;
        if (resEstadoImp) resEstadoImp.textContent = estadoImpresora;
        if (resPlaca) resPlaca.textContent = plate;
        if (resNombre) resNombre.textContent = fullName;
        if (resCedula) resCedula.textContent = String(data.cedula_agente || '').trim();
        if (resTelefono) resTelefono.textContent = String(data.celular_agente || '').trim();
        if (resFecha) resFecha.textContent = fechaAsignacion;
        if (resFechaCapActual) resFechaCapActual.textContent = fechaCapActual || 'Sin fecha';

        if (resumen) resumen.style.display = 'block';

        if (consultedInput) consultedInput.value = '1';
        inventoryValidated = true;
        updateSubmitAvailability();
    }

    async function consultarEquipo() {
        const code = String(codeInput ? codeInput.value : '').trim();
        if (!code) {
            setLookupMessage('Ingresa cÃ³digo EDA', 'error');
            clearConsultedData();
            return;
        }

        clearConsultedData();
        setLookupMessage('Consultando inventario...', 'loading');

        try {
            const response = await fetch('?api=equipo_por_codigo&codigo_eda=' + encodeURIComponent(code), {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' },
            });
            const payload = await response.json();

            if (!response.ok || !payload || payload.ok !== true) {
                throw new Error((payload && payload.message) ? payload.message : 'Error en consulta');
            }
            if (!payload.found || !payload.data) {
                throw new Error('Equipo no encontrado');
            }

            fillConsultedData(payload.data);
            setLookupMessage('Equipo listo. Completa la hora.', 'success');
        } catch (error) {
            setLookupMessage(error instanceof Error ? error.message : 'Error en consulta', 'error');
            clearConsultedData();
        }
    }

    if (lookupBtn) {
        lookupBtn.addEventListener('click', consultarEquipo);
    }
    if (codeInput) {
        codeInput.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                consultarEquipo();
            }
        });
        codeInput.addEventListener('input', function () {
            clearConsultedData();
            setLookupMessage('', '');
        });
    }
    if (confirmCheck) {
        confirmCheck.addEventListener('change', function () {
            updateSubmitAvailability();
            const warning = document.getElementById('digital_confirm_warning');
            if (warning) warning.style.display = 'none';
        });
    }
    if (capToggle) {
        capToggle.addEventListener('change', function () {
            updateSubmitAvailability();
        });
    }

    const form = document.getElementById('digitalizacion_form');
    if (form) {
        form.addEventListener('submit', function (event) {
            const warning = document.getElementById('digital_confirm_warning');
            if (!confirmCheck || !confirmCheck.checked) {
                event.preventDefault();
                if (warning) {
                    warning.textContent = 'âš ï¸ Â¡OBLIGATORIO! Debes marcar la confirmaciÃ³n arriba antes de generar el acta.';
                    warning.style.display = 'block';
                    warning.style.padding = '1rem';
                    warning.style.fontSize = '1.1rem';
                    warning.style.fontWeight = 'bold';
                    warning.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                return;
            }

            const horaInput = document.getElementById('digital_hora_asignacion');
            if (!horaInput || horaInput.value === '00:00') {
                event.preventDefault();
                if (warning) {
                    warning.textContent = 'âš ï¸ Debes cambiar la hora de asignacion. No puede quedar en 00:00.';
                    warning.style.display = 'block';
                    warning.style.padding = '1rem';
                    warning.style.fontSize = '1.1rem';
                    warning.style.fontWeight = 'bold';
                    warning.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                return;
            }
        });
    }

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

    enableChecklistCellClick();

    const signatureTargets = {
        digital_firma_recibe: 'Firma de quien recibe',
        digital_firma_entrega: 'Firma de quien entrega',
    };

    const modal = document.getElementById('signature_modal');
    const modalCanvas = document.getElementById('signature_modal_canvas');
    const modalTitle = document.getElementById('signature_modal_title');
    const modalCloseBtn = document.getElementById('signature_modal_close');
    const modalClearBtn = document.getElementById('signature_modal_clear');
    const modalConfirmBtn = document.getElementById('signature_modal_confirm');
    const modalCtx = modalCanvas ? modalCanvas.getContext('2d') : null;
    let activeSignatureId = '';
    let drawing = false;
    let lastDrawPoint = null;
    let lastDrawTime = 0;
    const strokeMin = 2.6;
    const strokeMax = 6.4;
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

    function openSignatureModal(signatureId) {
        if (!modal || !modalCanvas || !modalCtx) return;
        activeSignatureId = signatureId;
        const hidden = document.getElementById(signatureId + '_data');
        modalTitle.textContent = signatureTargets[signatureId] || 'Firma';
        modalCtx.clearRect(0, 0, modalCanvas.width, modalCanvas.height);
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

    function modalPos(e) {
        const rect = modalCanvas.getBoundingClientRect();
        const touch = e.touches ? e.touches[0] : null;
        const clientX = touch ? touch.clientX : e.clientX;
        const clientY = touch ? touch.clientY : e.clientY;
        const scaleX = rect.width > 0 ? (modalCanvas.width / rect.width) : 1;
        const scaleY = rect.height > 0 ? (modalCanvas.height / rect.height) : 1;
        return {
            x: (clientX - rect.left) * scaleX,
            y: (clientY - rect.top) * scaleY,
        };
    }

    function startDraw(e) {
        if (!modalCtx) return;
        drawing = true;
        const p = modalPos(e);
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
        if (!modalCtx || !drawing) return;
        const p = modalPos(e);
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

    if (modalCanvas) {
        modalCanvas.addEventListener('mousedown', startDraw);
        modalCanvas.addEventListener('mousemove', moveDraw);
        window.addEventListener('mouseup', stopDraw);
        modalCanvas.addEventListener('touchstart', startDraw, { passive: false });
        modalCanvas.addEventListener('touchmove', moveDraw, { passive: false });
        modalCanvas.addEventListener('touchend', stopDraw);
    }

    if (modalCloseBtn) modalCloseBtn.addEventListener('click', closeSignatureModal);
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
            const dataUrl = modalCanvas.toDataURL('image/png');
            const hidden = document.getElementById(activeSignatureId + '_data');
            const miniCanvas = document.getElementById(activeSignatureId);
            if (hidden) hidden.value = dataUrl;
            if (miniCanvas) drawDataUrlOnCanvas(miniCanvas, dataUrl);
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
        const ctx = canvas.getContext('2d');
        if (!ctx) return;
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        hidden.value = '';
    });
})();
</script>
