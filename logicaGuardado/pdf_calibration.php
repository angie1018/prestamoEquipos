<?php

declare(strict_types=1);

require_once __DIR__ . '/pdf_bootstrap.php';

use PrestamoEquipos\PdfTemplateEditor;
use function PrestamoEquipos\loadPdfLibraries;

if (!loadPdfLibraries()) {
    http_response_code(500);
    echo 'No se encontraron librerias en vendor/. Ejecuta composer install primero.';
    exit;
}

$config = require __DIR__ . '/pdf_coordinates.php';
$templatePath = $config['template'];
$outputPath = __DIR__ . '/../format/CALIBRACION_PRESTAMO_DEVOLUCION.pdf';

if (!file_exists($templatePath)) {
    http_response_code(404);
    echo 'No se encontro la plantilla PDF en: ' . $templatePath;
    exit;
}

$editor = new PdfTemplateEditor();
$editor->importTemplate($templatePath);

// Rejilla simple cada 10 unidades (mm) para ubicar campos.
$editor->setDrawColor(150, 170, 190);
$editor->setLineWidth(0.1);

for ($x = 10; $x <= 200; $x += 10) {
    $editor->drawLine((float)$x, 0.0, (float)$x, 297.0);
}

for ($y = 10; $y <= 280; $y += 10) {
    $editor->drawLine(0.0, (float)$y, 210.0, (float)$y);
}

$editor->setTextColor(35, 80, 120);
for ($x = 10; $x <= 200; $x += 10) {
    $editor->writeText((float)$x, 2.0, (string)$x);
}

for ($y = 10; $y <= 280; $y += 10) {
    $editor->writeText(2.0, (float)$y, (string)$y);
}

$editor->output($outputPath);

echo 'PDF de calibracion generado en: ' . $outputPath;
