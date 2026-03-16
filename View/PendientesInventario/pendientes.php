<section class="card">
    <h2>5. Pendientes de actualización en inventario</h2>

    <?php if (empty($pendientesItems)): ?>
        <div class="pendientes-empty">
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                <path d="M12 21a9 9 0 1 1 0-18 9 9 0 0 1 0 18z"/>
                <path d="M9 12l2 2 4-4"/>
            </svg>
            <p>Todo al día — no hay equipos pendientes de actualización en inventarioGCA2.</p>
        </div>
    <?php else: ?>
        <p class="pendientes-desc">
            Los siguientes equipos ya fueron asignados y tienen PDF generado en este proyecto, pero aún aparecen como <strong>disponibles</strong> en inventarioGCA2.
            Actualízalos en el inventario para que no generen conflictos.
        </p>

        <div class="pendientes-count-bar">
            <span class="pendientes-count-badge"><?= count($pendientesItems) ?> equipo<?= count($pendientesItems) !== 1 ? 's' : '' ?> pendiente<?= count($pendientesItems) !== 1 ? 's' : '' ?></span>
        </div>

        <table class="basic-table pendientes-table">
                <thead>
                    <tr>
                        <th>Cod. EDA</th>
                        <th>Serial EDA</th>
                        <th>Modelo equipo</th>
                        <th>Placa</th>
                        <th>Agente</th>
                        <th>Cédula</th>
                        <th>Cód. impresora</th>
                        <th>Serial imp</th>
                        <th>Modelo imp</th>
                        <th>Fecha asignación</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pendientesItems as $item): ?>
                        <tr>
                            <td><?= htmlspecialchars((string)($item['codigo_eda'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($item['numero_serie'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($item['modelo_equipo'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($item['placa'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($item['agente'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($item['cedula'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($item['codigo_impresora'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($item['numero_serie_impresora'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($item['modelo_impresora'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(
                                strlen((string)($item['created_at'] ?? '')) >= 10
                                    ? substr((string)$item['created_at'], 0, 10)
                                    : (string)($item['created_at'] ?? '—'),
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
        </table>
    <?php endif; ?>
</section>
