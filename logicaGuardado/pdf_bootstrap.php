<?php

declare(strict_types=1);

namespace PrestamoEquipos;

function loadPdfLibraries(): bool
{
    $autoloadPath = dirname(__DIR__) . '/vendor/autoload.php';

    if (!file_exists($autoloadPath)) {
        return false;
    }

    require_once $autoloadPath;
    return true;
}

