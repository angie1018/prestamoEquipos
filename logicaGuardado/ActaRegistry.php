<?php

declare(strict_types=1);

namespace PrestamoEquipos;

use RuntimeException;

class ActaRegistry
{
    private string $filePath;
    private string $filePathEntrega;
    private string $filePathCapacitacionAutomatica;
    private string $filePathCapacitacionManual;
    private string $filePathReemplazosImpresoraPst;

    public function __construct(?string $filePath = null)
    {
        $baseDir = dirname(__DIR__) . '/data/';
        $this->filePath = $filePath ?? $baseDir . 'actas.json';
        $this->filePathEntrega = $baseDir . 'actas_entrega.json';
        $this->filePathCapacitacionAutomatica = $baseDir . 'actas_capacitacion_automatica.json';
        $this->filePathCapacitacionManual = $baseDir . 'actas_capacitacion_manual.json';
        $this->filePathReemplazosImpresoraPst = $baseDir . 'actas_reemplazo_impresora_pst.json';

        foreach ([$this->filePath, $this->filePathEntrega, $this->filePathCapacitacionAutomatica, $this->filePathCapacitacionManual, $this->filePathReemplazosImpresoraPst] as $path) {
            $dir = dirname($path);
            if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
                throw new RuntimeException('No se pudo crear la carpeta de data.');
            }
            if (!file_exists($path)) {
                file_put_contents($path, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            }
        }
    }

    public function registerPrestamo(array $payload): array
    {
        $items = $this->readAll();
        $id = bin2hex(random_bytes(8));
        $createdAt = (string)($payload['created_at'] ?? '');
        if ($createdAt === '' || strtotime($createdAt) === false) {
            $createdAt = date('c');
        }

        $fechaDocumento = trim((string)($payload['fecha_documento'] ?? ''));
        $horaDocumento = trim((string)($payload['hora_documento'] ?? ''));
        $tipoFecha = $this->resolveFechaTipo($payload, (string)($payload['pdf'] ?? ''));
        $fechaAsignacion = $tipoFecha === 'asignacion' ? $fechaDocumento : '';
        $horaAsignacion = $tipoFecha === 'asignacion' ? $horaDocumento : '';
        $fechaCapacitacion = $tipoFecha === 'capacitacion' ? $fechaDocumento : '';
        $horaCapacitacion = $tipoFecha === 'capacitacion' ? $horaDocumento : '';

        $entry = [
            'id' => $id,
            'codigo_eda' => (string)($payload['codigo_eda'] ?? ''),
            'agente' => (string)($payload['agente'] ?? ''),
            'nombres' => (string)($payload['nombres'] ?? ''),
            'apellidos' => (string)($payload['apellidos'] ?? ''),
            'cedula' => (string)($payload['cedula'] ?? ''),
            'celular' => (string)($payload['celular'] ?? ''),
            'placa' => (string)($payload['placa'] ?? ''),
            'modelo_equipo' => (string)($payload['modelo_equipo'] ?? ''),
            'numero_serie' => (string)($payload['numero_serie'] ?? ''),
            'codigo_impresora' => (string)($payload['codigo_impresora'] ?? ''),
            'modelo_impresora' => (string)($payload['modelo_impresora'] ?? ''),
            'numero_serie_impresora' => (string)($payload['numero_serie_impresora'] ?? ''),
            'pdf' => (string)($payload['pdf'] ?? ''),
            'estado' => 'prestado',
            'observaciones_inicial' => trim((string)($payload['observaciones_inicial'] ?? '')),
            'fecha_documento' => $fechaDocumento,
            'hora_documento' => $horaDocumento,
            'tipo_fecha_documento' => $tipoFecha,
            'fecha_asignacion' => $fechaAsignacion,
            'hora_asignacion' => $horaAsignacion,
            'fecha_capacitacion' => $fechaCapacitacion,
            'hora_capacitacion' => $horaCapacitacion,
            'digitalizado_desde_fisico' => (bool)($payload['digitalizado_desde_fisico'] ?? false),
            'novedades' => [],
            'created_at' => $createdAt,
            'updated_at' => date('c'),
            'devolucion_at' => null,
        ];

        $items[] = $entry;
        $this->writeAll($items);
        return $entry;
    }

