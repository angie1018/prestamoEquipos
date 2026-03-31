    <?php
    // Buscar si hay actas de capacitación automática
    $hasAutoCapItems = false;
    foreach (($actaYears ?? []) as $year) {
        $items = (array)($groupedActaResults[$year] ?? []);
        $autoCapItems = array_filter($items, function($acta) {
            // Solo capacitaciones automáticas: tipo_fecha_documento = 'capacitacion', no manual, y el PDF está en carpeta cuyo nombre es igual al código EDA
            if (($acta['tipo_fecha_documento'] ?? '') !== 'capacitacion') return false;
            if (!empty($acta['es_capacitacion_manual'])) return false;
            $pdf = (string)($acta['pdf'] ?? '');
            $codigoEda = (string)($acta['codigo_eda'] ?? '');
            // Debe tener código EDA y el path debe contener /capacitacion/{codigo_eda}/
            return $codigoEda !== '' && strpos($pdf, "/capacitacion/{$codigoEda}/") !== false;
        });
        if (count($autoCapItems) > 0) { $hasAutoCapItems = true; break; }
    }
    ?>



<section class="card modern-card pdfs-section">
    <div class="pdfs-header">
        <h2 class="section-title"><span style="color:#0a6a95;">Gestión de Actas y PDFs</span></h2>
        <p class="section-desc">Visualiza, filtra y descarga actas de préstamo, devolución y capacitación. Usa los filtros para encontrar rápidamente el documento que necesitas.</p>
    </div>
    <form class="search-form modern-form" method="get" action="">
        <input type="hidden" name="view" value="pdfs">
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
                <span class="search-label">Buscar</span>
                <input type="text" name="q" value="<?= htmlspecialchars((string)($actaSearchQuery ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="EDA, agente, cédula, placa, impresora o serial">
            </label>
        </div>
        <button type="submit" class="btn btn-primary search-btn">
            <span>Filtrar</span>
            <span class="search-btn-icon" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false" aria-hidden="true">
                    <path d="m3 16 4 4 4-4"/>
                    <path d="M7 20V4"/>
                    <path d="M11 4h4"/>
                    <path d="M11 8h7"/>
                    <path d="M11 12h10"/>
                </svg>
            </span>
        </button>
    </form>


    <?php
        // Calcular el total de PDFs encontrados en todas las categorías
        $totalPdfs = 0;
        foreach (($actaYears ?? []) as $year) {
            $items = (array)($groupedActaResults[$year] ?? []);
            foreach ($items as $acta) {
                if (!empty($acta['pdf'])) {
                    $totalPdfs++;
                }
            }
        }
    ?>
    <div class="pdfs-summary-row">
        <div class="pdfs-summary-box">
            <span class="pdfs-summary-label">Total de PDFs encontrados:</span>
            <span class="pdfs-summary-value"><?= (int)$totalPdfs ?></span>
        </div>
        <?php if ($totalPdfs === 0): ?>
            <span class="flash-error" style="margin:0;">No hay actas PDF para los filtros seleccionados.</span>
        <?php endif; ?>
    </div>

    <hr class="pdfs-divider">

    <!-- ORDEN CORRECTO: PRÉSTAMO, AUTOMÁTICA, MANUAL -->

    <?php /* 1. Actas de Préstamo y Devolución */ ?>
    <h3 class="pdfs-group-title"><span>Actas de Préstamo y Devolución</span></h3>
    <?php
        $regularItemsTotal = 0;
        foreach (($actaYears ?? []) as $year) {
            $items = (array)($groupedActaResults[$year] ?? []);
            $regularItemsTotal += count(array_filter($items, function($acta) {
                return ($acta['tipo_fecha_documento'] ?? '') === 'asignacion';
            }));
        }
    ?>
    <?php if ($regularItemsTotal === 0): ?>
        <div class="pdfs-no-results">No hay PDFs de préstamo y devolución encontrados.</div>
    <?php else: ?>
        <?php $regularTableIndex = 0; ?>
        <?php foreach (($actaYears ?? []) as $year): ?>
            <?php $items = (array)($groupedActaResults[$year] ?? []); ?>
            <?php $regularItems = array_filter($items, function($acta) {
                return ($acta['tipo_fecha_documento'] ?? '') === 'asignacion';
            }); ?>
            <?php if (count($regularItems) === 0) continue; ?>
            <?php $regularCount = 0; foreach ($regularItems as $acta) { if (!empty($acta['pdf'])) $regularCount++; } ?>
            <div class="pdfs-year-header">
                <span class="pdfs-year-label">Año <?= htmlspecialchars((string)$year, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="pdfs-year-count">(<?= $regularCount ?>)</span>
            </div>
            <div class="table-wrap pdfs-table-wrap">
                <table class="basic-table pdfs-table modern-table" data-pagination-table="regular_<?= $regularTableIndex ?>">
                    <thead>
                        <tr>
                            <th>Código EDA</th>
                            <th>Agente</th>
                            <th>Cédula</th>
                            <th>Tipo</th>
                            <th>PDF</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                            foreach ($regularItems as $acta):
                                $pdfPath = (string)($acta['pdf'] ?? '');
                                $tipo = 'GCA'; // Puedes ajustar si hay más tipos
                        ?>
                            <tr>
                                <td><?= htmlspecialchars((string)($acta['codigo_eda'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string)($acta['agente'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string)($acta['cedula'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= $tipo ?></td>
                                <td>
                                    <?php if ($pdfPath !== ''): ?>
                                        <a class="pdf-link btn btn-secondary" href="<?= htmlspecialchars($pdfPath, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">
                                            <img src="assets/img/GCA.png" alt="PDF" class="pdf-link-icon" aria-hidden="true" style="width:18px;vertical-align:middle;margin-right:4px;">
                                            <span>Abrir PDF</span>
                                        </a>
                                    <?php else: ?>
                                        <span>No disponible</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="pagination-controls" data-pagination-group="regular_<?= $regularTableIndex ?>"></div>
            </div>
            <?php $regularTableIndex++; ?>
        <?php endforeach; ?>
    <?php endif; ?>



    <?php /* 2. Actas de Capacitación Automática */ ?>
    <h3 class="pdfs-group-title"><span>Actas de Capacitación Automática</span></h3>
    <?php
        // Agrupar por código EDA
        $autoCapPorEda = [];
        foreach (($actaYears ?? []) as $year) {
            $items = (array)($groupedActaResults[$year] ?? []);
            foreach ($items as $acta) {
                if (($acta['tipo_fecha_documento'] ?? '') === 'capacitacion' && (empty($acta['es_capacitacion_manual']) || !$acta['es_capacitacion_manual'])) {
                    $codigoEda = (string)($acta['codigo_eda'] ?? '');
                    if ($codigoEda !== '') {
                        if (!isset($autoCapPorEda[$codigoEda])) $autoCapPorEda[$codigoEda] = [];
                        $autoCapPorEda[$codigoEda][] = $acta;
                    }
                }
            }
        }
    ?>
    <?php if (empty($autoCapPorEda)): ?>
        <div class="pdfs-no-results">No hay PDFs de capacitación automática encontrados.</div>
    <?php else: ?>
        <div class="pdfs-folder-list">
            <?php foreach ($autoCapPorEda as $codigoEda => $actas): ?>
                <button class="pdfs-folder-btn" data-modal-folder="auto-<?= htmlspecialchars($codigoEda, ENT_QUOTES, 'UTF-8') ?>">
                    <span class="pdfs-folder-icon">📁</span>
                    <span class="pdfs-folder-label">Comparendera <?= htmlspecialchars($codigoEda, ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="pdfs-folder-count"><?= count($actas) ?> PDFs</span>
                </button>
                <div class="pdfs-modal" id="modal-auto-<?= htmlspecialchars($codigoEda, ENT_QUOTES, 'UTF-8') ?>" style="display:none;">
                    <div class="pdfs-modal-backdrop" data-modal-close></div>
                    <div class="pdfs-modal-content">
                        <button class="pdfs-modal-close" data-modal-close>&times;</button>
                        <h4>PDFs de Comparendera <?= htmlspecialchars($codigoEda, ENT_QUOTES, 'UTF-8') ?></h4>
                        <table class="basic-table pdfs-table modern-table">
                            <thead>
                                <tr>
                                    <th>Agente</th>
                                    <th>Cédula</th>
                                    <th>Placa</th>
                                    <th>Estado</th>
                                    <th>Tipo</th>
                                    <th>PDF</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($actas as $acta):
                                    $pdfPath = (string)($acta['pdf'] ?? '');
                                    $tipo = '';
                                    if ($pdfPath) {
                                        if (stripos($pdfPath, 'pst') !== false) {
                                            $tipo = 'PST';
                                        } elseif (stripos($pdfPath, 'gca') !== false) {
                                            $tipo = 'GCA';
                                        } else {
                                            $tipo = 'GCA/PST';
                                        }
                                    }
                                ?>
                                <tr>
                                    <td><?= htmlspecialchars((string)($acta['agente'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string)($acta['cedula'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string)($acta['placa'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string)($acta['estado'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= $tipo ?></td>
                                    <td>
                                        <?php if ($pdfPath !== ''): ?>
                                            <a class="pdf-link btn btn-secondary" href="<?= htmlspecialchars($pdfPath, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">
                                                <img src="assets/img/GCA.png" alt="PDF" class="pdf-link-icon" aria-hidden="true" style="width:18px;vertical-align:middle;margin-right:4px;">
                                                <span>Abrir PDF</span>
                                            </a>
                                        <?php else: ?>
                                            <span>No disponible</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>



    <?php /* 3. Actas de Capacitación Manual */ ?>
    <h3 class="pdfs-group-title"><span>Actas de Capacitación Manual</span></h3>
    <?php
        // Agrupar por cédula de agente
        $manualPorCedula = [];
        foreach (($actaYears ?? []) as $year) {
            $items = (array)($groupedActaResults[$year] ?? []);
            foreach ($items as $acta) {
                if (($acta['es_capacitacion_manual'] ?? false)) {
                    $cedula = (string)($acta['cedula'] ?? '');
                    if ($cedula !== '') {
                        if (!isset($manualPorCedula[$cedula])) $manualPorCedula[$cedula] = [];
                        $manualPorCedula[$cedula][] = $acta;
                    }
                }
            }
        }
    ?>
    <?php if (empty($manualPorCedula)): ?>
        <div class="pdfs-no-results">No hay PDFs de capacitación manual encontrados.</div>
    <?php else: ?>
        <div class="pdfs-folder-list">
            <?php foreach ($manualPorCedula as $cedula => $actas): ?>
                <button class="pdfs-folder-btn" data-modal-folder="manual-<?= htmlspecialchars($cedula, ENT_QUOTES, 'UTF-8') ?>">
                    <span class="pdfs-folder-icon">👤</span>
                    <span class="pdfs-folder-label">Agente <?= htmlspecialchars($cedula, ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="pdfs-folder-count"><?= count($actas) ?> PDFs</span>
                </button>
                <div class="pdfs-modal" id="modal-manual-<?= htmlspecialchars($cedula, ENT_QUOTES, 'UTF-8') ?>" style="display:none;">
                    <div class="pdfs-modal-backdrop" data-modal-close></div>
                    <div class="pdfs-modal-content">
                        <button class="pdfs-modal-close" data-modal-close>&times;</button>
                        <h4>PDFs de Agente <?= htmlspecialchars($cedula, ENT_QUOTES, 'UTF-8') ?></h4>
                        <table class="basic-table pdfs-table modern-table">
                            <thead>
                                <tr>
                                    <th>Agente</th>
                                    <th>Cédula</th>
                                    <th>Placa</th>
                                    <th>Estado</th>
                                    <th>Tipo</th>
                                    <th>PDF</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($actas as $acta):
                                    $pdfPath = (string)($acta['pdf'] ?? '');
                                    $tipo = '';
                                    if ($pdfPath) {
                                        if (stripos($pdfPath, 'pst') !== false) {
                                            $tipo = 'PST';
                                        } elseif (stripos($pdfPath, 'gca') !== false) {
                                            $tipo = 'GCA';
                                        } else {
                                            $tipo = 'GCA/PST';
                                        }
                                    }
                                ?>
                                <tr>
                                    <td><?= htmlspecialchars((string)($acta['agente'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string)($acta['cedula'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string)($acta['placa'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string)($acta['estado'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= $tipo ?></td>
                                    <td>
                                        <?php if ($pdfPath !== ''): ?>
                                            <a class="pdf-link btn btn-secondary" href="<?= htmlspecialchars($pdfPath, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">
                                                <img src="assets/img/GCA.png" alt="PDF" class="pdf-link-icon" aria-hidden="true" style="width:18px;vertical-align:middle;margin-right:4px;">
                                                <span>Abrir PDF</span>
                                            </a>
                                        <?php else: ?>
                                            <span>No disponible</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<style>
.pdfs-folder-list {
    display: flex;
    flex-wrap: wrap;
    gap: 1rem;
    margin-bottom: 2rem;
}
.pdfs-folder-btn {
    display: flex;
    align-items: center;
    gap: 0.7rem;
    background: #f7fafc;
    border: 1px solid #d9e1ea;
    border-radius: 10px;
    padding: 0.7rem 1.2rem;
    font-size: 1.08rem;
    font-weight: 600;
    color: #0a6a95;
    cursor: pointer;
    transition: box-shadow 0.2s, border 0.2s;
    box-shadow: 0 1px 4px rgba(10,106,149,0.06);
}
.pdfs-folder-btn:hover {
    background: #eaf3fb;
    border-color: #0a6a95;
    color: #085474;
}
.pdfs-folder-icon {
    font-size: 1.5rem;
}
.pdfs-folder-label {
    font-size: 1.08rem;
    font-weight: 600;
}
.pdfs-folder-count {
    font-size: 0.98rem;
    color: #66758a;
    margin-left: 0.5rem;
}
.pdfs-modal {
    position: fixed;
    z-index: 10000;
    left: 0; top: 0; width: 100vw; height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
}
.pdfs-modal-backdrop {
    position: absolute;
    left: 0; top: 0; width: 100vw; height: 100vh;
    background: rgba(44, 62, 80, 0.25);
    z-index: 1;
}
.pdfs-modal-content {
    position: relative;
    z-index: 2;
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 4px 32px rgba(10,106,149,0.13);
    padding: 2rem 1.5rem 1.5rem 1.5rem;
    min-width: 320px;
    max-width: 95vw;
    max-height: 90vh;
    overflow-y: auto;
}
.pdfs-modal-close {
    position: absolute;
    top: 0.7rem;
    right: 1.1rem;
    background: none;
    border: none;
    font-size: 2rem;
    color: #0a6a95;
    cursor: pointer;
    z-index: 3;
}
</style>
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.pdfs-folder-btn').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            var modalId = 'modal-' + btn.getAttribute('data-modal-folder');
            var modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'flex';
                document.body.classList.add('modal-open');
            }
        });
    });
    document.querySelectorAll('.pdfs-modal-close, .pdfs-modal-backdrop').forEach(function(el) {
        el.addEventListener('click', function() {
            var modal = el.closest('.pdfs-modal');
            if (modal) {
                modal.style.display = 'none';
                document.body.classList.remove('modal-open');
            }
        });
    });
});
</script>
<?php
// $totalPdfs ya está definido antes del card para evitar warnings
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
<script>
(function () {
    const itemsPerPage = 10;
    const paginationState = {};

    function initPagination() {
        const tables = document.querySelectorAll('[data-pagination-table]');
        tables.forEach(function (table) {
            const groupId = table.getAttribute('data-pagination-table');
            const tbody = table.querySelector('tbody');
            const rows = Array.from(tbody.querySelectorAll('tr'));

            if (rows.length <= itemsPerPage) return;

            const controlsDiv = document.querySelector('[data-pagination-group="' + groupId + '"]');
            if (!controlsDiv) return;

            paginationState[groupId] = {
                currentPage: 1,
                totalPages: Math.ceil(rows.length / itemsPerPage),
                rows: rows,
                table: table,
                controlsDiv: controlsDiv
            };

            renderPagination(groupId);
            showPage(groupId, 1);
        });
    }

    function renderPagination(groupId) {
        const state = paginationState[groupId];
        if (!state) return;

        const { totalPages, controlsDiv, currentPage } = state;
        controlsDiv.innerHTML = '';

        const container = document.createElement('div');
        container.style.cssText = 'display: flex; align-items: center; justify-content: center; gap: 0.5rem; margin-top: 1rem; flex-wrap: wrap;';

        const prevBtn = document.createElement('button');
        prevBtn.type = 'button';
        prevBtn.className = 'secondary-btn';
        prevBtn.textContent = '← Anterior';
        prevBtn.disabled = currentPage === 1;
        prevBtn.addEventListener('click', function () {
            if (currentPage > 1) showPage(groupId, currentPage - 1);
        });
        container.appendChild(prevBtn);

        const pageInfo = document.createElement('span');
        pageInfo.style.cssText = 'font-weight: 600; color: #123a58; min-width: 120px; text-align: center;';
        pageInfo.textContent = 'Página ' + currentPage + ' de ' + totalPages;
        container.appendChild(pageInfo);

        const nextBtn = document.createElement('button');
        nextBtn.type = 'button';
        nextBtn.className = 'secondary-btn';
        nextBtn.textContent = 'Siguiente →';
        nextBtn.disabled = currentPage === totalPages;
        nextBtn.addEventListener('click', function () {
            if (currentPage < totalPages) showPage(groupId, currentPage + 1);
        });
        container.appendChild(nextBtn);

        controlsDiv.appendChild(container);
    }

    function showPage(groupId, pageNum) {
        const state = paginationState[groupId];
        if (!state) return;

        state.currentPage = pageNum;
        const { rows, table } = state;
        const start = (pageNum - 1) * itemsPerPage;
        const end = start + itemsPerPage;

        const tbody = table.querySelector('tbody');
        Array.from(tbody.querySelectorAll('tr')).forEach(function (row) {
            row.style.display = 'none';
        });

        rows.slice(start, end).forEach(function (row) {
            row.style.display = '';
        });

        renderPagination(groupId);
    }

    initPagination();
})();
</script>
