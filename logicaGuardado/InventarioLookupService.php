<?php

declare(strict_types=1);

namespace PrestamoEquipos;

use mysqli;
use RuntimeException;
use Throwable;

class InventarioLookupService
{
    private ?string $confPath;

    public function __construct(?string $confPath = null)
    {
        $this->confPath = $confPath;
    }

    public function buscarMovilPorCodigo(string $codigoEda): ?array
    {
        $codigoEda = trim($codigoEda);
        if ($codigoEda === '') {
            throw new RuntimeException('El codigo EDA es obligatorio para consultar.');
        }

        $source = $this->resolveSourceByCodigo($codigoEda);
        if ($source === null) {
            throw new RuntimeException('Codigo debe terminar en -A o -Z');
        }
        $codigoNormalizado = $this->normalizeCodigoForLookup($codigoEda, $source);

        $config = $this->loadConfig();
        $conn = $this->openConnection($config);

        try {
            $sql = $this->buildLookupSql($source, $conn);

            $stmt = $conn->prepare($sql);
            if ($stmt === false) {
                throw new RuntimeException('No fue posible preparar la consulta de inventario.');
            }

            $stmt->bind_param('s', $codigoNormalizado);
            if (!$stmt->execute()) {
                throw new RuntimeException('Fallo al ejecutar la consulta de inventario.');
            }

            $result = $stmt->get_result();
            if ($result === false) {
                throw new RuntimeException('No fue posible obtener el resultado de inventario.');
            }

            $row = $result->fetch_assoc();
            if (!is_array($row)) {
                return null;
            }

            $estado = trim((string)($row['estado_eda'] ?? 'Sin estado'));

            return [
                'codigo_eda' => trim((string)($row['cod_eda'] ?? '')),
                'numero_serie' => trim((string)($row['serial_eda'] ?? '')),
                'numero_simcard' => trim((string)($row['numero_simcard'] ?? '')),
                'modelo_equipo' => trim((string)($row['modelo'] ?? '')),
                'estado_eda' => $estado,
                'fecha_asignacion' => trim((string)($row['fecha_asignacion'] ?? '')),
                'fecha_capacitacion_eda' => trim((string)($row['fecha_capacitacion_eda'] ?? '')),
                'fecha_capacitacion_impresora' => trim((string)($row['fecha_capacitacion_impresora'] ?? '')),
                'placa_agente' => trim((string)($row['placa_agente'] ?? '')),
                'agente_nombre' => trim((string)($row['agente_nombre'] ?? '')),
                'nombres_agente' => '',
                'apellidos_agente' => '',
                'cedula_agente' => trim((string)($row['cedula_agente'] ?? '')),
                'celular_agente' => trim((string)($row['celular_agente'] ?? '')),
                'empresa_unidad_agente' => 'Secretaría de Movilidad',
                'direccion_agente' => '',
                'codigo_impresora_asociada' => $this->formatPrinterCodeForSource((string)($row['codigo_impresora'] ?? ''), $source),
                'numero_serie_impresora_asociada' => trim((string)($row['serial_impresora'] ?? '')),
                'modelo_impresora_asociada' => trim((string)($row['modelo_impresora'] ?? '')),
                'estado_impresora_asociada' => trim((string)($row['estado_impresora'] ?? '')),
                'disponible' => $this->isEstadoDisponible($estado),
                'fuente' => $source,
            ];
        } finally {
            $conn->close();
        }
    }

    public function buscarImpresoraPorCodigo(string $codigoImpresora): ?array
    {
        $codigoImpresora = trim($codigoImpresora);
        if ($codigoImpresora === '') {
            throw new RuntimeException('El codigo de impresora es obligatorio para consultar.');
        }

        $source = $this->resolvePrinterSourceByCodigo($codigoImpresora);
        if ($source === null) {
            throw new RuntimeException('El codigo de impresora debe ser solo numerico (Zebra) o terminar en -B (Sesdii).');
        }

        $codigoNormalizado = $this->normalizePrinterCodeForLookup($codigoImpresora, $source);
        $config = $this->loadConfig();
        $conn = $this->openConnection($config);

        try {
            $sql = $this->buildPrinterLookupSql($source);

            $stmt = $conn->prepare($sql);
            if ($stmt === false) {
                throw new RuntimeException('No fue posible preparar la consulta de impresora.');
            }

            $stmt->bind_param('s', $codigoNormalizado);
            if (!$stmt->execute()) {
                throw new RuntimeException('Fallo al ejecutar la consulta de impresora.');
            }

            $result = $stmt->get_result();
            if ($result === false) {
                throw new RuntimeException('No fue posible obtener el resultado de impresora.');
            }

            $row = $result->fetch_assoc();
            if (!is_array($row)) {
                return null;
            }

            $estado = trim((string)($row['estado_impresora'] ?? 'Sin estado'));

            return [
                'codigo_impresora' => trim((string)($row['codigo_impresora'] ?? '')),
                'numero_serie' => trim((string)($row['serial_impresora'] ?? '')),
                'modelo' => trim((string)($row['modelo_impresora'] ?? '')),
                'estado_impresora' => $estado,
                'disponible' => $this->isEstadoDisponible($estado),
                'fuente' => $source,
            ];
        } finally {
            $conn->close();
        }
    }

