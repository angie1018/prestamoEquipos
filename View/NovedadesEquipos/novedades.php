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
?>

<section class="card">
    <h2>3. Novedades</h2>

    <form class="search-form" method="get" action="">
        <input type="hidden" name="view" value="novedades">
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

    <?php if (isset($_GET['ok']) && ($_GET['ok'] === '1') && !empty($_GET['file'])): ?>
        <p class="flash-success">
            Novedad registrada correctamente en:
            <a class="pdf-link" href="format/output/<?= htmlspecialchars((string)$_GET['file'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">
                <img src="assets/img/GCA.png" alt="" class="pdf-link-icon" aria-hidden="true">
                <?= htmlspecialchars((string)$_GET['file'], ENT_QUOTES, 'UTF-8') ?>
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
                    <optgroup label="Año <?= htmlspecialchars((string)$year, ENT_QUOTES, 'UTF-8') ?>">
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
                            <button type="button" class="secondary-btn" data-clear="novedad_firma_<?= (int)$idx ?>">Limpiar</button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <button type="button" class="secondary-btn" id="add_novedad_btn">+ Agregar fila de novedad</button>
        <button type="submit">Guardar novedad</button>
    </form>
</section>

<script>
(function () {
    function initSignature(canvasId) {
        const canvas = document.getElementById(canvasId);
        const hidden = document.getElementById(canvasId + '_data');
        if (!canvas || !hidden) return;

        const ctx = canvas.getContext('2d');
        let drawing = false;

        function pos(e) {
            const rect = canvas.getBoundingClientRect();
            const touch = e.touches ? e.touches[0] : null;
            const clientX = touch ? touch.clientX : e.clientX;
            const clientY = touch ? touch.clientY : e.clientY;
            return { x: clientX - rect.left, y: clientY - rect.top };
        }

        function start(e) {
            drawing = true;
            const p = pos(e);
            ctx.beginPath();
            ctx.moveTo(p.x, p.y);
            e.preventDefault();
        }

        function move(e) {
            if (!drawing) return;
            const p = pos(e);
            ctx.lineWidth = 2;
            ctx.lineCap = 'round';
            ctx.strokeStyle = '#1c2430';
            ctx.lineTo(p.x, p.y);
            ctx.stroke();
            hidden.value = canvas.toDataURL('image/png');
            e.preventDefault();
        }

        function stop() {
            if (!drawing) return;
            drawing = false;
            hidden.value = canvas.toDataURL('image/png');
        }

        canvas.addEventListener('mousedown', start);
        canvas.addEventListener('mousemove', move);
        window.addEventListener('mouseup', stop);

        canvas.addEventListener('touchstart', start, { passive: false });
        canvas.addEventListener('touchmove', move, { passive: false });
        canvas.addEventListener('touchend', stop);

        const clearBtn = document.querySelector('[data-clear="' + canvasId + '"]');
        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                hidden.value = '';
            });
        }
    }

    function createNovedadRow(index) {
        const wrap = document.createElement('div');
        wrap.className = 'novedad-item';
        wrap.setAttribute('data-novedad-index', String(index));
        wrap.innerHTML = ''
            + '<div class="form-grid cols-1">'
            + '  <label>Novedad'
            + '    <input type="text" name="novedades[' + index + '][detalle]" placeholder="Ej: Bateria con desgaste">'
            + '  </label>'
            + '</div>'
            + '<div class="novedad-signature-row">'
            + '  <div class="novedad-signature-box">'
            + '    <p>Firma del asignado</p>'
            + '    <canvas id="novedad_firma_' + index + '" class="signature-canvas signature-canvas-sm" width="280" height="86"></canvas>'
            + '    <input type="hidden" name="novedades[' + index + '][firma]" id="novedad_firma_' + index + '_data" value="">'
            + '    <button type="button" class="secondary-btn" data-clear="novedad_firma_' + index + '">Limpiar</button>'
            + '  </div>'
            + '</div>';
        return wrap;
    }

    initSignature('novedad_firma_0');

    const novedadesContainer = document.getElementById('novedades_container');
    const addBtn = document.getElementById('add_novedad_btn');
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
            if (addBtn) addBtn.disabled = false;
            return;
        }
        limitMsg.style.display = 'block';
        limitMsg.textContent = 'Filas disponibles para novedades: ' + remaining + ' de ' + MAX_NOVEDADES;
        limitMsg.className = remaining === 0 ? 'flash-error' : 'flash-success';
        if (addBtn) addBtn.disabled = remaining === 0;
    }

    if (novedadesContainer && addBtn && form) {
        let nextIndex = novedadesContainer.querySelectorAll('.novedad-item').length;
        addBtn.addEventListener('click', function () {
            if (getRemainingSlots() <= 0) {
                alert('Esta acta ya tiene 5 novedades. No puedes agregar mas.');
                return;
            }
            const row = createNovedadRow(nextIndex);
            novedadesContainer.appendChild(row);
            initSignature('novedad_firma_' + nextIndex);
            nextIndex += 1;
        });

        form.addEventListener('submit', function (e) {
            const detalleInputs = Array.from(form.querySelectorAll('input[name*="[detalle]"]'));
            const filledNow = detalleInputs.filter(function (input) {
                return String(input.value || '').trim() !== '';
            }).length;
            if (filledNow === 0) {
                e.preventDefault();
                alert('Debes diligenciar al menos una novedad.');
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
