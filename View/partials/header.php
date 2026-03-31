<header class="site-header">
    <div class="container header-content">
        <div class="site-brand">
            <img src="assets/img/GCA.png" alt="Logo GCA" class="site-logo">
            <h2 class="site-title">PRÉSTAMO Y DEVOLUCIÓN DE ELEMENTOS</h2>
        </div>
        <nav class="site-nav">
            <?php
            $activeView = (string)($viewKey ?? 'asignacion');
            $navItems = [
                'asignacion'  => 'Asignación',
                'digitalizacion' => 'Digitalización',
                'nueva_imp_pst' => 'Nueva imp (PST)',
                'copias'      => 'Copias',
                'capacitacion' => 'Capacitación',
                'devolucion'  => 'Devolución',
                'novedades'   => 'Novedades',
                'pdfs'        => 'PDFs',
                'pendientes'  => 'Pendientes',
            ];
            foreach ($navItems as $view => $label):
                if ($view === 'pendientes') {
                    $label .= ' (' . (int)($pendingNavbarCount ?? 0) . ')';
                }
                $isActive = ($activeView === $view);
            ?>
                <a
                    href="?view=<?= htmlspecialchars($view, ENT_QUOTES, 'UTF-8') ?>"
                    class="site-nav-link<?= $isActive ? ' is-active' : '' ?>"
                    <?= $isActive ? 'aria-current="page"' : '' ?>
                >
                    <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>
</header>