    public function listarMovilesDisponibles(?string $source = null, int $limit = 100): array
    {
        $normalizedSource = $this->normalizeInventorySource($source);
        $safeLimit = max(1, min(300, $limit));
        $sources = $normalizedSource !== null ? [$normalizedSource] : ['sesdii', 'zebra'];

        $config = $this->loadConfig();
        $conn = $this->openConnection($config);

        try {
            $items = [];

            foreach ($sources as $itemSource) {
                $sql = $this->buildAvailableMovilesSql($itemSource, $conn);
                $stmt = $conn->prepare($sql);
                if ($stmt === false) {
                    throw new RuntimeException('No fue posible preparar el listado de moviles disponibles.');
                }

                try {
                    $stmt->bind_param('i', $safeLimit);
                    if (!$stmt->execute()) {
                        throw new RuntimeException('Fallo al ejecutar el listado de moviles disponibles.');
                    }

                    $result = $stmt->get_result();
                    if ($result === false) {
                        throw new RuntimeException('No fue posible obtener el listado de moviles disponibles.');
                    }

                    while ($row = $result->fetch_assoc()) {
                        if (!is_array($row)) {
                            continue;
                        }

                        $codigo = $this->formatEdaCodeForSource((string)($row['cod_eda'] ?? ''), $itemSource);
                        if ($codigo === '') {
                            continue;
                        }

                        $items[] = [
                            'codigo_eda' => $codigo,
                            'numero_serie' => trim((string)($row['serial_eda'] ?? '')),
                            'numero_simcard' => trim((string)($row['numero_simcard'] ?? '')),
                            'modelo_equipo' => trim((string)($row['modelo'] ?? '')),
                            'estado_eda' => trim((string)($row['estado_eda'] ?? 'Disponible')),
                            'codigo_impresora_asociada' => $this->formatPrinterCodeForSource((string)($row['codigo_impresora'] ?? ''), $itemSource),
                            'estado_impresora_asociada' => trim((string)($row['estado_impresora'] ?? '')),
                            'fecha_capacitacion_eda' => trim((string)($row['fecha_capacitacion_eda'] ?? '')),
                            'fecha_entrega_eda' => trim((string)($row['fecha_entrega_eda'] ?? '')),
                            'fecha_capacitacion_impresora' => trim((string)($row['fecha_capacitacion_impresora'] ?? '')),
                            'fecha_entrega_impresora' => trim((string)($row['fecha_entrega_impresora'] ?? '')),
                            'disponible' => true,
                            'fuente' => $itemSource,
                        ];
                    }
                } finally {
                    $stmt->close();
                }
            }

            usort(
                $items,
                static fn(array $a, array $b): int => strcmp((string)($a['codigo_eda'] ?? ''), (string)($b['codigo_eda'] ?? ''))
            );

            return $items;
        } finally {
            $conn->close();
        }
    }

    public function listarImpresorasDisponibles(?string $source = null, int $limit = 100): array
    {
        $normalizedSource = $this->normalizeInventorySource($source);
        $safeLimit = max(1, min(300, $limit));
        $sources = $normalizedSource !== null ? [$normalizedSource] : ['sesdii', 'zebra'];

        $config = $this->loadConfig();
        $conn = $this->openConnection($config);

        try {
            $items = [];

            foreach ($sources as $itemSource) {
                $sql = $this->buildAvailableImpresorasSql($itemSource);
                $stmt = $conn->prepare($sql);
                if ($stmt === false) {
                    throw new RuntimeException('No fue posible preparar el listado de impresoras disponibles.');
                }

                try {
                    $stmt->bind_param('i', $safeLimit);
                    if (!$stmt->execute()) {
                        throw new RuntimeException('Fallo al ejecutar el listado de impresoras disponibles.');
                    }

                    $result = $stmt->get_result();
                    if ($result === false) {
                        throw new RuntimeException('No fue posible obtener el listado de impresoras disponibles.');
                    }

                    while ($row = $result->fetch_assoc()) {
                        if (!is_array($row)) {
                            continue;
                        }

                        $codigo = $this->formatPrinterCodeForSource((string)($row['codigo_impresora'] ?? ''), $itemSource);
                        if ($codigo === '') {
                            continue;
                        }

                        $items[] = [
                            'codigo_impresora' => $codigo,
                            'numero_serie' => trim((string)($row['serial_impresora'] ?? '')),
                            'modelo' => trim((string)($row['modelo_impresora'] ?? '')),
                            'estado_impresora' => trim((string)($row['estado_impresora'] ?? 'Disponible')),
                            'disponible' => true,
                            'fuente' => $itemSource,
                        ];
                    }
                } finally {
                    $stmt->close();
                }
            }

            usort(
                $items,
                static fn(array $a, array $b): int => strcmp((string)($a['codigo_impresora'] ?? ''), (string)($b['codigo_impresora'] ?? ''))
            );

            return $items;
        } finally {
            $conn->close();
        }
    }

