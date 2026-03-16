<?php

declare(strict_types=1);

namespace PrestamoEquipos;

use RuntimeException;

class PdfFormService
{
    private array $coords;
    private array $capCoords;
    private float $offsetX = 0.0;
    private float $offsetY = 0.0;
    private float $markOffsetX = 0.0;
    private float $markOffsetY = 0.0;

    public function __construct()
    {
        $this->coords = require __DIR__ . '/pdf_coordinates.php';
        $this->capCoords = require __DIR__ . '/pdf_capacitacion_coordinates.php';
        if (isset($this->coords['offset']['x'])) {
            $this->offsetX = (float)$this->coords['offset']['x'];
        }
        if (isset($this->coords['offset']['y'])) {
            $this->offsetY = (float)$this->coords['offset']['y'];
        }
        if (isset($this->coords['offset']['mark_x'])) {
            $this->markOffsetX = (float)$this->coords['offset']['mark_x'];
        }
        if (isset($this->coords['offset']['mark_y'])) {
            $this->markOffsetY = (float)$this->coords['offset']['mark_y'];
        }
    }

    public function generatePrestamo(array $post, ?string $outputPath = null): string
    {
        $template = $this->coords['template'];
        $output = $outputPath ?? $this->buildOutputPath('prestamo');

        $editor = new PdfTemplateEditor();
        $editor->importTemplate($template, (int)$this->coords['page']);

        $prestamo = $post['prestamo'] ?? [];
        if (empty($prestamo['fecha'])) {
            $prestamo['fecha'] = date('Y-m-d');
        }
        if (empty($prestamo['hora'])) {
            $prestamo['hora'] = date('H:i');
        }
        $impresora = $post['impresora'] ?? [];
        $checkDispositivo = $post['check_dispositivo'] ?? [];
        $checkImpresora = $post['check_impresora'] ?? [];
        $firmas = $post['firmas'] ?? [];

        foreach ($this->coords['prestamo'] as $field => $xy) {
            if (!is_array($xy) || !isset($xy['x'], $xy['y'])) {
                continue;
            }

            if (array_key_exists($field, $prestamo)) {
                [$x, $y] = $this->shiftPoint((float)$xy['x'], (float)$xy['y']);
                if ($field === 'observaciones') {
                    $this->writeObservacionesLikePrestamo($editor, $x, $y, $this->normalizeText((string)$prestamo[$field]));
                } else {
                    $text = $this->fitText((string)$prestamo[$field], $this->maxLenPrestamo($field));
                    $editor->writeText($x, $y, $text);
                }
            }
        }

        if (isset($this->coords['prestamo']['codigo_eda_control']['x'], $this->coords['prestamo']['codigo_eda_control']['y'])) {
            $xy = $this->coords['prestamo']['codigo_eda_control'];
            [$x, $y] = $this->shiftPoint((float)$xy['x'], (float)$xy['y']);
            $editor->writeText(
                $x,
                $y,
                $this->fitText((string)($prestamo['codigo_eda'] ?? ''), 18)
            );
        }

        foreach ($this->coords['prestamo']['impresora'] as $field => $xy) {
            if ($field === 'check') {
                continue;
            }
            if (isset($impresora[$field])) {
                $value = (string)$impresora[$field];
                if ($field === 'modelo') {
                    $codigoImpresora = trim((string)($impresora['codigo_impresora'] ?? ''));
                    if ($codigoImpresora !== '') {
                        $value .= '  (' . $codigoImpresora . ')';
                    }
                }
                [$x, $y] = $this->shiftPoint((float)$xy['x'], (float)$xy['y']);
                $editor->writeText($x, $y, $this->fitText($value, 30));
            }
        }

        $this->markChecklist($editor, $this->coords['prestamo']['check_dispositivo'], $checkDispositivo);
        $this->markChecklist($editor, $this->coords['prestamo']['impresora']['check'], $checkImpresora);
        $this->drawSignatures($editor, $this->coords['prestamo']['firmas'], $firmas);

        $editor->output($output);
        return $output;
    }