    public function registerCopyFromActa(array $baseActa, string $pdfPath, string $motivo, string $fechaDoc, string $horaDoc, bool $manualDate): array
    {
        $items = $this->readAll();
        $id = bin2hex(random_bytes(8));
        $resolvedTipo = $this->resolveFechaTipo($baseActa, $pdfPath);
        $fechaDoc = trim($fechaDoc);
        $horaDoc = trim($horaDoc);

        $entry = [
            'id' => $id,
            'codigo_eda' => (string)($baseActa['codigo_eda'] ?? ''),
            'agente' => (string)($baseActa['agente'] ?? ''),
            'nombres' => (string)($baseActa['nombres'] ?? ''),
            'apellidos' => (string)($baseActa['apellidos'] ?? ''),
            'cedula' => (string)($baseActa['cedula'] ?? ''),
            'celular' => (string)($baseActa['celular'] ?? ''),
            'placa' => (string)($baseActa['placa'] ?? ''),
            'modelo_equipo' => (string)($baseActa['modelo_equipo'] ?? ''),
            'numero_serie' => (string)($baseActa['numero_serie'] ?? ''),
            'codigo_impresora' => (string)($baseActa['codigo_impresora'] ?? ''),
            'modelo_impresora' => (string)($baseActa['modelo_impresora'] ?? ''),
            'numero_serie_impresora' => (string)($baseActa['numero_serie_impresora'] ?? ''),
            'pdf' => str_replace('\\', '/', $pdfPath),
            'estado' => 'prestado',
            'observaciones_inicial' => trim($motivo) !== '' ? 'COPIA: ' . trim($motivo) : '',
            'novedades' => [],
            'es_copia' => true,
            'acta_origen_id' => (string)($baseActa['id'] ?? ''),
            'fecha_documento' => $fechaDoc,
            'hora_documento' => $horaDoc,
            'tipo_fecha_documento' => $resolvedTipo,
            'fecha_asignacion' => $resolvedTipo === 'asignacion' ? $fechaDoc : '',
            'hora_asignacion' => $resolvedTipo === 'asignacion' ? $horaDoc : '',
            'fecha_capacitacion' => $resolvedTipo === 'capacitacion' ? $fechaDoc : '',
            'hora_capacitacion' => $resolvedTipo === 'capacitacion' ? $horaDoc : '',
            'fecha_manual' => $manualDate,
            'created_at' => date('c'),
            'updated_at' => date('c'),
            'devolucion_at' => null,
        ];

        $items[] = $entry;
        $this->writeAll($items);
        return $entry;
    }

    public function registerCapacitacionManual(array $payload): array
    {
        $items = $this->readAll();
        $id = bin2hex(random_bytes(8));

        $fechaRealizacion = trim((string)($payload['fecha_realizacion'] ?? ''));
        if ($fechaRealizacion === '' || strtotime($fechaRealizacion) === false) {
            $fechaRealizacion = date('Y-m-d');
        } else {
            $fechaRealizacion = date('Y-m-d', strtotime($fechaRealizacion));
        }

        $createdAtTs = strtotime($fechaRealizacion . ' 00:00:00');
        $createdAt = $createdAtTs !== false ? date('c', $createdAtTs) : date('c');

        $entry = [
            'id' => $id,
            'codigo_eda' => '',
            'agente' => trim((string)($payload['agente'] ?? '')),
            'nombres' => '',
            'apellidos' => '',
            'cedula' => trim((string)($payload['cedula'] ?? '')),
            'celular' => '',
            'placa' => trim((string)($payload['placa'] ?? '')),
            'modelo_equipo' => '',
            'numero_serie' => '',
            'codigo_impresora' => '',
            'modelo_impresora' => '',
            'numero_serie_impresora' => '',
            'pdf' => str_replace('\\', '/', trim((string)($payload['pdf'] ?? ''))),
            'estado' => 'capacitacion_manual',
            'observaciones_inicial' => trim((string)($payload['observaciones_inicial'] ?? '')),
            'fecha_documento' => $fechaRealizacion,
            'hora_documento' => '',
            'tipo_fecha_documento' => 'capacitacion',
            'fecha_asignacion' => '',
            'hora_asignacion' => '',
            'fecha_capacitacion' => $fechaRealizacion,
            'hora_capacitacion' => '',
            'digitalizado_desde_fisico' => false,
            'novedades' => [],
            'es_capacitacion_manual' => true,
            'created_at' => $createdAt,
            'updated_at' => date('c'),
            'devolucion_at' => null,
        ];

        $items[] = $entry;
        $this->writeAll($items);
        return $entry;
    }

