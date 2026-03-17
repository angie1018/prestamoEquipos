<?php

declare(strict_types=1);

namespace PrestamoEquipos;

use RuntimeException;

class ActaRegistry
{
    private string $filePath;

    public function __construct(?string $filePath = null)
    {
        $this->filePath = $filePath ?? dirname(__DIR__) . '/data/actas.json';
        $dir = dirname($this->filePath);
        if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
            throw new RuntimeException('No se pudo crear la carpeta de data.');
        }
        if (!file_exists($this->filePath)) {
            file_put_contents($this->filePath, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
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
            'fecha_documento' => trim((string)($payload['fecha_documento'] ?? '')),
            'hora_documento' => trim((string)($payload['hora_documento'] ?? '')),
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
            'fecha_documento' => trim($fechaDoc),
            'hora_documento' => trim($horaDoc),
            'fecha_manual' => $manualDate,
            'created_at' => date('c'),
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

    private function readAll(): array
    {
        $raw = file_get_contents($this->filePath);
        if ($raw === false || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function writeAll(array $items): void
    {
        file_put_contents(
            $this->filePath,
            json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
    }

    private function lower(string $value): string
    {
        return function_exists('mb_strtolower') ? mb_strtolower($value) : strtolower($value);
    }
}