    public function generateCapacitacionActas(array $post, string $codigoEda): array
    {
        $result = [];
        $gca = $this->generateCapacitacionFromKey('gca', $post, $codigoEda);
        if ($gca !== '') {
            $result['gca'] = $gca;
        }

        $pst = $this->generateCapacitacionFromKey('pst', $post, $codigoEda);
        if ($pst !== '') {
            $result['pst'] = $pst;
        }

        return $result;
    }

    public function generateDevolucion(array $post, ?string $actaPath = null): string
    {
        $template = $actaPath ?? $this->coords['template'];
        $output = $actaPath ?? $this->buildOutputPath('devolucion');

        $editor = new PdfTemplateEditor();
        $editor->importTemplate($template, (int)$this->coords['page']);

        $movil = $post['devolucion_movil'] ?? [];
        if (empty($movil['fecha'])) {
            $movil['fecha'] = date('Y-m-d');
        }
        if (empty($movil['hora'])) {
            $movil['hora'] = date('H:i');
        }
        $impresora = $post['devolucion_impresora'] ?? [];
        $devolucion = $post['devolucion'] ?? [];
        $novedades = $post['novedades'] ?? [];
        $checkMovil = $post['check_movil'] ?? [];
        $checkImpresora = $post['check_impresora'] ?? [];
        $firmas = $post['firmas'] ?? [];

        foreach (['estado_devolucion_movil', 'fecha', 'hora'] as $field) {
            if (!isset($this->coords['devolucion'][$field]['x'], $this->coords['devolucion'][$field]['y'])) {
                continue;
            }
            $src = $field === 'estado_devolucion_movil' ? 'estado_devolucion' : $field;
            if (isset($movil[$src])) {
                $xy = $this->coords['devolucion'][$field];
                [$x, $y] = $this->shiftPoint((float)$xy['x'], (float)$xy['y']);
                $editor->writeText($x, $y, $this->fitText((string)$movil[$src], 18));
            }
        }

        if (isset($this->coords['devolucion']['estado_devolucion_impresora']['x'], $this->coords['devolucion']['estado_devolucion_impresora']['y'])) {
            $xy = $this->coords['devolucion']['estado_devolucion_impresora'];
            [$x, $y] = $this->shiftPoint((float)$xy['x'], (float)$xy['y']);
            $editor->writeText($x, $y, $this->fitText((string)($impresora['estado_devolucion'] ?? ''), 18));
        }

        if (isset($this->coords['devolucion']['observaciones']['x'], $this->coords['devolucion']['observaciones']['y'])) {
            $xy = $this->coords['devolucion']['observaciones'];
            [$x, $y] = $this->shiftPoint((float)$xy['x'], (float)$xy['y']);
            $observaciones = $this->buildDevolucionObservaciones($devolucion, $movil, $impresora, $novedades);
            if ($observaciones !== '') {
                $this->writeObservacionesLikePrestamo($editor, $x, $y, $observaciones);
            }
        }

        $this->markChecklist($editor, $this->coords['devolucion']['check_movil'], $checkMovil);
        $this->markChecklist($editor, $this->coords['devolucion']['check_impresora'], $checkImpresora);
        $this->drawSignatures($editor, $this->coords['devolucion']['firmas'], $firmas);

        $editor->output($output);
        return $output;
    }