    public function listarImpresorasZebraNovedad(int $limit = 200): array
    {
        $safeLimit = max(1, min(500, $limit));
        $config = $this->loadConfig();
        $conn = $this->openConnection($config);

        try {
            $sql = "
                SELECT
                    n.id,
                    n.cod_imp,
                    n.modelo_imp,
                    n.serial_imp,
                    n.observaciones,
                    n.estado_imp,
                    COALESCE(e.estado_nombre, '') AS estado_impresora
                FROM imp_zebra_disp_nov n
                LEFT JOIN estado e ON n.estado_imp = e.id
                WHERE LOWER(TRIM(COALESCE(e.estado_nombre, ''))) = 'disponible'
                ORDER BY n.id DESC
                LIMIT ?
            ";

            $stmt = $conn->prepare($sql);
            if ($stmt === false) {
                throw new RuntimeException('No fue posible preparar el listado de impresoras en novedades.');
            }

            try {
                $stmt->bind_param('i', $safeLimit);
                if (!$stmt->execute()) {
                    throw new RuntimeException('Fallo al ejecutar el listado de impresoras en novedades.');
                }

                $result = $stmt->get_result();
                if ($result === false) {
                    throw new RuntimeException('No fue posible obtener el listado de impresoras en novedades.');
                }

                $items = [];
                while ($row = $result->fetch_assoc()) {
                    if (!is_array($row)) {
                        continue;
                    }

                    $codigo = trim((string)($row['cod_imp'] ?? ''));
                    if ($codigo === '') {
                        continue;
                    }

                    $items[] = [
                        'id' => (int)($row['id'] ?? 0),
                        'codigo_impresora' => $codigo,
                        'modelo' => trim((string)($row['modelo_imp'] ?? '')),
                        'numero_serie' => trim((string)($row['serial_imp'] ?? '')),
                        'estado_impresora' => trim((string)($row['estado_impresora'] ?? '')),
                        'estado_impresora_id' => (int)($row['estado_imp'] ?? 0),
                        'observaciones' => trim((string)($row['observaciones'] ?? '')),
                        'fuente' => 'zebra',
                    ];
                }

                return $items;
            } finally {
                $stmt->close();
            }
        } finally {
            $conn->close();
        }
    }

    public function buscarImpresoraZebraNovedadPorCodigo(string $codigoImpresora): ?array
    {
        $codigoImpresora = trim($codigoImpresora);
        if ($codigoImpresora === '') {
            throw new RuntimeException('El codigo de impresora en novedades es obligatorio.');
        }

        if (preg_match('/^\d+$/', $codigoImpresora) !== 1) {
            throw new RuntimeException('El codigo de impresora en novedades debe ser numerico.');
        }

        $config = $this->loadConfig();
        $conn = $this->openConnection($config);

        try {
            $sql = "
                SELECT
                    n.id,
                    n.cod_imp,
                    n.modelo_imp,
                    n.serial_imp,
                    n.observaciones,
                    n.estado_imp,
                    COALESCE(e.estado_nombre, '') AS estado_impresora
                FROM imp_zebra_disp_nov n
                LEFT JOIN estado e ON n.estado_imp = e.id
                WHERE CAST(n.cod_imp AS CHAR) = ?
                ORDER BY n.id DESC
                LIMIT 1
            ";

            $stmt = $conn->prepare($sql);
            if ($stmt === false) {
                throw new RuntimeException('No fue posible preparar la consulta de impresora en novedades.');
            }

            try {
                $stmt->bind_param('s', $codigoImpresora);
                if (!$stmt->execute()) {
                    throw new RuntimeException('Fallo al ejecutar la consulta de impresora en novedades.');
                }

                $result = $stmt->get_result();
                if ($result === false) {
                    throw new RuntimeException('No fue posible obtener la impresora de novedades.');
                }

                $row = $result->fetch_assoc();
                if (!is_array($row)) {
                    return null;
                }

                return [
                    'id' => (int)($row['id'] ?? 0),
                    'codigo_impresora' => trim((string)($row['cod_imp'] ?? '')),
                    'modelo' => trim((string)($row['modelo_imp'] ?? '')),
                    'numero_serie' => trim((string)($row['serial_imp'] ?? '')),
                    'estado_impresora' => trim((string)($row['estado_impresora'] ?? '')),
                    'estado_impresora_id' => (int)($row['estado_imp'] ?? 0),
                    'observaciones' => trim((string)($row['observaciones'] ?? '')),
                    'fuente' => 'zebra',
                ];
            } finally {
                $stmt->close();
            }
        } finally {
            $conn->close();
        }
    }

