<?php
$totalPdfs = count($actaResults ?? []);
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
    <h2>4. PDFs por Año y Mes</h2>

    <form class="search-form" method="get" action="">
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
                <input type="text" name="q" value="<?= htmlspecialchars((string)($actaSearchQuery ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="EDA, agente, cedula, placa, impresora o serial">
            </label>
        </div>
        <button type="submit" class="search-btn">Filtrar</button>
    </form>

    <p class="flash-success">Total PDFs encontrados: <?= (int)$totalPdfs ?></p>

    <?php if ($totalPdfs === 0): ?>
        <p class="flash-error">No hay actas PDF para los filtros seleccionados.</p>
    <?php endif; ?>

    <?php foreach (($actaYears ?? []) as $year): ?>
        <?php $items = (array)($groupedActaResults[$year] ?? []); ?>
        <?php if (count($items) === 0) continue; ?>
        <h3>Año <?= htmlspecialchars((string)$year, ENT_QUOTES, 'UTF-8') ?> (<?= count($items) ?>)</h3>
        <div class="table-wrap">
            <table class="basic-table">
                <thead>
                    <tr>
                        <th>Codigo EDA</th>
                        <th>Agente</th>
                        <th>Cedula</th>
                        <th>Estado</th>
                        <th>PDF</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $acta): ?>
                        <?php $pdfPath = (string)($acta['pdf'] ?? ''); ?>
                        <tr>
                            <td><?= htmlspecialchars((string)($acta['codigo_eda'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($acta['agente'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($acta['cedula'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($acta['estado'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if ($pdfPath !== ''): ?>
                                    <a href="<?= htmlspecialchars($pdfPath, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">Abrir PDF</a>
                                <?php else: ?>
                                    <span>No disponible</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endforeach; ?>
</section>