    public function appendNovedadesToPrestamoObservaciones(array $novedades, string $actaPath, int $startRow): string
    {
        $editor = new PdfTemplateEditor();
        $editor->importTemplate($actaPath, (int)$this->coords['page']);

        if (isset($this->coords['prestamo']['observaciones']['x'], $this->coords['prestamo']['observaciones']['y'])) {
            $xy = $this->coords['prestamo']['observaciones'];
            [$nextLinesX, $y] = $this->shiftPoint((float)$xy['x'], (float)$xy['y']);
            $firstLineX = 53.0 + $this->offsetX;
            $lineHeight = 3.4;
            $sigW = 8.0;
            $sigH = 2.3;
            $sigGap = 1.0;
            $maxX = 195.0 + $this->offsetX;

            $row = max(0, $startRow);
            foreach ($novedades as $item) {
                if ($row >= 5) {
                    break;
                }
                if (!is_array($item)) {
                    continue;
                }

                $detalle = $this->normalizeText((string)($item['detalle'] ?? ''));
                if ($detalle === '') {
                    continue;
                }
                $fecha = $this->formatNovedadDate((string)($item['fecha'] ?? ''));
                $fechaText = '(' . $fecha . ')';
                $hasFirma = (string)($item['firma'] ?? '') !== '';
                $dateWidth = $editor->getTextWidth($fechaText);
                $reservedTail = $dateWidth + $sigGap + ($hasFirma ? ($sigW + $sigGap) : 0.0);
                $maxXForText = max($nextLinesX + 1.0, $maxX - $reservedTail);

                $lineX = $row === 0 ? $firstLineX : $nextLinesX;
                $lineY = $y + ($row * $lineHeight);
                $remainingLines = 5 - $row;
                $layout = $editor->writeWrappedTextFirstLineAtX(
                    $lineX,
                    $nextLinesX,
                    $lineY,
                    $detalle,
                    $maxXForText,
                    $remainingLines,
                    $lineHeight
                );
                $usedLines = (int)($layout['count'] ?? 0);
                if ($usedLines <= 0) {
                    continue;
                }

                $firma = (string)($item['firma'] ?? '');
                $lastX = (float)($layout['last_x'] ?? $lineX);
                $lastY = (float)($layout['last_y'] ?? $lineY);
                $lastWidth = (float)($layout['last_width'] ?? 0.0);
                $dateX = min($lastX + $lastWidth + $sigGap, $maxX - $reservedTail);
                $editor->writeText($dateX, $lastY, $fechaText);

                if ($firma !== '') {
                    $sigX = $dateX + $dateWidth + $sigGap;
                    $sigY = $lastY - 1.6;
                    $editor->placeImageFromDataUrl($firma, $sigX, $sigY, $sigW, $sigH);
                }

                $row += $usedLines;
            }
        }

        $editor->output($actaPath);
        return $actaPath;
    }

    public function countUsedRowsPrestamoObservaciones(string $baseObservacion, array $novedades): int
    {
        $editor = new PdfTemplateEditor();
        $firstLineX = 53.0 + $this->offsetX;
        $nextLinesX = $this->coords['prestamo']['observaciones']['x'] + $this->offsetX;
        $maxX = 195.0 + $this->offsetX;
        $sigW = 8.0;
        $sigGap = 1.0;
        $maxRows = 5;

        $row = 0;
        $base = $this->normalizeText($baseObservacion);
        if ($base !== '') {
            $layout = $editor->measureWrappedTextFirstLineAtX($firstLineX, $nextLinesX, $base, $maxX, $maxRows);
            $row += (int)($layout['count'] ?? 0);
        }

        foreach ($novedades as $item) {
            if ($row >= $maxRows) {
                break;
            }
            if (!is_array($item)) {
                continue;
            }

            $detalle = $this->normalizeText((string)($item['detalle'] ?? ''));
            if ($detalle === '') {
                continue;
            }
            $fecha = $this->formatNovedadDate((string)($item['fecha'] ?? ''));
            $fechaText = '(' . $fecha . ')';
            $hasFirma = (string)($item['firma'] ?? '') !== '';
            $dateWidth = $editor->getTextWidth($fechaText);
            $reservedTail = $dateWidth + $sigGap + ($hasFirma ? ($sigW + $sigGap) : 0.0);
            $maxXForText = max($nextLinesX + 1.0, $maxX - $reservedTail);

            $lineX = $row === 0 ? $firstLineX : $nextLinesX;
            $layout = $editor->measureWrappedTextFirstLineAtX($lineX, $nextLinesX, $detalle, $maxXForText, $maxRows - $row);
            $row += (int)($layout['count'] ?? 0);
        }

        return min($maxRows, $row);
    }

    private function markChecklist(PdfTemplateEditor $editor, array $map, array $values): void
    {
        foreach ($map as $part => $positions) {
            if (!isset($values[$part])) {
                continue;
            }
            $option = strtolower((string)$values[$part]);
            if (!in_array($option, ['b', 'm'], true)) {
                continue;
            }
            if (!isset($positions[$option]['x'], $positions[$option]['y'])) {
                continue;
            }
            [$x, $y] = $this->shiftPoint((float)$positions[$option]['x'] + $this->markOffsetX, (float)$positions[$option]['y'] + $this->markOffsetY);
            $editor->writeCheck($x, $y);
        }
    }