    public function markReturned(string $id, ?string $pdfPath = null): void
    {
        $items = $this->readAll();
        foreach ($items as &$item) {
            if (($item['id'] ?? '') !== $id) {
                continue;
            }
            $item['estado'] = 'devuelto';
            if (is_string($pdfPath) && trim($pdfPath) !== '') {
                $item['pdf'] = str_replace('\\', '/', trim($pdfPath));
            }
            $item['devolucion_at'] = date('c');
            $item['updated_at'] = date('c');
            break;
        }
        $this->writeAll($items);
    }

    public function updatePdfPath(string $id, string $pdfPath): void
    {
        $items = $this->readAll();
        foreach ($items as &$item) {
            if (($item['id'] ?? '') !== $id) {
                continue;
            }
            $item['pdf'] = str_replace('\\', '/', trim($pdfPath));
            $item['updated_at'] = date('c');
            break;
        }
        $this->writeAll($items);
    }

    public function findById(string $id): ?array
    {
        $items = $this->readAll();
        foreach ($items as $item) {
            if (($item['id'] ?? '') === $id) {
                return $item;
            }
        }
        return null;
    }

    public function search(string $query): array
    {
        $query = trim($this->lower($query));
        if ($query === '') {
            return array_reverse($this->readAll());
        }

        $items = $this->readAll();
        $results = [];
        foreach ($items as $item) {
            $haystack = $this->lower(implode(' ', [
                (string)($item['codigo_eda'] ?? ''),
                (string)($item['agente'] ?? ''),
                (string)($item['nombres'] ?? ''),
                (string)($item['apellidos'] ?? ''),
                (string)($item['cedula'] ?? ''),
                (string)($item['celular'] ?? ''),
                (string)($item['placa'] ?? ''),
                (string)($item['modelo_equipo'] ?? ''),
                (string)($item['numero_serie'] ?? ''),
                (string)($item['codigo_impresora'] ?? ''),
                (string)($item['modelo_impresora'] ?? ''),
                (string)($item['numero_serie_impresora'] ?? ''),
            ]));
            if (str_contains($haystack, $query)) {
                $results[] = $item;
            }
        }
        return array_reverse($results);
    }

    public function extractYear(array $item): string
    {
        $createdAt = (string)($item['created_at'] ?? '');
        if ($createdAt === '') {
            return 'Sin año';
        }
        $timestamp = strtotime($createdAt);
        if ($timestamp === false) {
            return 'Sin año';
        }
        return date('Y', $timestamp);
    }

    public function extractMonth(array $item): string
    {
        $createdAt = (string)($item['created_at'] ?? '');
        if ($createdAt === '') {
            return 'Sin mes';
        }
        $timestamp = strtotime($createdAt);
        if ($timestamp === false) {
            return 'Sin mes';
        }
        return date('m', $timestamp);
    }

    public function appendNovedades(string $id, array $novedades): array
    {
        $items = $this->readAll();

        foreach ($items as &$item) {
            if (($item['id'] ?? '') !== $id) {
                continue;
            }

            if (!isset($item['novedades']) || !is_array($item['novedades'])) {
                $item['novedades'] = [];
            }

            foreach ($novedades as $row) {
                if (!is_array($row)) {
                    continue;
                }

                $detalle = trim((string)($row['detalle'] ?? ''));
                if ($detalle === '') {
                    continue;
                }

                $item['novedades'][] = [
                    'detalle' => $detalle,
                    'fecha' => date('Y-m-d'),
                    'firma' => (string)($row['firma'] ?? ''),
                    'created_at' => date('c'),
                ];
            }

            $item['updated_at'] = date('c');
            $this->writeAll($items);
            return $item;
        }

        throw new RuntimeException('No se encontro el acta para registrar novedades.');
    }