    public function aplicarCambioImpresoraPstZebra(
        string $codigoEda,
        string $codigoImpresoraNueva,
        string $modeloImpresoraNueva,
        string $serialImpresoraNueva
    ): void {
        $codigoEda = trim($codigoEda);
        if ($codigoEda === '') {
            throw new RuntimeException('El codigo EDA es obligatorio para actualizar inventario.');
        }

        $source = $this->resolveSourceByCodigo($codigoEda);
        if ($source !== 'zebra') {
            throw new RuntimeException('El cambio PST de impresora solo aplica para inventario Zebra.');
        }

        $codigoEdaNormalizado = $this->normalizeCodigoForLookup($codigoEda, 'zebra');
        $codigoImpresoraNueva = trim($codigoImpresoraNueva);
        $modeloImpresoraNueva = trim($modeloImpresoraNueva);
        $serialImpresoraNueva = trim($serialImpresoraNueva);
        if ($codigoImpresoraNueva === '' || $modeloImpresoraNueva === '' || $serialImpresoraNueva === '') {
            throw new RuntimeException('La impresora nueva debe incluir codigo, modelo y serial para actualizar inventario.');
        }

        $config = $this->loadConfig();
        $conn = $this->openConnection($config);

        try {
            $conn->begin_transaction();

            $estadoProduccionId = $this->resolveEstadoIdByName($conn, ['Producción', 'Produccion']);
            if ($estadoProduccionId === null) {
                throw new RuntimeException('No se encontro el estado Produccion en inventario para actualizar la impresora.');
            }

            $sqlDispositivo = "
                UPDATE dispositivos_zebra
                SET codigo_impresora = ?,
                    modelo_impresora = ?,
                    serial_impresora = ?,
                    estado_impresora_id = ?
                WHERE REPLACE(UPPER(TRIM(cod_eda)), ' ', '') = ?
                ORDER BY id DESC
                LIMIT 1
            ";

            $stmtDispositivo = $conn->prepare($sqlDispositivo);
            if ($stmtDispositivo === false) {
                throw new RuntimeException('No fue posible preparar la actualizacion de dispositivo Zebra.');
            }

            try {
                $stmtDispositivo->bind_param(
                    'sssis',
                    $codigoImpresoraNueva,
                    $modeloImpresoraNueva,
                    $serialImpresoraNueva,
                    $estadoProduccionId,
                    $codigoEdaNormalizado
                );
                if (!$stmtDispositivo->execute()) {
                    throw new RuntimeException('Fallo al actualizar impresora en dispositivos_zebra.');
                }
                if ($stmtDispositivo->affected_rows < 1) {
                    throw new RuntimeException('No se actualizo ningun registro Zebra para el codigo EDA indicado.');
                }
            } finally {
                $stmtDispositivo->close();
            }

            $sqlNovedad = "
                UPDATE imp_zebra_disp_nov
                SET estado_imp = ?
                WHERE CAST(cod_imp AS CHAR) = ?
                ORDER BY id DESC
                LIMIT 1
            ";
            $stmtNovedad = $conn->prepare($sqlNovedad);
            if ($stmtNovedad === false) {
                throw new RuntimeException('No fue posible preparar la actualizacion de estado en novedades de impresora.');
            }

            try {
                $stmtNovedad->bind_param('is', $estadoProduccionId, $codigoImpresoraNueva);
                if (!$stmtNovedad->execute()) {
                    throw new RuntimeException('Fallo al actualizar el estado de la impresora en imp_zebra_disp_nov.');
                }
                if ($stmtNovedad->affected_rows < 1) {
                    throw new RuntimeException('No se encontro la impresora en novedades para marcarla como asignada.');
                }
            } finally {
                $stmtNovedad->close();
            }

            $conn->commit();
        } catch (Throwable $e) {
            try {
                $conn->rollback();
            } catch (Throwable $ignored) {
                // noop
            }
            throw $e;
        } finally {
            $conn->close();
        }
    }

    public function actualizarFechaCapacitacionPorCodigo(string $codigoEda, string $fecha): bool
    {
        $codigoEda = trim($codigoEda);
        if ($codigoEda === '') {
            throw new RuntimeException('El codigo EDA es obligatorio para actualizar fecha de capacitacion.');
        }

        $fecha = trim($fecha);
        if ($fecha === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) !== 1 || strtotime($fecha) === false) {
            throw new RuntimeException('La fecha de capacitacion debe estar en formato YYYY-MM-DD.');
        }

        $source = $this->resolveSourceByCodigo($codigoEda);
        if ($source === null) {
            throw new RuntimeException('Código debe terminar en -A o -Z');
        }

        $codigoNormalizado = $this->normalizeCodigoForLookup($codigoEda, $source);
        $table = $source === 'zebra' ? 'dispositivos_zebra' : 'dispositivos_sesdii';

        $config = $this->loadConfig();
        $conn = $this->openConnection($config);

