<?php

declare(strict_types=1);

require_once __DIR__ . '/pdf_bootstrap.php';

use PrestamoEquipos\PdfTemplateEditor;
use function PrestamoEquipos\loadPdfLibraries;

if (!loadPdfLibraries()) {
    fwrite(STDERR, "No se encontraron librerias en vendor/. Ejecuta composer install.\n");
    exit(1);
}

$path = $argv[1] ?? '';
if ($path === '') {
    fwrite(STDERR, "Uso: php logicaGuardado/pdf_probe_field.php prestamo.fecha\n");
    exit(1);
}

$coords = require __DIR__ . '/pdf_coordinates.php';
$template = $coords['template'];
$page = (int)($coords['page'] ?? 1);
$offsetX = (float)($coords['offset']['x'] ?? 0.0);
$offsetY = (float)($coords['offset']['y'] ?? 0.0);
$markOffsetX = (float)($coords['offset']['mark_x'] ?? 0.0);
$markOffsetY = (float)($coords['offset']['mark_y'] ?? 0.0);

$node = $coords;
foreach (explode('.', $path) as $segment) {
    if (!is_array($node) || !array_key_exists($segment, $node)) {
        fwrite(STDERR, "Ruta no encontrada: {$path}\n");
        exit(1);
    }
    $node = $node[$segment];
}

if (!is_array($node) || !isset($node['x'], $node['y'])) {
    fwrite(STDERR, "La ruta no apunta a un campo con x/y: {$path}\n");
    exit(1);
}

$x = (float)$node['x'] + $offsetX;
$y = (float)$node['y'] + $offsetY;

// Checks B/M usan offset propio para quedar centrados.
$tokens = explode('.', $path);
$last = end($tokens);
if ($last === 'b' || $last === 'm') {
    $x += $markOffsetX;
    $y += $markOffsetY;
}

$editor = new PdfTemplateEditor();
$editor->importTemplate($template, $page);
$editor->setDrawColor(220, 30, 30);
$editor->setLineWidth(0.3);
$editor->drawLine($x - 3, $y, $x + 3, $y);
$editor->drawLine($x, $y - 3, $x, $y + 3);
$editor->setTextColor(200, 20, 20);
$editor->writeText($x + 2, $y - 2, $path . " ({$x},{$y})");

$outDir = __DIR__ . '/../format/output';
if (!is_dir($outDir)) {
    mkdir($outDir, 0777, true);
}
$safePath = str_replace(['.', '/'], '_', $path);
$out = $outDir . '/probe_' . $safePath . '_' . date('Ymd_His') . '.pdf';
$editor->output($out);

echo $out . PHP_EOL;