    private function drawSignatures(PdfTemplateEditor $editor, array $signatureMap, array $signatures): void
    {
        foreach ($signatureMap as $name => $box) {
            if (!isset($box['x'], $box['y'], $box['w'], $box['h'])) {
                continue;
            }
            if (empty($signatures[$name])) {
                continue;
            }
            [$x, $y] = $this->shiftPoint((float)$box['x'], (float)$box['y']);
            $editor->placeImageFromDataUrl(
                (string)$signatures[$name],
                $x,
                $y,
                (float)$box['w'],
                (float)$box['h']
            );
        }
    }

    private function buildOutputPath(string $type): string
    {
        $dir = dirname(__DIR__) . '/format/output';
        if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
            throw new RuntimeException('No fue posible crear la carpeta de salida.');
        }

        $filename = sprintf('%s_%s.pdf', $type, date('Ymd_His'));
        return $dir . '/' . $filename;
    }

    private function buildOutputPathByCodeAndSuffix(string $codigoEda, string $suffix): string
    {
        $dir = dirname(__DIR__) . '/format/output';
        if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
            throw new RuntimeException('No fue posible crear la carpeta de salida.');
        }

        $slug = preg_replace('/[^A-Za-z0-9_-]+/', '-', trim($codigoEda));
        $slug = trim((string)$slug, '-_');
        if ($slug === '') {
            $slug = 'sin-codigo';
        }

        $suffixSlug = preg_replace('/[^A-Za-z0-9_-]+/', '-', trim($suffix));
        $suffixSlug = trim((string)$suffixSlug, '-_');
        if ($suffixSlug === '') {
            $suffixSlug = 'capacitacion';
        }

        $candidate = $dir . '/' . $slug . '_' . $suffixSlug . '.pdf';
        if (!file_exists($candidate)) {
            return $candidate;
        }

        return $dir . '/' . $slug . '_' . $suffixSlug . '_' . date('Ymd_His') . '.pdf';
    }

    public function buildPrestamoPathByCode(string $codigoEda): string
    {
        $dir = dirname(__DIR__) . '/format/output';
        if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
            throw new RuntimeException('No fue posible crear la carpeta de salida.');
        }

        $slug = preg_replace('/[^A-Za-z0-9_-]+/', '-', trim($codigoEda));
        $slug = trim((string)$slug, '-_');
        if ($slug === '') {
            $slug = 'sin-codigo';
        }

        $candidate = $dir . '/' . $slug . '.pdf';
        if (!file_exists($candidate)) {
            return $candidate;
        }

        return $dir . '/' . $slug . '_' . date('Ymd_His') . '.pdf';
    }

    private function fitText(string $value, int $max): string
    {
        $value = $this->normalizeText($value);
        if ($value === '') {
            return '';
        }
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, $max);
        }
        return substr($value, 0, $max);
    }

    private function normalizeText(string $value): string
    {
        return trim(preg_replace('/\s+/', ' ', $value) ?? '');
    }

    private function maxLenPrestamo(string $field): int
    {
        return match ($field) {
            'fecha', 'hora' => 10,
            'placa' => 14,
            'nombres', 'apellidos' => 22,
            'empresa_unidad', 'direccion' => 28,
            'cedula', 'celular', 'numero_serie', 'numero_simcard' => 18,
            'clase_equipo', 'modelo_equipo' => 20,
            'observaciones' => 95,
            default => 20,
        };
    }

    private function resolveDevolucionObservaciones(array $devolucion, array $movil, array $impresora): string
    {
        $general = trim((string)($devolucion['observaciones'] ?? ''));
        if ($general !== '') {
            return $general;
        }

        $movilObs = trim((string)($movil['observaciones'] ?? ''));
        $impresoraObs = trim((string)($impresora['observaciones'] ?? ''));

        if ($movilObs !== '' && $impresoraObs !== '') {
            return $movilObs . ' | ' . $impresoraObs;
        }
        if ($movilObs !== '') {
            return $movilObs;
        }

        return $impresoraObs;
    }

    private function buildDevolucionObservaciones(array $devolucion, array $movil, array $impresora, array $novedades): string
    {
        $lines = [];
        $base = $this->resolveDevolucionObservaciones($devolucion, $movil, $impresora);
        if ($base !== '') {
            $lines[] = $base;
        }

        foreach ($novedades as $row) {
            if (!is_array($row)) {
                continue;
            }
            $detalle = $this->normalizeText((string)($row['detalle'] ?? ''));
            if ($detalle === '') {
                continue;
            }

            $equipo = strtolower(trim((string)($row['equipo'] ?? '')));
            $equipo = $equipo === 'impresora' ? 'Impresora' : 'Movil';
            $fecha = $this->formatNovedadDate((string)($row['fecha'] ?? ''));

            $lines[] = sprintf('%s: %s (%s)', $equipo, $detalle, $fecha);
        }

        return implode("\n", $lines);
    }

    private function formatNovedadDate(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return date('Y-m-d');
        }

        $ts = strtotime($value);
        if ($ts === false) {
            return $value;
        }

        return date('Y-m-d', $ts);
    }

    private function writeObservacionesLikePrestamo(PdfTemplateEditor $editor, float $nextLinesX, float $y, string $text): void
    {
        $editor->writeWrappedTextFirstLineAtX(
            53.0 + $this->offsetX,
            $nextLinesX,
            $y,
            $text,
            195.0 + $this->offsetX,
            5,
            3.4
        );
    }

    private function shiftPoint(float $x, float $y): array
    {
        return [$x + $this->offsetX, $y + $this->offsetY];
    }

    private function generateCapacitacionFromKey(string $key, array $post, string $codigoEda): string
    {
        $cfg = $this->capCoords[$key] ?? null;
        if (!is_array($cfg)) {
            return '';
        }

        $template = (string)($cfg['template'] ?? '');
        if ($template === '' || !file_exists($template)) {
            return '';
        }

        $page = (int)($this->capCoords['page'] ?? 1);
        $prestamo = (array)($post['prestamo'] ?? []);
        $firmas = (array)($post['firmas'] ?? []);

        $cedula = trim((string)($prestamo['cedula'] ?? ''));
        $fecha = trim((string)($prestamo['fecha'] ?? ''));
        if ($fecha === '') {
            $fecha = date('Y-m-d');
        }

        $output = $this->buildOutputPathByCodeAndSuffix($codigoEda, 'capacitacion_' . $key);

        $editor = new PdfTemplateEditor();
        $editor->importTemplate($template, $page);

        $fieldMap = [
            'cedula' => $cedula,
            'fecha' => $fecha,
        ];
        foreach ((array)($cfg['fields'] ?? []) as $name => $xy) {
            if (!is_array($xy) || !isset($xy['x'], $xy['y'])) {
                continue;
            }
            $value = (string)($fieldMap[$name] ?? '');
            if ($value === '') {
                continue;
            }
            [$x, $y] = $this->shiftPoint((float)$xy['x'], (float)$xy['y']);
            $max = isset($xy['max']) ? (int)$xy['max'] : 42;
            $editor->writeText($x, $y, $this->fitText($value, $max));
        }

        $firmaMap = [
            'firma_agente' => (string)($firmas['firma_recibe'] ?? ''),
            'firma_formador' => (string)($firmas['firma_entrega'] ?? ''),
        ];
        foreach ((array)($cfg['firmas'] ?? []) as $name => $box) {
            if (!is_array($box) || !isset($box['x'], $box['y'], $box['w'], $box['h'])) {
                continue;
            }
            $firma = (string)($firmaMap[$name] ?? '');
            if ($firma === '') {
                continue;
            }
            [$x, $y] = $this->shiftPoint((float)$box['x'], (float)$box['y']);
            $editor->placeImageFromDataUrl($firma, $x, $y, (float)$box['w'], (float)$box['h']);
        }

        $editor->output($output);
        return $output;
    }
}