    public function registerReemplazoImpresoraPst(array $payload): array
    {
        $items = $this->readReemplazosImpresoraPst();

        $entry = [
            'id' => bin2hex(random_bytes(8)),
            'created_at' => date('c'),
            'codigo_eda' => trim((string)($payload['codigo_eda'] ?? '')),
            'acta_original_id' => trim((string)($payload['acta_original_id'] ?? '')),
            'acta_nueva_id' => trim((string)($payload['acta_nueva_id'] ?? '')),
            'codigo_impresora_anterior' => trim((string)($payload['codigo_impresora_anterior'] ?? '')),
            'codigo_impresora_nueva' => trim((string)($payload['codigo_impresora_nueva'] ?? '')),
            'modelo_impresora_nueva' => trim((string)($payload['modelo_impresora_nueva'] ?? '')),
            'serial_impresora_nueva' => trim((string)($payload['serial_impresora_nueva'] ?? '')),
            'pdf_original_devuelto' => trim((string)($payload['pdf_original_devuelto'] ?? '')),
            'pdf_nuevo' => trim((string)($payload['pdf_nuevo'] ?? '')),
            'agente' => trim((string)($payload['agente'] ?? '')),
            'placa' => trim((string)($payload['placa'] ?? '')),
            'observaciones' => trim((string)($payload['observaciones'] ?? '')),
        ];

        $items[] = $entry;
        $this->writeReemplazosImpresoraPst($items);
        return $entry;
    }

    private function readAll(): array
    {
        // Lee todos los archivos y los une en un solo array para mantener compatibilidad
        $all = [];
        foreach ([$this->filePathEntrega, $this->filePathCapacitacionAutomatica, $this->filePathCapacitacionManual] as $path) {
            $raw = file_get_contents($path);
            if ($raw !== false && trim($raw) !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $all = array_merge($all, $decoded);
                }
            }
        }
        return $all;
    }

    private function writeAll(array $items): void
    {
        // Separa los items según el tipo y los guarda en el archivo correspondiente
        $entrega = [];
        $capacitacionAutomatica = [];
        $capacitacionManual = [];
        foreach ($items as $item) {
            if (($item['tipo_fecha_documento'] ?? '') === 'asignacion') {
                $entrega[] = $item;
            } elseif (($item['tipo_fecha_documento'] ?? '') === 'capacitacion') {
                if (!empty($item['es_capacitacion_manual'])) {
                    $capacitacionManual[] = $item;
                } else {
                    $capacitacionAutomatica[] = $item;
                }
            }
        }
        file_put_contents($this->filePathEntrega, json_encode($entrega, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        file_put_contents($this->filePathCapacitacionAutomatica, json_encode($capacitacionAutomatica, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        file_put_contents($this->filePathCapacitacionManual, json_encode($capacitacionManual, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }


    private function lower(string $value): string
    {
        return function_exists('mb_strtolower') ? mb_strtolower($value) : strtolower($value);
    }

    private function readReemplazosImpresoraPst(): array
    {
        $raw = file_get_contents($this->filePathReemplazosImpresoraPst);
        if ($raw === false || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function writeReemplazosImpresoraPst(array $items): void
    {
        file_put_contents(
            $this->filePathReemplazosImpresoraPst,
            json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
    }

    private function resolveFechaTipo(array $payload, string $pdfPath): string
    {
        $tipo = trim((string)($payload['tipo_fecha_documento'] ?? $payload['tipo_acta'] ?? ''));
        if ($tipo === 'asignacion' || $tipo === 'capacitacion') {
            return $tipo;
        }

        $normalizedPdf = str_replace('\\', '/', $pdfPath);
        if ($normalizedPdf !== '' && str_contains(strtolower($normalizedPdf), '/capacitacion/')) {
            return 'capacitacion';
        }

        return 'asignacion';
    }
}