        try {
            $targetColumns = [];
            $fechaCapEdaColumn = $this->firstExistingColumn($conn, $table, ['fecha_capacitacion_eda', 'fecha_capacitacion']);
            if ($fechaCapEdaColumn !== null && $fechaCapEdaColumn !== '') {
                $targetColumns[] = $fechaCapEdaColumn;
            }

            $fechaCapImpColumn = $this->firstExistingColumn($conn, $table, ['fecha_capacitacion_impresora', 'fecha_capacitacion']);
            if ($fechaCapImpColumn !== null && $fechaCapImpColumn !== '') {
                $targetColumns[] = $fechaCapImpColumn;
            }

            $targetColumns = array_values(array_unique($targetColumns));
            if (count($targetColumns) === 0) {
                return false;
            }

            $setParts = [];
            foreach ($targetColumns as $column) {
                $setParts[] = $column . ' = ?';
            }

            $sql = "
                UPDATE $table
                SET " . implode(', ', $setParts) . "
                WHERE REPLACE(UPPER(TRIM(cod_eda)), ' ', '') = ?
                ORDER BY id DESC
                LIMIT 1
            ";

            $stmt = $conn->prepare($sql);
            if ($stmt === false) {
                throw new RuntimeException('No fue posible preparar la actualizacion de fecha de capacitacion.');
            }

            if (count($targetColumns) === 1) {
                $stmt->bind_param('ss', $fecha, $codigoNormalizado);
            } elseif (count($targetColumns) === 2) {
                $stmt->bind_param('sss', $fecha, $fecha, $codigoNormalizado);
            } else {
                throw new RuntimeException('No fue posible resolver columnas de fecha de capacitacion para actualizar.');
            }

            if (!$stmt->execute()) {
                throw new RuntimeException('Fallo al actualizar la fecha de capacitacion en inventario.');
            }

            $stmt->close();
            return true;
        } finally {
            $conn->close();
        }
    }

    private function resolveSourceByCodigo(string $codigoEda): ?string
    {
        $normalized = function_exists('mb_strtoupper') ? mb_strtoupper(trim($codigoEda)) : strtoupper(trim($codigoEda));
        $compact = str_replace(' ', '', $normalized);

        if (preg_match('/-?A$/', $compact) === 1) {
            return 'sesdii';
        }
        if (preg_match('/-?Z$/', $compact) === 1) {
            return 'zebra';
        }
        return null;
    }

    private function normalizeCodigoForLookup(string $codigoEda, string $source): string
    {
        $upper = function_exists('mb_strtoupper') ? mb_strtoupper(trim($codigoEda)) : strtoupper(trim($codigoEda));
        $compact = str_replace(' ', '', $upper);

        if ($source === 'sesdii') {
            if (str_ends_with($compact, '-A')) {
                return $this->padNumericEdaCode($compact);
            }
            if (str_ends_with($compact, 'A')) {
                return $this->padNumericEdaCode(substr($compact, 0, -1) . '-A');
            }
        }

        if ($source === 'zebra') {
            if (str_ends_with($compact, '-Z')) {
                return $this->padNumericEdaCode($compact);
            }
            if (str_ends_with($compact, 'Z')) {
                return $this->padNumericEdaCode(substr($compact, 0, -1) . '-Z');
            }
        }

        if ($source === 'sesdii') {
            if (str_ends_with($compact, '-A')) {
                return $this->padNumericEdaCode($compact);
            }
            if (str_ends_with($compact, 'A')) {
                return $this->padNumericEdaCode(substr($compact, 0, -1) . '-A');
            }
        }

        return $this->padNumericEdaCode($compact);
    }

    private function padNumericEdaCode(string $value): string
    {
        $compact = $this->normalizeSimpleCode($value);
        if (preg_match('/^(\d+)-(A|Z)$/', $compact, $m) === 1) {
            return str_pad($m[1], 3, '0', STR_PAD_LEFT) . '-' . $m[2];
        }

        return $compact;
    }

    private function normalizeSimpleCode(string $value): string
    {
        $upper = function_exists('mb_strtoupper') ? mb_strtoupper(trim($value)) : strtoupper(trim($value));
        return str_replace(' ', '', $upper);
    }

    private function resolvePrinterSourceByCodigo(string $codigoImpresora): ?string
    {
        $compact = $this->normalizeSimpleCode($codigoImpresora);
        if (preg_match('/-?B$/', $compact) === 1) {
            return 'sesdii';
        }
        if (preg_match('/^\d+$/', $compact) === 1) {
            return 'zebra';
        }
        return null;
    }

    private function normalizePrinterCodeForLookup(string $codigoImpresora, string $source): string
    {
        $compact = $this->normalizeSimpleCode($codigoImpresora);

        if ($source === 'sesdii') {
            if (str_ends_with($compact, '-B')) {
                return $compact;
            }
            if (str_ends_with($compact, 'B')) {
                return substr($compact, 0, -1) . '-B';
            }
        }

        if ($source === 'zebra') {
            return preg_replace('/\D+/', '', $compact) ?? $compact;
        }

        return $compact;
    }

    private function buildPrinterLookupSql(string $source): string
    {
        if ($source === 'sesdii') {
            return "
                SELECT
                    s.codigo_impresora,
                    s.serial_impresora,
                    s.modelo_impresora,
                    e.estado_nombre AS estado_impresora
                FROM dispositivos_sesdii s
                LEFT JOIN estado e ON s.estado_impresora_id = e.id
                WHERE REPLACE(UPPER(TRIM(s.codigo_impresora)), ' ', '') = ?
                ORDER BY s.id DESC
                LIMIT 1
            ";
        }

        return "
            SELECT
                z.codigo_impresora,
                z.serial_impresora,
                z.modelo_impresora,
                e.estado_nombre AS estado_impresora
            FROM dispositivos_zebra z
            LEFT JOIN estado e ON z.estado_impresora_id = e.id
            WHERE REPLACE(UPPER(TRIM(z.codigo_impresora)), ' ', '') = ?
            ORDER BY z.id DESC
            LIMIT 1
        ";
    }

    private function buildAvailableMovilesSql(string $source, mysqli $conn): string
    {
        $table = $source === 'zebra' ? 'dispositivos_zebra' : 'dispositivos_sesdii';
        $alias = $source === 'zebra' ? 'z' : 's';

        $fechaCapEdaExpr = $this->optionalDateSelectExpr(
            $this->firstExistingColumn($conn, $table, ['fecha_capacitacion_eda', 'fecha_capacitacion']),
            'fecha_capacitacion_eda',
            $alias
        );
        $fechaEntregaEdaExpr = $this->optionalDateSelectExpr(
            $this->firstExistingColumn($conn, $table, ['fecha_entrega_eda', 'fecha_entrega']),
            'fecha_entrega_eda',
            $alias
        );
        $fechaCapImpExpr = $this->optionalDateSelectExpr(
            $this->firstExistingColumn($conn, $table, ['fecha_capacitacion_impresora', 'fecha_capacitacion']),
            'fecha_capacitacion_impresora',
            $alias
        );
        $fechaEntregaImpExpr = $this->optionalDateSelectExpr(
            $this->firstExistingColumn($conn, $table, ['fecha_entrega_impresora', 'fecha_entrega']),
            'fecha_entrega_impresora',
            $alias
        );

        if ($source === 'zebra') {
            return "
                SELECT
                    z.cod_eda,
                    z.serial_eda,
                    COALESCE(
                        NULLIF(TRIM(z.linea_claro), ''),
                        NULLIF(TRIM(z.linea_movistar), '')
                    ) AS numero_simcard,
                    z.modelo,
                    z.codigo_impresora,
                    e.estado_nombre AS estado_eda,
                    ei.estado_nombre AS estado_impresora,
                    $fechaCapEdaExpr,
                    $fechaEntregaEdaExpr,
                    $fechaCapImpExpr,
                    $fechaEntregaImpExpr
                FROM dispositivos_zebra z
                LEFT JOIN estado e ON z.estado_eda_id = e.id
                LEFT JOIN estado ei ON z.estado_impresora_id = ei.id
                WHERE LOWER(TRIM(COALESCE(e.estado_nombre, ''))) IN ('disponible', 'entrega pendiente', 'pendiente entrega')
                ORDER BY z.id DESC
                LIMIT ?
            ";
        }

        return "
            SELECT
                s.cod_eda,
                s.serial_eda,
                COALESCE(
                    NULLIF(TRIM(s.linea_nueva), ''),
                    NULLIF(TRIM(s.serial_sim), '')
                ) AS numero_simcard,
                s.modelo,
                s.codigo_impresora,
                e.estado_nombre AS estado_eda,
                ei.estado_nombre AS estado_impresora,
                $fechaCapEdaExpr,
                $fechaEntregaEdaExpr,
                $fechaCapImpExpr,
                $fechaEntregaImpExpr
            FROM dispositivos_sesdii s
            LEFT JOIN estado e ON s.estado_eda_id = e.id
            LEFT JOIN estado ei ON s.estado_impresora_id = ei.id
            WHERE LOWER(TRIM(COALESCE(e.estado_nombre, ''))) IN ('disponible', 'entrega pendiente', 'pendiente entrega')
            ORDER BY s.id DESC
            LIMIT ?
        ";
    }

    private function firstExistingColumn(mysqli $conn, string $table, array $candidates): ?string
    {
        foreach ($candidates as $column) {
            $sql = "
                SELECT 1
                FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = ?
                  AND COLUMN_NAME = ?
                LIMIT 1
            ";
            $stmt = $conn->prepare($sql);
            if ($stmt === false) {
                continue;
            }

            try {
                $tableName = trim($table);
                $columnName = trim((string)$column);
                $stmt->bind_param('ss', $tableName, $columnName);
                if (!$stmt->execute()) {
                    continue;
                }
                $result = $stmt->get_result();
                if ($result !== false && $result->fetch_assoc()) {
                    return $columnName;
                }
            } finally {
                $stmt->close();
            }
        }

        return null;
    }

    private function optionalDateSelectExpr(?string $column, string $outputAlias, string $tableAlias): string
    {
        if ($column === null || $column === '') {
            return "'' AS $outputAlias";
        }

        return "TRIM(COALESCE($tableAlias.$column, '')) AS $outputAlias";
    }

    private function optionalTextSelectExpr(?string $column, string $outputAlias, string $tableAlias): string
    {
        if ($column === null || $column === '') {
            return "'' AS $outputAlias";
        }

        return "TRIM(COALESCE($tableAlias.$column, '')) AS $outputAlias";
    }

    private function buildAvailableImpresorasSql(string $source): string
    {
        if ($source === 'sesdii') {
            return "
                SELECT
                    s.codigo_impresora,
                    s.serial_impresora,
                    s.modelo_impresora,
                    e.estado_nombre AS estado_impresora
                FROM dispositivos_sesdii s
                LEFT JOIN estado e ON s.estado_impresora_id = e.id
                WHERE LOWER(TRIM(COALESCE(e.estado_nombre, ''))) IN ('disponible', 'entrega pendiente', 'pendiente entrega')
                ORDER BY s.id DESC
                LIMIT ?
            ";
        }

        return "
            SELECT
                z.codigo_impresora,
                z.serial_impresora,
                z.modelo_impresora,
                e.estado_nombre AS estado_impresora
            FROM dispositivos_zebra z
            LEFT JOIN estado e ON z.estado_impresora_id = e.id
            WHERE LOWER(TRIM(COALESCE(e.estado_nombre, ''))) IN ('disponible', 'entrega pendiente', 'pendiente entrega')
            ORDER BY z.id DESC
            LIMIT ?
        ";
    }

    private function buildLookupSql(string $source, mysqli $conn): string
    {
        $table = $source === 'zebra' ? 'dispositivos_zebra' : 'dispositivos_sesdii';
        $alias = $source === 'zebra' ? 'z' : 's';

        $fechaAsignExpr = $this->optionalDateSelectExpr(
            $this->firstExistingColumn($conn, $table, ['fecha_asignacion', 'fecha_entrega_eda', 'fecha_entrega']),
            'fecha_asignacion',
            $alias
        );
        $fechaCapEdaExpr = $this->optionalDateSelectExpr(
            $this->firstExistingColumn($conn, $table, ['fecha_capacitacion_eda', 'fecha_capacitacion']),
            'fecha_capacitacion_eda',
            $alias
        );
        $fechaCapImpExpr = $this->optionalDateSelectExpr(
            $this->firstExistingColumn($conn, $table, ['fecha_capacitacion_impresora', 'fecha_capacitacion']),
            'fecha_capacitacion_impresora',
            $alias
        );
        $placaExpr = $this->optionalTextSelectExpr(
            $this->firstExistingColumn($conn, $table, ['placa_nueva', 'placa_vieja', 'placa']),
            'placa_agente',
            $alias
        );
        $nombreExpr = $this->optionalTextSelectExpr(
            $this->firstExistingColumn($conn, $table, ['nombre_agente']),
            'agente_nombre',
            $alias
        );
        $cedulaExpr = $this->optionalTextSelectExpr(
            $this->firstExistingColumn($conn, $table, ['cedula', 'documento', 'cc']),
            'cedula_agente',
            $alias
        );
        $telefonoExpr = $this->optionalTextSelectExpr(
            $this->firstExistingColumn($conn, $table, ['telefono', 'celular', 'numero_celular']),
            'celular_agente',
            $alias
        );

        if ($source === 'zebra') {
            return "
                SELECT
                    z.cod_eda,
                    z.serial_eda,
                    COALESCE(
                        NULLIF(TRIM(z.linea_claro), ''),
                        NULLIF(TRIM(z.linea_movistar), '')
                    ) AS numero_simcard,
                    z.modelo,
                    $fechaAsignExpr,
                    $fechaCapEdaExpr,
                    $fechaCapImpExpr,
                    $placaExpr,
                    $nombreExpr,
                    $cedulaExpr,
                    $telefonoExpr,
                    z.codigo_impresora,
                    z.serial_impresora,
                    z.modelo_impresora,
                    e.estado_nombre AS estado_eda,
                    ei.estado_nombre AS estado_impresora
                FROM dispositivos_zebra z
                LEFT JOIN estado e ON z.estado_eda_id = e.id
                LEFT JOIN estado ei ON z.estado_impresora_id = ei.id
                WHERE REPLACE(UPPER(TRIM(z.cod_eda)), ' ', '') = ?
                ORDER BY z.id DESC
                LIMIT 1
            ";
        }

        return "
            SELECT
                s.cod_eda,
                s.serial_eda,
                COALESCE(
                    NULLIF(TRIM(s.linea_nueva), ''),
                    NULLIF(TRIM(s.serial_sim), '')
                ) AS numero_simcard,
                s.modelo,
                $fechaAsignExpr,
                $fechaCapEdaExpr,
                $fechaCapImpExpr,
                $placaExpr,
                $nombreExpr,
                $cedulaExpr,
                $telefonoExpr,
                s.codigo_impresora,
                s.serial_impresora,
                s.modelo_impresora,
                e.estado_nombre AS estado_eda,
                ei.estado_nombre AS estado_impresora
            FROM dispositivos_sesdii s
            LEFT JOIN estado e ON s.estado_eda_id = e.id
            LEFT JOIN estado ei ON s.estado_impresora_id = ei.id
            WHERE REPLACE(UPPER(TRIM(s.cod_eda)), ' ', '') = ?
            ORDER BY s.id DESC
            LIMIT 1
        ";
    }

    private function resolveEstadoIdByName(mysqli $conn, array $candidates): ?int
    {
        foreach ($candidates as $candidate) {
            $name = trim((string)$candidate);
            if ($name === '') {
                continue;
            }

            $sql = "
                SELECT id
                FROM estado
                WHERE LOWER(TRIM(COALESCE(estado_nombre, ''))) = LOWER(TRIM(?))
                LIMIT 1
            ";
            $stmt = $conn->prepare($sql);
            if ($stmt === false) {
                continue;
            }

            try {
                $stmt->bind_param('s', $name);
                if (!$stmt->execute()) {
                    continue;
                }
                $result = $stmt->get_result();
                if ($result === false) {
                    continue;
                }
                $row = $result->fetch_assoc();
                if (is_array($row) && isset($row['id'])) {
                    return (int)$row['id'];
                }
            } finally {
                $stmt->close();
            }
        }

        return null;
    }

    private function isEstadoDisponible(string $estado): bool
    {
        $normalized = function_exists('mb_strtolower') ? mb_strtolower(trim($estado)) : strtolower(trim($estado));
        return in_array($normalized, ['disponible', 'entrega pendiente', 'pendiente entrega'], true);
    }

    private function normalizeInventorySource(?string $source): ?string
    {
        if ($source === null) {
            return null;
        }

        $value = $this->normalizeSimpleCode($source);
        if ($value === '') {
            return null;
        }

        if ($value === 'SESDII') {
            return 'sesdii';
        }

        if ($value === 'ZEBRA') {
            return 'zebra';
        }

        return null;
    }

    private function formatEdaCodeForSource(string $codigo, string $source): string
    {
        $compact = $this->normalizeSimpleCode($codigo);
        if ($compact === '') {
            return '';
        }

        if ($source === 'sesdii') {
            if (str_ends_with($compact, '-A')) {
                return $compact;
            }
            if (str_ends_with($compact, 'A')) {
                return substr($compact, 0, -1) . '-A';
            }
            return $compact . '-A';
        }

        if ($source === 'zebra') {
            if (str_ends_with($compact, '-Z')) {
                return $compact;
            }
            if (str_ends_with($compact, 'Z')) {
                return substr($compact, 0, -1) . '-Z';
            }
            return $compact . '-Z';
        }

        return $compact;
    }

    private function formatPrinterCodeForSource(string $codigo, string $source): string
    {
        $compact = $this->normalizeSimpleCode($codigo);
        if ($compact === '') {
            return '';
        }

        if ($source === 'sesdii') {
            if (str_ends_with($compact, '-B')) {
                return $compact;
            }
            if (str_ends_with($compact, 'B')) {
                return substr($compact, 0, -1) . '-B';
            }
            return $compact . '-B';
        }

        if ($source === 'zebra') {
            return preg_replace('/\D+/', '', $compact) ?? $compact;
        }

        return $compact;
    }

    private function loadConfig(): array
    {
        $confPath = $this->resolveConfPath();
        if ($confPath === null) {
            throw new RuntimeException('No se encontro la configuracion de inventarioGCA2. Verifica inventarioGCA2/lib/conf/conf.php.');
        }

        $config = require $confPath;
        if (!is_array($config)) {
            throw new RuntimeException('La configuracion de inventarioGCA2 no es valida.');
        }

        return $config;
    }

    private function resolveConfPath(): ?string
    {
        $candidates = [];
        if (is_string($this->confPath) && trim($this->confPath) !== '') {
            $candidates[] = $this->confPath;
        }

        $projectRoot = dirname(__DIR__);
        $htdocsRoot = dirname($projectRoot);

        $candidates[] = $projectRoot . '/inventarioGCA2/lib/conf/conf.php';
        $candidates[] = $htdocsRoot . '/inventarioGCA2/lib/conf/conf.php';

        foreach ($candidates as $candidate) {
            if (file_exists($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function openConnection(array $config): mysqli
    {
        $server = (string)($config['server'] ?? 'localhost');
        $user = (string)($config['user'] ?? 'root');
        $pass = (string)($config['pass'] ?? '');
        $database = (string)($config['database'] ?? '');
        $port = (int)($config['port'] ?? 3306);
        $charset = (string)($config['charset'] ?? 'utf8mb4');

        if ($database === '') {
            throw new RuntimeException('La base de datos de inventarioGCA2 no esta definida.');
        }

        try {
            $conn = new mysqli($server, $user, $pass, $database, $port);
        } catch (Throwable $e) {
            throw new RuntimeException('No fue posible conectar a inventarioGCA2.', 0, $e);
        }

        if ($conn->connect_errno) {
            throw new RuntimeException('Error de conexion con inventarioGCA2: ' . $conn->connect_error);
        }

        $conn->set_charset($charset !== '' ? $charset : 'utf8mb4');

        return $conn;
    }
}
