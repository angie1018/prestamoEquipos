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
            throw new RuntimeException('El codigo EDA debe terminar en -A (Sesdii) o -Z (Zebra).');
        }
        $codigoNormalizado = $this->normalizeCodigoForLookup($codigoEda, $source);

        $config = $this->loadConfig();
        $conn = $this->openConnection($config);

        try {
            $sql = $this->buildLookupSql($source);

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
                $sql = $this->buildAvailableMovilesSql($itemSource);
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
                return $compact;
            }
            if (str_ends_with($compact, 'A')) {
                return substr($compact, 0, -1) . '-A';
            }
        }

        if ($source === 'zebra') {
            if (str_ends_with($compact, '-Z')) {
                return $compact;
            }
            if (str_ends_with($compact, 'Z')) {
                return substr($compact, 0, -1) . '-Z';
            }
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

    private function buildAvailableMovilesSql(string $source): string
    {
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
                    e.estado_nombre AS estado_eda
                FROM dispositivos_zebra z
                LEFT JOIN estado e ON z.estado_eda_id = e.id
                WHERE LOWER(TRIM(COALESCE(e.estado_nombre, ''))) = 'disponible'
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
                e.estado_nombre AS estado_eda
            FROM dispositivos_sesdii s
            LEFT JOIN estado e ON s.estado_eda_id = e.id
            WHERE LOWER(TRIM(COALESCE(e.estado_nombre, ''))) = 'disponible'
            ORDER BY s.id DESC
            LIMIT ?
        ";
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
                WHERE LOWER(TRIM(COALESCE(e.estado_nombre, ''))) = 'disponible'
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
            WHERE LOWER(TRIM(COALESCE(e.estado_nombre, ''))) = 'disponible'
            ORDER BY z.id DESC
            LIMIT ?
        ";
    }

    private function buildLookupSql(string $source): string
    {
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
                    e.estado_nombre AS estado_eda
                FROM dispositivos_zebra z
                LEFT JOIN estado e ON z.estado_eda_id = e.id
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
                e.estado_nombre AS estado_eda
            FROM dispositivos_sesdii s
            LEFT JOIN estado e ON s.estado_eda_id = e.id
            WHERE REPLACE(UPPER(TRIM(s.cod_eda)), ' ', '') = ?
            ORDER BY s.id DESC
            LIMIT 1
        ";
    }

    private function isEstadoDisponible(string $estado): bool
    {
        $normalized = function_exists('mb_strtolower') ? mb_strtolower(trim($estado)) : strtolower(trim($estado));
        return $normalized === 'disponible';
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
