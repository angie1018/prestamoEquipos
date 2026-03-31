<?php
require_once __DIR__ . '/logicaGuardado/pdf_bootstrap.php';
require_once __DIR__ . '/logicaGuardado/ActaRegistry.php';
require_once __DIR__ . '/logicaGuardado/InventarioLookupService.php';

use PrestamoEquipos\ActaRegistry;
use PrestamoEquipos\InventarioLookupService;
use PrestamoEquipos\PdfFormService;
use function PrestamoEquipos\loadPdfLibraries;

$allowedViews = [
    'asignacion'  => __DIR__ . '/View/PrestamoEquipos/asignacion.php',
    'digitalizacion' => __DIR__ . '/View/DigitalizacionActa/digitalizacion.php',
    'nueva_imp_pst' => __DIR__ . '/View/NuevaImpPst/nueva_imp_pst.php',
    'copias'      => __DIR__ . '/View/CopiasActa/copias.php',
    'capacitacion' => __DIR__ . '/View/Capacitacion/capacitacion.php',
    'devolucion'  => __DIR__ . '/View/DevolucionEquipos/devolucion.php',
    'novedades'   => __DIR__ . '/View/NovedadesEquipos/novedades.php',
    'pdfs'        => __DIR__ . '/View/Reportes/pdfs.php',
    'pendientes'  => __DIR__ . '/View/PendientesInventario/pendientes.php',
];

function normalizeDeviceCode(string $value): string
{
    $upper = function_exists('mb_strtoupper') ? mb_strtoupper(trim($value)) : strtoupper(trim($value));
    return str_replace(' ', '', $upper);
}

function isEstadoProduccion(string $estado): bool
{
    $normalized = function_exists('mb_strtolower') ? mb_strtolower(trim($estado)) : strtolower(trim($estado));
    $normalized = str_replace('ó', 'o', $normalized);
    return str_contains($normalized, 'produccion');
}

function isEstadoPendienteEntrega(string $estado): bool
{
    $normalized = function_exists('mb_strtolower') ? mb_strtolower(trim($estado)) : strtolower(trim($estado));
    return in_array($normalized, ['entrega pendiente', 'pendiente entrega'], true);
}

function hasInventoryDate(string $value): bool
{
    $normalized = trim($value);
    if ($normalized === '') {
        return false;
    }

    return !in_array($normalized, ['0000-00-00', '0000-00-00 00:00:00'], true);
}

function projectRelativePath(string $absoluteOrRelativePath): string
{
    $normalized = str_replace('\\', '/', trim($absoluteOrRelativePath));
    $projectRoot = str_replace('\\', '/', __DIR__);

    if (str_starts_with($normalized, $projectRoot)) {
        $normalized = substr($normalized, strlen($projectRoot));
    }

    return ltrim($normalized, '/');
}

function buildPublicFileUrl(string $relativePath): string
{
    $clean = projectRelativePath($relativePath);
    if ($clean === '') {
        return '';
    }

    $segments = array_values(array_filter(explode('/', $clean), static fn(string $segment): bool => $segment !== ''));
    if (count($segments) === 0) {
        return '';
    }

    return implode('/', array_map('rawurlencode', $segments));
}

function inferSourceFromCodigoEda(string $codigoEda): string
{
    $normalized = normalizeDeviceCode($codigoEda);
    if (preg_match('/-A$/', $normalized) === 1) {
        return 'sesdii';
    }
    if (preg_match('/-Z$/', $normalized) === 1) {
        return 'zebra';
    }
    return 'sin-fuente';
}

function archiveReturnedPdf(string $absolutePath): string
{
    $currentRelative = projectRelativePath($absolutePath);
    if ($currentRelative === '') {
        throw new RuntimeException('No fue posible resolver la ruta del PDF para archivarlo como devuelto.');
    }

    $normalizedRelative = str_replace('\\', '/', $currentRelative);
    $productionPrefix = 'format/output/producción/';
    if (str_starts_with($normalizedRelative, $productionPrefix)) {
        $tail = ltrim(substr($normalizedRelative, strlen($productionPrefix)), '/');
        $targetRelative = 'format/output/devueltos/' . $tail;
    } else {
        $targetRelative = 'format/output/devueltos/' . basename($normalizedRelative);
    }

    $targetRelative = str_replace('\\', '/', $targetRelative);
    $targetAbsolute = __DIR__ . '/' . ltrim($targetRelative, '/');
    $targetDir = dirname($targetAbsolute);
    if (!is_dir($targetDir) && !mkdir($targetDir, 0777, true) && !is_dir($targetDir)) {
        throw new RuntimeException('No fue posible crear la carpeta de devueltos para archivar el PDF.');
    }

    if (str_replace('\\', '/', $absolutePath) === str_replace('\\', '/', $targetAbsolute)) {
        return $targetAbsolute;
    }

    if (file_exists($targetAbsolute)) {
        $info = pathinfo($targetAbsolute);
        $dir = $info['dirname'] ?? $targetDir;
        $name = $info['filename'] ?? 'acta_devuelta';
        $ext = isset($info['extension']) ? ('.' . $info['extension']) : '';
        $targetAbsolute = $dir . '/' . $name . '_' . date('Ymd_His') . $ext;
    }

    if (!@rename($absolutePath, $targetAbsolute)) {
        if (!@copy($absolutePath, $targetAbsolute) || !@unlink($absolutePath)) {
            throw new RuntimeException('No fue posible mover el PDF a la carpeta de devueltos.');
        }
    }

    return $targetAbsolute;
}

function reconcileReturnedProductionPdfs(ActaRegistry $registry): void
{
    foreach ($registry->search('') as $acta) {
        if (!is_array($acta)) {
            continue;
        }

        if (trim((string)($acta['estado'] ?? '')) !== 'devuelto') {
            continue;
        }

        $pdf = trim((string)($acta['pdf'] ?? ''));
        if ($pdf === '' || !str_starts_with(str_replace('\\', '/', $pdf), 'format/output/producción/')) {
            continue;
        }

        $absolute = __DIR__ . '/' . ltrim($pdf, '/');
        if (!file_exists($absolute)) {
            continue;
        }

        try {
            $archivedAbsolute = archiveReturnedPdf($absolute);
            $registry->updatePdfPath((string)($acta['id'] ?? ''), projectRelativePath($archivedAbsolute));
        } catch (Throwable $ignored) {
            // keep request running even if one file cannot be archived
        }
    }
}

function buildPendingAssignmentIndex(ActaRegistry $registry): array
{
    $items = $registry->search('');
    $edaCodes = [];
    $printerCodes = [];

    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }

        $estado = trim((string)($item['estado'] ?? ''));
        $pdf = trim((string)($item['pdf'] ?? ''));
        if ($estado !== 'prestado' || $pdf === '') {
            continue;
        }

        $edaCode = normalizeDeviceCode((string)($item['codigo_eda'] ?? ''));
        if ($edaCode !== '') {
            $edaCodes[$edaCode] = true;
        }

        $printerCode = normalizeDeviceCode((string)($item['codigo_impresora'] ?? ''));
        if ($printerCode !== '') {
            $printerCodes[$printerCode] = true;
        }
    }

    return [
        'eda' => $edaCodes,
        'impresora' => $printerCodes,
    ];
}

function collectPendingInventoryItems(ActaRegistry $registry, InventarioLookupService $lookupService): array
{
    $pendingItems = [];
    foreach ($registry->search('') as $acta) {
        if (!is_array($acta)) {
            continue;
        }
        if (trim((string)($acta['tipo_fecha_documento'] ?? '')) !== 'asignacion') {
            continue;
        }
        if (trim((string)($acta['estado'] ?? '')) !== 'prestado') {
            continue;
        }
        if (trim((string)($acta['pdf'] ?? '')) === '') {
            continue;
        }

        $edaCode = trim((string)($acta['codigo_eda'] ?? ''));
        if ($edaCode === '') {
            continue;
        }

        $stillDisponible = false;
        try {
            $equipo = $lookupService->buscarMovilPorCodigo($edaCode);
            if (
                $equipo !== null
                && ($equipo['disponible'] ?? false) === true
                && !isEstadoProduccion((string)($equipo['estado_eda'] ?? ''))
            ) {
                $stillDisponible = true;
            }
        } catch (Throwable $ignored) {
            // skip devices that fail lookup (e.g. unknown format)
        }

        if (!$stillDisponible) {
            continue;
        }

        $pendingItems[] = [
            'codigo_eda'              => $edaCode,
            'numero_serie'            => (string)($acta['numero_serie'] ?? ''),
            'modelo_equipo'           => (string)($acta['modelo_equipo'] ?? ''),
            'placa'                   => (string)($acta['placa'] ?? ''),
            'agente'                  => (string)($acta['agente'] ?? ''),
            'cedula'                  => (string)($acta['cedula'] ?? ''),
            'codigo_impresora'        => (string)($acta['codigo_impresora'] ?? ''),
            'numero_serie_impresora'  => (string)($acta['numero_serie_impresora'] ?? ''),
            'modelo_impresora'        => (string)($acta['modelo_impresora'] ?? ''),
            'created_at'              => (string)($acta['created_at'] ?? ''),
            'acta_id'                 => (string)($acta['id'] ?? ''),
        ];
    }

    return $pendingItems;
}

$apiAction = trim((string)($_GET['api'] ?? ''));
if ($apiAction === 'equipo_por_codigo') {
    header('Content-Type: application/json; charset=utf-8');

    try {
        $codigoEda = trim((string)($_GET['codigo_eda'] ?? ''));
        if ($codigoEda === '') {
            http_response_code(422);
            echo json_encode([
                'ok' => false,
                'message' => 'Debes indicar un codigo EDA.',
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        $lookupService = new InventarioLookupService();
        $equipo = $lookupService->buscarMovilPorCodigo($codigoEda);

        if ($equipo === null) {
            echo json_encode([
                'ok' => true,
                'found' => false,
                'message' => '0 resultados.',
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        $registry = new ActaRegistry();
        $pendingIndex = buildPendingAssignmentIndex($registry);
        $equipoCode = normalizeDeviceCode((string)($equipo['codigo_eda'] ?? $codigoEda));
        $pendingInventorySync = isset($pendingIndex['eda'][$equipoCode])
            && (($equipo['disponible'] ?? false) === true)
            && !isEstadoProduccion((string)($equipo['estado_eda'] ?? ''));

        if ($pendingInventorySync) {
            $equipo['disponible'] = false;
            $equipo['pendiente_cambios_inventario'] = true;
            $equipo['mensaje_disponibilidad'] = 'Pendiente cambios en el inventario';
        }

        $latestActa = null;
        foreach ($registry->search($codigoEda) as $actaItem) {
            if (!is_array($actaItem)) {
                continue;
            }
            $sameCode = normalizeDeviceCode((string)($actaItem['codigo_eda'] ?? '')) === $equipoCode;
            if ($sameCode) {
                $latestActa = $actaItem;
                break;
            }
        }

        $equipo['placa_agente'] = trim((string)($equipo['placa_agente'] ?? ''));
        $equipo['agente_nombre'] = trim((string)($equipo['agente_nombre'] ?? ''));
        $equipo['nombres_agente'] = trim((string)($equipo['nombres_agente'] ?? ''));
        $equipo['apellidos_agente'] = trim((string)($equipo['apellidos_agente'] ?? ''));
        $equipo['cedula_agente'] = trim((string)($equipo['cedula_agente'] ?? ''));
        $equipo['celular_agente'] = trim((string)($equipo['celular_agente'] ?? ''));
        $equipo['empresa_unidad_agente'] = trim((string)($equipo['empresa_unidad_agente'] ?? ''));
        $equipo['direccion_agente'] = trim((string)($equipo['direccion_agente'] ?? ''));
        $equipo['fecha_asignacion'] = trim((string)($equipo['fecha_asignacion'] ?? ''));

        if (is_array($latestActa)) {
            if ($equipo['placa_agente'] === '') {
                $equipo['placa_agente'] = trim((string)($latestActa['placa'] ?? ''));
            }

            if ($equipo['agente_nombre'] === '') {
                $equipo['agente_nombre'] = trim((string)($latestActa['agente'] ?? ''));
            }

            if ($equipo['nombres_agente'] === '') {
                $equipo['nombres_agente'] = trim((string)($latestActa['nombres'] ?? ''));
            }
            if ($equipo['apellidos_agente'] === '') {
                $equipo['apellidos_agente'] = trim((string)($latestActa['apellidos'] ?? ''));
            }
            if ($equipo['cedula_agente'] === '') {
                $equipo['cedula_agente'] = trim((string)($latestActa['cedula'] ?? ''));
            }
            if ($equipo['celular_agente'] === '') {
                $equipo['celular_agente'] = trim((string)($latestActa['celular'] ?? ''));
            }
            if ($equipo['empresa_unidad_agente'] === '') {
                $equipo['empresa_unidad_agente'] = trim((string)($latestActa['empresa_unidad'] ?? 'Secretaría de Movilidad'));
            }
            if ($equipo['direccion_agente'] === '') {
                $equipo['direccion_agente'] = trim((string)($latestActa['direccion'] ?? ''));
            }

            if ($equipo['fecha_asignacion'] === '') {
                $createdAt = trim((string)($latestActa['created_at'] ?? ''));
                $ts = $createdAt !== '' ? strtotime($createdAt) : false;
                if ($ts !== false) {
                    $equipo['fecha_asignacion'] = date('Y-m-d', $ts);
                }
            }
        }

        echo json_encode([
            'ok' => true,
            'found' => true,
            'data' => $equipo,
            'pending_inventory_sync' => $pendingInventorySync,
            'pending_message' => $pendingInventorySync ? 'Pendiente cambios en el inventario' : '',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode([
            'ok' => false,
            'message' => $e->getMessage(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

if ($apiAction === 'impresora_por_codigo') {
    header('Content-Type: application/json; charset=utf-8');

    try {
        $codigoImpresora = trim((string)($_GET['codigo_impresora'] ?? ''));
        if ($codigoImpresora === '') {
            http_response_code(422);
            echo json_encode([
                'ok' => false,
                'message' => 'Debes indicar un codigo de impresora.',
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        $lookupService = new InventarioLookupService();
        $impresora = $lookupService->buscarImpresoraPorCodigo($codigoImpresora);

        if ($impresora === null) {
            echo json_encode([
                'ok' => true,
                'found' => false,
                'message' => 'No se encontro una impresora para el codigo indicado.',
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        $registry = new ActaRegistry();
        $pendingIndex = buildPendingAssignmentIndex($registry);
        $printerCode = normalizeDeviceCode((string)($impresora['codigo_impresora'] ?? $codigoImpresora));
        $pendingInventorySync = isset($pendingIndex['impresora'][$printerCode])
            && (($impresora['disponible'] ?? false) === true)
            && !isEstadoProduccion((string)($impresora['estado_impresora'] ?? ''));

        if ($pendingInventorySync) {
            $impresora['disponible'] = false;
            $impresora['pendiente_cambios_inventario'] = true;
            $impresora['mensaje_disponibilidad'] = 'Pendiente cambios en el inventario';
        }

        echo json_encode([
            'ok' => true,
            'found' => true,
            'data' => $impresora,
            'pending_inventory_sync' => $pendingInventorySync,
            'pending_message' => $pendingInventorySync ? 'Pendiente cambios en el inventario' : '',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode([
            'ok' => false,
            'message' => $e->getMessage(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

if ($apiAction === 'equipos_disponibles') {
    header('Content-Type: application/json; charset=utf-8');

    try {
        $source = trim((string)($_GET['source'] ?? ''));
        if (!in_array($source, ['', 'sesdii', 'zebra'], true)) {
            http_response_code(422);
            echo json_encode([
                'ok' => false,
                'message' => 'La fuente indicada no es valida.',
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        $limit = (int)($_GET['limit'] ?? 60);
        $lookupService = new InventarioLookupService();
        $items = $lookupService->listarMovilesDisponibles($source !== '' ? $source : null, $limit);

        $registry = new ActaRegistry();
        $pendingIndex = buildPendingAssignmentIndex($registry);
        $filteredItems = [];
        $pendingEntregaItems = [];
        $pendingInventorySyncCount = 0;

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $code = normalizeDeviceCode((string)($item['codigo_eda'] ?? ''));
            $isPending = $code !== ''
                && isset($pendingIndex['eda'][$code])
                && (($item['disponible'] ?? false) === true)
                && !isEstadoProduccion((string)($item['estado_eda'] ?? ''));

            if ($isPending) {
                $pendingInventorySyncCount++;
                continue;
            }

            if (isEstadoPendienteEntrega((string)($item['estado_eda'] ?? ''))) {
                $codigoImpresoraAsociada = trim((string)($item['codigo_impresora_asociada'] ?? ''));
                $estadoImpresoraAsociada = (string)($item['estado_impresora_asociada'] ?? '');
                $hasFechaCapEda = hasInventoryDate((string)($item['fecha_capacitacion_eda'] ?? ''));
                $hasFechaEntEda = hasInventoryDate((string)($item['fecha_entrega_eda'] ?? ''));
                $hasFechaCapImp = hasInventoryDate((string)($item['fecha_capacitacion_impresora'] ?? ''));
                $hasFechaEntImp = hasInventoryDate((string)($item['fecha_entrega_impresora'] ?? ''));

                if (
                    $codigoImpresoraAsociada !== ''
                    && isEstadoPendienteEntrega($estadoImpresoraAsociada)
                    && !$hasFechaCapEda
                    && !$hasFechaEntEda
                    && !$hasFechaCapImp
                    && !$hasFechaEntImp
                ) {
                    $pendingEntregaItems[] = $item;
                }
                continue;
            }

            $filteredItems[] = $item;
        }

        echo json_encode([
            'ok' => true,
            'items' => $filteredItems,
            'pending_entrega_items' => $pendingEntregaItems,
            'count' => count($filteredItems),
            'pending_entrega_count' => count($pendingEntregaItems),
            'pending_inventory_sync_count' => $pendingInventorySyncCount,
            'pending_message' => $pendingInventorySyncCount > 0 ? 'Pendiente cambios en el inventario' : '',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode([
            'ok' => false,
            'message' => $e->getMessage(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

if ($apiAction === 'impresoras_disponibles') {
    header('Content-Type: application/json; charset=utf-8');

    try {
        $source = trim((string)($_GET['source'] ?? ''));
        if (!in_array($source, ['', 'sesdii', 'zebra'], true)) {
            http_response_code(422);
            echo json_encode([
                'ok' => false,
                'message' => 'La fuente indicada no es valida.',
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        $limit = (int)($_GET['limit'] ?? 60);
        $lookupService = new InventarioLookupService();
        $items = $lookupService->listarImpresorasDisponibles($source !== '' ? $source : null, $limit);

        $registry = new ActaRegistry();
        $pendingIndex = buildPendingAssignmentIndex($registry);
        $filteredItems = [];
        $pendingEntregaItems = [];
        $pendingInventorySyncCount = 0;

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $code = normalizeDeviceCode((string)($item['codigo_impresora'] ?? ''));
            $isPending = $code !== ''
                && isset($pendingIndex['impresora'][$code])
                && (($item['disponible'] ?? false) === true)
                && !isEstadoProduccion((string)($item['estado_impresora'] ?? ''));

            if ($isPending) {
                $pendingInventorySyncCount++;
                continue;
            }

            if (isEstadoPendienteEntrega((string)($item['estado_impresora'] ?? ''))) {
                $pendingEntregaItems[] = $item;
                continue;
            }

            $filteredItems[] = $item;
        }

        echo json_encode([
            'ok' => true,
            'items' => $filteredItems,
            'pending_entrega_items' => $pendingEntregaItems,
            'count' => count($filteredItems),
            'pending_entrega_count' => count($pendingEntregaItems),
            'pending_inventory_sync_count' => $pendingInventorySyncCount,
            'pending_message' => $pendingInventorySyncCount > 0 ? 'Pendiente cambios en el inventario' : '',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode([
            'ok' => false,
            'message' => $e->getMessage(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

if ($apiAction === 'impresoras_novedad_pst') {
    header('Content-Type: application/json; charset=utf-8');

    try {
        $limit = (int)($_GET['limit'] ?? 200);
        $lookupService = new InventarioLookupService();
        $items = $lookupService->listarImpresorasZebraNovedad($limit);

        echo json_encode([
            'ok' => true,
            'items' => $items,
            'count' => count($items),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode([
            'ok' => false,
            'message' => $e->getMessage(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

if ($apiAction === 'pendientes_inventario') {
    header('Content-Type: application/json; charset=utf-8');

    try {
        $registry = new ActaRegistry();
        $lookupService = new InventarioLookupService();
        $pendingItems = collectPendingInventoryItems($registry, $lookupService);

        echo json_encode([
            'ok' => true,
            'items' => $pendingItems,
            'count' => count($pendingItems),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode([
            'ok' => false,
            'message' => $e->getMessage(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

$actaSearchQuery = (string)($_GET['q'] ?? '');
$actaSearchYear = trim((string)($_GET['year'] ?? ''));
$actaSearchMonth = trim((string)($_GET['month'] ?? ''));
$actaResults = [];
$actaYears = [];
$actaMonths = [];
$groupedActaResults = [];

if (loadPdfLibraries()) {
    $registry = new ActaRegistry();
    reconcileReturnedProductionPdfs($registry);
    $activeView = (string)($_GET['view'] ?? '');
    $searchResults = $registry->search($actaSearchQuery);
    foreach ($searchResults as $acta) {
        $year = $registry->extractYear($acta);
        if (!in_array($year, $actaYears, true)) {
            $actaYears[] = $year;
        }

        $month = $registry->extractMonth($acta);
        if (preg_match('/^\d{2}$/', $month) === 1 && !in_array($month, $actaMonths, true)) {
            $actaMonths[] = $month;
        }
    }
    usort(
        $actaYears,
        static fn(string $a, string $b): int => is_numeric($a) && is_numeric($b)
            ? ((int)$b <=> (int)$a)
            : strcmp($a, $b)
    );
    sort($actaMonths, SORT_NATURAL);

    $matchesYear = static function (array $acta) use ($registry, $actaSearchYear): bool {
        if ($actaSearchYear === '' || $actaSearchYear === 'todos') {
            return true;
        }
        return $registry->extractYear($acta) === $actaSearchYear;
    };

    $matchesMonth = static function (array $acta) use ($registry, $actaSearchMonth): bool {
        if ($actaSearchMonth === '' || $actaSearchMonth === 'todos') {
            return true;
        }
        return $registry->extractMonth($acta) === $actaSearchMonth;
    };

    if ($activeView === 'devolucion') {
        $actaResults = array_values(array_filter(
            $searchResults,
            static fn(array $acta): bool => (($acta['estado'] ?? '') === 'prestado') && $matchesYear($acta)
        ));
    } elseif ($activeView === 'novedades') {
        $service = new PdfFormService();
        $actaResults = [];
        $seenNovedadesCodes = [];
        foreach ($searchResults as $acta) {
            if (!is_array($acta)) {
                continue;
            }
            if (($acta['estado'] ?? '') !== 'prestado') {
                continue;
            }
            if (($acta['tipo_fecha_documento'] ?? '') !== 'asignacion') {
                continue;
            }
            if (!$matchesYear($acta) || !$matchesMonth($acta)) {
                continue;
            }

            $codeKey = normalizeDeviceCode((string)($acta['codigo_eda'] ?? ''));
            if ($codeKey !== '' && isset($seenNovedadesCodes[$codeKey])) {
                continue;
            }

            if ($codeKey !== '') {
                $seenNovedadesCodes[$codeKey] = true;
            }
            $actaResults[] = $acta;
        }

        foreach ($actaResults as &$actaItem) {
            $baseObservacion = trim((string)($actaItem['observaciones_inicial'] ?? ''));
            $existingNovedades = array_values(array_filter(
                is_array($actaItem['novedades'] ?? null) ? $actaItem['novedades'] : [],
                static fn($row): bool => is_array($row) && trim((string)($row['detalle'] ?? '')) !== ''
            ));
            $usedRows = $service->countUsedRowsPrestamoObservaciones($baseObservacion, $existingNovedades);
            $actaItem['used_rows_observaciones'] = $usedRows;
            $actaItem['remaining_rows_observaciones'] = max(0, 5 - $usedRows);
        }
        unset($actaItem);
    } elseif ($activeView === 'pdfs') {
        $actaResults = array_values(array_filter(
            $searchResults,
            static fn(array $acta): bool => $matchesYear($acta) && $matchesMonth($acta)
        ));
    } elseif ($activeView === 'copias') {
        $actaResults = array_values(array_filter(
            $searchResults,
            static fn(array $acta): bool => (($acta['estado'] ?? '') === 'prestado')
                && !((bool)($acta['es_copia'] ?? false))
                && $matchesYear($acta)
                && $matchesMonth($acta)
        ));
    }

    foreach ($actaResults as $acta) {
        $year = $registry->extractYear($acta);
        if (!isset($groupedActaResults[$year])) {
            $groupedActaResults[$year] = [];
        }
        $groupedActaResults[$year][] = $acta;
    }
}

// ── Pendientes de inventario (server-side data for navbar + pendientes view) ─
$pendingNavbarCount = 0;
$pendientesItems = [];
try {
    $pendReg = new ActaRegistry();
    $pendLookup = new InventarioLookupService();
    $allPendingItems = collectPendingInventoryItems($pendReg, $pendLookup);
    $pendingNavbarCount = count($allPendingItems);
    if (trim((string)($_GET['view'] ?? '')) === 'pendientes') {
        $pendientesItems = $allPendingItems;
    }
} catch (Throwable $ignored) {
    // DB not configured or registry unreadable — keep navbar count at 0
}
// ────────────────────────────────────────────────────────────────────────────

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formType = (string)($_POST['form_type'] ?? '');
    $viewFromForm = match ($formType) {
        'digitalizacion_acta' => 'digitalizacion',
        'nueva_imp_pst' => 'nueva_imp_pst',
        'copia_acta' => 'copias',
        'capacitacion_manual' => 'capacitacion',
        'devolucion' => 'devolucion',
        'novedades' => 'novedades',
        default => 'asignacion',
    };

    try {
        $extraPdfPaths = [];
        if (!loadPdfLibraries()) {
            throw new RuntimeException('No se encontro vendor/autoload.php. Ejecuta composer install.');
        }

        $service = new PdfFormService();
        $registry = new ActaRegistry();

        if ($formType === 'devolucion') {
            $actaId = (string)($_POST['acta_id'] ?? '');
            $acta = $registry->findById($actaId);
            if ($acta === null || empty($acta['pdf'])) {
                throw new RuntimeException('Debes seleccionar un acta valida para registrar la devolucion.');
            }

            $devolucionMovil = (array)($_POST['devolucion_movil'] ?? []);
            $devolucionImpresora = (array)($_POST['devolucion_impresora'] ?? []);
            $firmasData = (array)($_POST['firmas'] ?? []);

            $estadoMovil = trim((string)($devolucionMovil['estado_devolucion'] ?? ''));
            if ($estadoMovil === '') {
                throw new RuntimeException('Debes seleccionar el estado de devolucion del dispositivo movil.');
            }
            if (!in_array($estadoMovil, ['Bueno', 'Malo'], true)) {
                throw new RuntimeException('El estado de devolucion del dispositivo movil no es valido.');
            }

            $estadoImpresora = trim((string)($devolucionImpresora['estado_devolucion'] ?? ''));
            if ($estadoImpresora === '') {
                throw new RuntimeException('Debes seleccionar el estado de devolucion de la impresora.');
            }
            if (!in_array($estadoImpresora, ['Bueno', 'Malo'], true)) {
                throw new RuntimeException('El estado de devolucion de la impresora no es valido.');
            }

            if (trim((string)($firmasData['firma_recibe'] ?? '')) === '' || trim((string)($firmasData['firma_entrega'] ?? '')) === '') {
                throw new RuntimeException('Las dos firmas son obligatorias en devolucion.');
            }

            $absoluteActaPath = __DIR__ . '/' . ltrim((string)$acta['pdf'], '/');
            if (!file_exists($absoluteActaPath)) {
                throw new RuntimeException('No se encontro el PDF del acta seleccionada.');
            }

            $filePath = $service->generateDevolucion($_POST, $absoluteActaPath);
            $archivedPath = archiveReturnedPdf($filePath);
            $archivedRelative = projectRelativePath($archivedPath);
            $registry->markReturned((string)$acta['id'], $archivedRelative);
            $filePath = $archivedPath;
        } elseif ($formType === 'copia_acta') {
            $actaId      = trim((string)($_POST['acta_id'] ?? ''));
            $motivoCopia = trim((string)($_POST['copia']['observacion'] ?? ''));

            if ($actaId === '') {
                throw new RuntimeException('Debes seleccionar un acta origen para generar la copia.');
            }

            $actaOrigen = $registry->findById($actaId);
            if ($actaOrigen === null) {
                throw new RuntimeException('No se encontro el acta origen seleccionada.');
            }
            if (trim((string)($actaOrigen['estado'] ?? '')) !== 'prestado') {
                throw new RuntimeException('Solo puedes crear copias de actas actualmente asignadas.');
            }

            $sourcePdfRelative = trim((string)($actaOrigen['pdf'] ?? ''));
            if ($sourcePdfRelative === '') {
                throw new RuntimeException('El acta origen no tiene PDF asociado para generar copia.');
            }
            $sourcePdfAbsolute = __DIR__ . '/' . ltrim($sourcePdfRelative, '/');
            if (!file_exists($sourcePdfAbsolute)) {
                throw new RuntimeException('No se encontro el PDF origen en disco para generar la copia.');
            }

            // Validate devolucion data required to close the original
            $devMovilPost     = (array)($_POST['devolucion_movil']     ?? []);
            $devImpresoraPost = (array)($_POST['devolucion_impresora'] ?? []);
            $firmasPost       = (array)($_POST['firmas']               ?? []);

            $estadoMovil = trim((string)($devMovilPost['estado_devolucion'] ?? ''));
            if ($estadoMovil === '') {
                throw new RuntimeException('Debes seleccionar el estado de devolucion del dispositivo movil.');
            }
            if (!in_array($estadoMovil, ['Bueno', 'Malo'], true)) {
                throw new RuntimeException('El estado de devolucion del dispositivo movil no es valido.');
            }
            $estadoImpresora = trim((string)($devImpresoraPost['estado_devolucion'] ?? ''));
            if ($estadoImpresora === '') {
                throw new RuntimeException('Debes seleccionar el estado de devolucion de la impresora.');
            }
            if (!in_array($estadoImpresora, ['Bueno', 'Malo'], true)) {
                throw new RuntimeException('El estado de devolucion de la impresora no es valido.');
            }
            if (trim((string)($firmasPost['firma_recibe'] ?? '')) === '' || trim((string)($firmasPost['firma_entrega'] ?? '')) === '') {
                throw new RuntimeException('Las dos firmas son obligatorias para cerrar el acta original.');
            }

            // Date/time for the copy PDF
            $fechaDoc = trim((string)($actaOrigen['fecha_documento'] ?? ''));
            $horaDoc  = trim((string)($actaOrigen['hora_documento']  ?? ''));
            if ($fechaDoc === '' || $horaDoc === '') {
                $createdAt = trim((string)($actaOrigen['created_at'] ?? ''));
                $ts = $createdAt !== '' ? strtotime($createdAt) : false;
                if ($ts !== false) {
                    $fechaDoc = date('Y-m-d', $ts);
                    $horaDoc  = date('H:i',   $ts);
                } else {
                    $fechaDoc = date('Y-m-d');
                    $horaDoc  = '00:00';
                }
            }
            $manualDate = false;

            $codigoEda = (string)($actaOrigen['codigo_eda'] ?? '');
            $fuente    = inferSourceFromCodigoEda($codigoEda);
            $placa     = (string)($actaOrigen['placa']  ?? '');
            $agente    = (string)($actaOrigen['agente'] ?? '');

            // 1. Generate the new copy PDF (clean observations)
            $outputPath   = $service->buildPrestamoCopyPath($codigoEda, $fuente, $placa, $agente);
            $copyFilePath = $service->generatePrestamoCopyFromExisting($sourcePdfAbsolute, $outputPath, $fechaDoc, $horaDoc, $motivoCopia);

            // 2. Register copy as the new active acta (estado: prestado)
            $copyRelativePdf = projectRelativePath($copyFilePath);
            $registry->registerCopyFromActa($actaOrigen, $copyRelativePdf, $motivoCopia, $fechaDoc, $horaDoc, $manualDate);

            // 3. Close the original via devolucion
            $devPost = [
                'devolucion_movil'     => array_merge($devMovilPost, [
                    'fecha' => date('Y-m-d'),
                    'hora'  => date('H:i'),
                ]),
                'devolucion_impresora' => $devImpresoraPost,
                'devolucion'           => ['observaciones' => 'Se cierra acta - continuacion en nueva copia sin novedad en el equipo'],
                'check_movil'          => (array)($_POST['check_movil']     ?? []),
                'check_impresora'      => (array)($_POST['check_impresora'] ?? []),
                'firmas'               => $firmasPost,
                'novedades'            => [],
            ];
            $devolucionFilePath = $service->generateDevolucion($devPost, $sourcePdfAbsolute);
            $archivedOriginal   = archiveReturnedPdf($devolucionFilePath);
            $archivedRelative   = projectRelativePath($archivedOriginal);
            $registry->markReturned((string)$actaOrigen['id'], $archivedRelative);

            // Open both PDFs: copy = primary tab, original devuelto = secondary tab
            $extraPdfPaths[] = $archivedOriginal;
            $filePath = $copyFilePath;
        } elseif ($formType === 'novedades') {
            $actaId = (string)($_POST['acta_id'] ?? '');
            $acta = $registry->findById($actaId);
            if ($acta === null || empty($acta['pdf'])) {
                throw new RuntimeException('Debes seleccionar un acta valida para registrar la novedad.');
            }
            if (($acta['estado'] ?? '') !== 'prestado') {
                throw new RuntimeException('Solo puedes registrar novedades en equipos actualmente asignados.');
            }

            $absoluteActaPath = __DIR__ . '/' . ltrim((string)$acta['pdf'], '/');
            if (!file_exists($absoluteActaPath)) {
                throw new RuntimeException('No se encontro el PDF del acta seleccionada.');
            }

            $filledNovedades = array_values(array_filter(
                (array)($_POST['novedades'] ?? []),
                static fn($row): bool => is_array($row) && trim((string)($row['detalle'] ?? '')) !== ''
            ));
            if (count($filledNovedades) === 0) {
                throw new RuntimeException('Debes diligenciar una novedad.');
            }
            if (count($filledNovedades) > 1) {
                throw new RuntimeException('Solo se permite una novedad por registro.');
            }

            $incomingNovedad = $filledNovedades[0];
            if (trim((string)($incomingNovedad['firma'] ?? '')) === '') {
                throw new RuntimeException('La firma del asignado es obligatoria para registrar la novedad.');
            }
            $incomingNovedades = [$incomingNovedad];

            $existingNovedades = array_values(array_filter(
                is_array($acta['novedades'] ?? null) ? $acta['novedades'] : [],
                static fn($row): bool => is_array($row) && trim((string)($row['detalle'] ?? '')) !== ''
            ));
            $baseObservacion = trim((string)($acta['observaciones_inicial'] ?? ''));

            $maxNovedades = 5;
            $usedRows = $service->countUsedRowsPrestamoObservaciones($baseObservacion, $existingNovedades);
            if ($usedRows >= $maxNovedades) {
                throw new RuntimeException('Esta acta ya completo las 5 filas de observaciones. No se pueden agregar mas novedades.');
            }
            $projectedRows = $service->countUsedRowsPrestamoObservaciones(
                $baseObservacion,
                array_merge($existingNovedades, $incomingNovedades)
            );
            if ($projectedRows > $maxNovedades) {
                $restantes = $maxNovedades - $usedRows;
                throw new RuntimeException('Solo tienes ' . $restantes . ' fila(s) disponible(s) en observaciones para esta acta.');
            }

            $registry->appendNovedades((string)$acta['id'], $incomingNovedades);
            $filePath = $service->appendNovedadesToPrestamoObservaciones($incomingNovedades, $absoluteActaPath, $usedRows);
        } elseif ($formType === 'nueva_imp_pst') {
            $pstData = (array)($_POST['pst'] ?? []);
            $firmasData = (array)($_POST['firmas'] ?? []);
            $codigoEda = trim((string)($pstData['codigo_eda'] ?? ''));
            $codigoImpresoraNueva = trim((string)($pstData['codigo_impresora_nueva'] ?? ''));

            if ($codigoEda === '') {
                throw new RuntimeException('El codigo EDA es obligatorio para consultar el reemplazo.');
            }
            if ($codigoImpresoraNueva === '') {
                throw new RuntimeException('Debes seleccionar una impresora de novedades para el reemplazo.');
            }
            if (trim((string)($firmasData['firma_recibe'] ?? '')) === '' || trim((string)($firmasData['firma_entrega'] ?? '')) === '') {
                throw new RuntimeException('Las dos firmas son obligatorias para generar el reemplazo de impresora PST.');
            }

            $lookupService = new InventarioLookupService();
            $equipoInventario = $lookupService->buscarMovilPorCodigo($codigoEda);
            if ($equipoInventario === null) {
                throw new RuntimeException('No se encontro el equipo en inventario para el codigo EDA indicado.');
            }

            $fuenteEda = trim((string)($equipoInventario['fuente'] ?? ''));
            if ($fuenteEda !== 'zebra') {
                throw new RuntimeException('Nueva imp (PST) solo esta habilitado para equipos Zebra.');
            }

            $impresoraNovedad = $lookupService->buscarImpresoraZebraNovedadPorCodigo($codigoImpresoraNueva);
            if ($impresoraNovedad === null) {
                throw new RuntimeException('La impresora seleccionada no existe en la tabla de novedades.');
            }

            $actaActiva = null;
            foreach ($registry->search($codigoEda) as $candidateActa) {
                if (!is_array($candidateActa)) {
                    continue;
                }
                $sameCode = normalizeDeviceCode((string)($candidateActa['codigo_eda'] ?? '')) === normalizeDeviceCode($codigoEda);
                if ($sameCode && trim((string)($candidateActa['estado'] ?? '')) === 'prestado') {
                    $actaActiva = $candidateActa;
                    break;
                }
            }

            if (!is_array($actaActiva)) {
                throw new RuntimeException('No se encontro un acta activa en estado prestado para ese codigo EDA.');
            }

            $codigoImpresoraActual = trim((string)($actaActiva['codigo_impresora'] ?? ($equipoInventario['codigo_impresora_asociada'] ?? '')));
            if (
                $codigoImpresoraActual !== ''
                && normalizeDeviceCode($codigoImpresoraActual) === normalizeDeviceCode((string)($impresoraNovedad['codigo_impresora'] ?? ''))
            ) {
                throw new RuntimeException('La impresora seleccionada ya es la impresora actual del equipo.');
            }

            $nombres = trim((string)($equipoInventario['nombres_agente'] ?? ''));
            $apellidos = trim((string)($equipoInventario['apellidos_agente'] ?? ''));
            if ($nombres === '') {
                $nombres = trim((string)($actaActiva['nombres'] ?? ''));
            }
            if ($apellidos === '') {
                $apellidos = trim((string)($actaActiva['apellidos'] ?? ''));
            }

            if ($nombres === '' || $apellidos === '') {
                $fullName = trim((string)($equipoInventario['agente_nombre'] ?? ($actaActiva['agente'] ?? '')));
                if ($fullName !== '') {
                    $parts = array_values(array_filter(preg_split('/\s+/', $fullName) ?: [], static fn(string $part): bool => $part !== ''));
                    if (count($parts) === 1) {
                        $nombres = $nombres !== '' ? $nombres : $parts[0];
                    } elseif (count($parts) >= 2) {
                        $pivot = (int)ceil(count($parts) / 2);
                        if ($nombres === '') {
                            $nombres = implode(' ', array_slice($parts, 0, $pivot));
                        }
                        if ($apellidos === '') {
                            $apellidos = implode(' ', array_slice($parts, $pivot));
                        }
                    }
                }
            }

            if ($nombres === '' || $apellidos === '') {
                throw new RuntimeException('No fue posible resolver nombres y apellidos del agente asignado.');
            }

            $agenteNombre = trim($nombres . ' ' . $apellidos);
            $placa = trim((string)($equipoInventario['placa_agente'] ?? ($actaActiva['placa'] ?? '')));
            $cedula = trim((string)($equipoInventario['cedula_agente'] ?? ($actaActiva['cedula'] ?? '')));
            $celular = trim((string)($equipoInventario['celular_agente'] ?? ($actaActiva['celular'] ?? '')));
            $fechaDoc = date('Y-m-d');
            $horaDoc = date('H:i');

            $observacionUsuario = trim((string)($pstData['observaciones'] ?? ''));
            $observacionCambio = 'Cambio de impresora PST: '
                . ($codigoImpresoraActual !== '' ? $codigoImpresoraActual : 'sin-codigo')
                . ' -> '
                . (string)($impresoraNovedad['codigo_impresora'] ?? '');
            $observaciones = $observacionUsuario !== ''
                ? ($observacionCambio . ' | ' . $observacionUsuario)
                : $observacionCambio;

            $oldPdfRelative = trim((string)($actaActiva['pdf'] ?? ''));
            if ($oldPdfRelative === '') {
                throw new RuntimeException('El acta activa original no tiene PDF asociado y no se puede cerrar.');
            }

            $oldAbsolute = __DIR__ . '/' . ltrim($oldPdfRelative, '/');
            if (!file_exists($oldAbsolute)) {
                throw new RuntimeException('No se encontro el PDF del acta activa original para archivarlo en devueltos.');
            }

            $archivedAbsolute = archiveReturnedPdf($oldAbsolute);
            $archivedRelative = projectRelativePath($archivedAbsolute);
            $registry->markReturned((string)($actaActiva['id'] ?? ''), $archivedRelative);

            $postReemplazo = [
                'prestamo' => [
                    'fecha' => $fechaDoc,
                    'hora' => $horaDoc,
                    'placa' => $placa,
                    'nombres' => $nombres,
                    'apellidos' => $apellidos,
                    'empresa_unidad' => 'Tránsito',
                    'cedula' => $cedula,
                    'direccion' => '',
                    'celular' => $celular,
                    'clase_equipo' => 'Movil PDA',
                    'codigo_eda' => (string)($equipoInventario['codigo_eda'] ?? $codigoEda),
                    'modelo_equipo' => (string)($equipoInventario['modelo_equipo'] ?? ''),
                    'numero_serie' => (string)($equipoInventario['numero_serie'] ?? ''),
                    'numero_simcard' => (string)($equipoInventario['numero_simcard'] ?? ''),
                    'observaciones' => $observaciones,
                ],
                'impresora' => [
                    'clase_equipo' => 'IMPRESORA',
                    'codigo_impresora' => (string)($impresoraNovedad['codigo_impresora'] ?? ''),
                    'modelo' => (string)($impresoraNovedad['modelo'] ?? ''),
                    'numero_serie' => (string)($impresoraNovedad['numero_serie'] ?? ''),
                ],
                'check_dispositivo' => [
                    'pantalla_tactil' => 'B',
                    'carcasa' => 'B',
                    'baterias' => 'B',
                    'prende' => 'B',
                    'estuche' => 'B',
                    'cargador' => 'B',
                    'cable_datos' => 'B',
                ],
                'check_impresora' => [
                    'carcasa' => 'B',
                    'tapa' => 'B',
                    'estuche' => 'B',
                    'cargador' => 'B',
                    'bateria' => 'B',
                    'prende' => 'B',
                ],
                'firmas' => [
                    'firma_recibe' => (string)($firmasData['firma_recibe'] ?? ''),
                    'firma_entrega' => (string)($firmasData['firma_entrega'] ?? ''),
                ],
            ];

            $outputPath = $service->buildPrestamoPathByCode(
                (string)($postReemplazo['prestamo']['codigo_eda'] ?? $codigoEda),
                'zebra',
                $placa,
                $agenteNombre
            );
            $filePath = $service->generatePrestamo($postReemplazo, $outputPath);

            $createdAt = date('c');
            $relativePdf = str_replace('\\', '/', ltrim(str_replace(__DIR__, '', $filePath), '\\/'));
            $nuevaActa = $registry->registerPrestamo([
                'codigo_eda' => (string)$postReemplazo['prestamo']['codigo_eda'],
                'agente' => $agenteNombre,
                'nombres' => $nombres,
                'apellidos' => $apellidos,
                'cedula' => $cedula,
                'celular' => $celular,
                'placa' => $placa,
                'modelo_equipo' => (string)$postReemplazo['prestamo']['modelo_equipo'],
                'numero_serie' => (string)$postReemplazo['prestamo']['numero_serie'],
                'codigo_impresora' => (string)$postReemplazo['impresora']['codigo_impresora'],
                'modelo_impresora' => (string)$postReemplazo['impresora']['modelo'],
                'numero_serie_impresora' => (string)$postReemplazo['impresora']['numero_serie'],
                'observaciones_inicial' => $observaciones,
                'pdf' => $relativePdf,
                'created_at' => $createdAt,
                'fecha_documento' => $fechaDoc,
                'hora_documento' => $horaDoc,
            ]);

            $lookupService->aplicarCambioImpresoraPstZebra(
                (string)$postReemplazo['prestamo']['codigo_eda'],
                (string)$postReemplazo['impresora']['codigo_impresora'],
                (string)$postReemplazo['impresora']['modelo'],
                (string)$postReemplazo['impresora']['numero_serie']
            );

            $registry->registerReemplazoImpresoraPst([
                'codigo_eda' => (string)$postReemplazo['prestamo']['codigo_eda'],
                'acta_original_id' => (string)($actaActiva['id'] ?? ''),
                'acta_nueva_id' => (string)($nuevaActa['id'] ?? ''),
                'codigo_impresora_anterior' => $codigoImpresoraActual,
                'codigo_impresora_nueva' => (string)$postReemplazo['impresora']['codigo_impresora'],
                'modelo_impresora_nueva' => (string)$postReemplazo['impresora']['modelo'],
                'serial_impresora_nueva' => (string)$postReemplazo['impresora']['numero_serie'],
                'pdf_original_devuelto' => $archivedRelative,
                'pdf_nuevo' => $relativePdf,
                'agente' => $agenteNombre,
                'placa' => $placa,
                'observaciones' => $observaciones,
            ]);
        } elseif ($formType === 'capacitacion_manual') {
            $manualData = (array)($_POST['capacitacion_manual'] ?? []);
            $firmasData = (array)($_POST['firmas'] ?? []);
            $tipos = array_filter(
                array_keys((array)($manualData['tipos'] ?? [])),
                static fn(string $key): bool => in_array($key, ['gca', 'pst'], true)
                    && trim((string)($manualData['tipos'][$key] ?? '')) === '1'
            );

            if (count($tipos) === 0) {
                throw new RuntimeException('Debes seleccionar al menos un formato de capacitacion.');
            }

            if (trim((string)($manualData['cedula'] ?? '')) === '') {
                throw new RuntimeException('La cedula es obligatoria para diligenciar la capacitacion.');
            }

            if (trim((string)($manualData['agente'] ?? '')) === '') {
                throw new RuntimeException('El nombre del agente es obligatorio para diligenciar la capacitacion.');
            }

            if (trim((string)($manualData['placa'] ?? '')) === '') {
                throw new RuntimeException('La placa es obligatoria para diligenciar la capacitacion.');
            }

            $fechaCapManual = trim((string)($manualData['fecha'] ?? ''));
            if ($fechaCapManual === '' || strtotime($fechaCapManual) === false) {
                throw new RuntimeException('La fecha de realizacion de la capacitacion no tiene un formato valido.');
            }
            $fechaCapManual = date('Y-m-d', strtotime($fechaCapManual));

            if (trim((string)($firmasData['firma_recibe'] ?? '')) === '' || trim((string)($firmasData['firma_entrega'] ?? '')) === '') {
                throw new RuntimeException('Las dos firmas son obligatorias para diligenciar la capacitacion manual.');
            }

            $generatedPaths = $service->generateManualCapacitacionActas($_POST);
            if (count($generatedPaths) === 0) {
                throw new RuntimeException('No fue posible generar las actas de capacitacion seleccionadas.');
            }

            $filePath = array_shift($generatedPaths);
            $extraPdfPaths = array_values($generatedPaths);

            $allCapacitacionPaths = array_values(array_filter(array_merge([$filePath], $extraPdfPaths), static fn($path): bool => is_string($path) && trim($path) !== ''));
            foreach ($allCapacitacionPaths as $capPath) {
                $registry->registerCapacitacionManual([
                    'agente' => trim((string)($manualData['agente'] ?? '')),
                    'cedula' => trim((string)($manualData['cedula'] ?? '')),
                    'placa' => trim((string)($manualData['placa'] ?? '')),
                    'fecha_realizacion' => $fechaCapManual,
                    'pdf' => projectRelativePath((string)$capPath),
                ]);
            }
        } elseif ($formType === 'digitalizacion_acta') {
            $prestamoData = (array)($_POST['prestamo'] ?? []);
            $impresoraData = (array)($_POST['impresora'] ?? []);
            $firmasData = (array)($_POST['firmas'] ?? []);

            $requiredPrestamo = [
                'nombres' => 'Nombres',
                'apellidos' => 'Apellidos',
                'cedula' => 'C.C',
                'celular' => 'Celular',
                'codigo_eda' => 'Codigo EDA',
                'modelo_equipo' => 'Modelo',
                'numero_simcard' => 'Numero de Sim card',
                'numero_serie' => 'Numero de serie (movil)',
                'fecha' => 'Fecha de asignacion',
                'hora' => 'Hora de asignacion',
            ];

            foreach ($requiredPrestamo as $field => $label) {
                if (trim((string)($prestamoData[$field] ?? '')) === '') {
                    throw new RuntimeException('El campo ' . $label . ' es obligatorio.');
                }
            }

            $requiredImpresora = [
                'codigo_impresora' => 'Codigo de impresora',
                'modelo' => 'Modelo de impresora',
                'numero_serie' => 'Numero de serie de impresora',
            ];
            foreach ($requiredImpresora as $field => $label) {
                if (trim((string)($impresoraData[$field] ?? '')) === '') {
                    throw new RuntimeException('El campo ' . $label . ' es obligatorio.');
                }
            }

            if (trim((string)($_POST['digitalizacion']['confirmado'] ?? '0')) !== '1') {
                throw new RuntimeException('Debes confirmar los datos consultados antes de generar el acta digitalizada.');
            }
            if (trim((string)($_POST['digitalizacion']['consultado'] ?? '0')) !== '1') {
                throw new RuntimeException('Debes consultar primero el equipo para cargar los datos de digitalizacion.');
            }

            if (trim((string)($firmasData['firma_recibe'] ?? '')) === '' || trim((string)($firmasData['firma_entrega'] ?? '')) === '') {
                throw new RuntimeException('Las dos firmas son obligatorias en digitalizacion.');
            }

            $codigoEda = trim((string)($prestamoData['codigo_eda'] ?? ''));
            $lookupService = new InventarioLookupService();
            $equipoInventario = $lookupService->buscarMovilPorCodigo($codigoEda);
            if ($equipoInventario === null) {
                throw new RuntimeException('No se encontro el equipo en inventario para el codigo EDA indicado.');
            }

            $fechaDocLookupRaw = trim((string)($equipoInventario['fecha_asignacion'] ?? ''));
            $fechaDocLookup = '';
            if ($fechaDocLookupRaw !== '') {
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaDocLookupRaw) === 1) {
                    $fechaDocLookup = $fechaDocLookupRaw;
                } elseif (strtotime($fechaDocLookupRaw) !== false) {
                    $fechaDocLookup = date('Y-m-d', strtotime($fechaDocLookupRaw));
                }
            }

            $fechaDoc = $fechaDocLookup !== '' ? $fechaDocLookup : trim((string)($prestamoData['fecha'] ?? ''));
            $horaDoc = trim((string)($prestamoData['hora'] ?? ''));
            if (strtotime($fechaDoc) === false || preg_match('/^\d{2}:\d{2}$/', $horaDoc) !== 1) {
                throw new RuntimeException('La fecha u hora de asignacion no tiene un formato valido.');
            }

            $estadoEda = trim((string)($equipoInventario['estado_eda'] ?? ''));
            if (!isEstadoProduccion($estadoEda)) {
                throw new RuntimeException('Solo se puede digitalizar cuando el dispositivo esta en produccion. Estado actual: ' . ($estadoEda !== '' ? $estadoEda : 'Sin estado') . '.');
            }

            $estadoImpresoraAsociada = trim((string)($equipoInventario['estado_impresora_asociada'] ?? ''));
            if (!isEstadoProduccion($estadoImpresoraAsociada)) {
                throw new RuntimeException('La impresora asociada no esta en produccion. Estado actual: ' . ($estadoImpresoraAsociada !== '' ? $estadoImpresoraAsociada : 'Sin estado') . '.');
            }

            foreach ($registry->search($codigoEda) as $existingActa) {
                if (!is_array($existingActa)) {
                    continue;
                }
                $sameCode = normalizeDeviceCode((string)($existingActa['codigo_eda'] ?? '')) === normalizeDeviceCode($codigoEda);
                if ($sameCode && trim((string)($existingActa['estado'] ?? '')) === 'prestado') {
                    throw new RuntimeException('Ya existe un acta digital activa para este equipo. Usa copias o novedades si necesitas actualizarla.');
                }
            }

            $fuenteEda = trim((string)($equipoInventario['fuente'] ?? ''));
            if ($fuenteEda === '') {
                throw new RuntimeException('No fue posible determinar el tipo de inventario (Sesdii/Zebra) para la digitalizacion.');
            }

            $placaDoc = trim((string)($prestamoData['placa'] ?? ''));
            if ($placaDoc === '') {
                $placaDoc = trim((string)($equipoInventario['placa_agente'] ?? ''));
            }
            if ($placaDoc === '') {
                foreach ($registry->search($codigoEda) as $actaRelacionada) {
                    if (!is_array($actaRelacionada)) {
                        continue;
                    }
                    $sameCode = normalizeDeviceCode((string)($actaRelacionada['codigo_eda'] ?? '')) === normalizeDeviceCode($codigoEda);
                    if ($sameCode) {
                        $placaDoc = trim((string)($actaRelacionada['placa'] ?? ''));
                        if ($placaDoc !== '') {
                            break;
                        }
                    }
                }
            }

            $agenteNombre = trim(((string)$prestamoData['nombres']) . ' ' . ((string)$prestamoData['apellidos']));
            $outputPath = $service->buildPrestamoPathByCode(
                $codigoEda,
                $fuenteEda,
                $placaDoc,
                $agenteNombre
            );

            $digitalPost = $_POST;
            $digitalPost['prestamo']['codigo_eda'] = (string)($equipoInventario['codigo_eda'] ?? $codigoEda);
            $digitalPost['prestamo']['placa'] = $placaDoc;
            $digitalPost['prestamo']['empresa_unidad'] = trim((string)($prestamoData['empresa_unidad'] ?? '')) !== ''
                ? trim((string)$prestamoData['empresa_unidad'])
                : 'Tránsito';
            $digitalPost['prestamo']['fecha'] = $fechaDoc;
            $digitalPost['prestamo']['hora'] = $horaDoc;
            $digitalPost['prestamo']['numero_serie'] = (string)($equipoInventario['numero_serie'] ?? ($prestamoData['numero_serie'] ?? ''));
            $digitalPost['prestamo']['numero_simcard'] = (string)($equipoInventario['numero_simcard'] ?? ($prestamoData['numero_simcard'] ?? ''));
            $digitalPost['prestamo']['modelo_equipo'] = (string)($equipoInventario['modelo_equipo'] ?? ($prestamoData['modelo_equipo'] ?? ''));

            $filePath = $service->generatePrestamo($digitalPost, $outputPath);

            $withCapacitacion = trim((string)(($_POST['capacitacion']['habilitada'] ?? '0'))) === '1';
            if ($withCapacitacion) {
                $extraPdfPaths = $service->generateCapacitacionActas($digitalPost, (string)$digitalPost['prestamo']['codigo_eda']);
            }

            $createdAtTs = strtotime($fechaDoc . ' ' . $horaDoc);
            $createdAt = $createdAtTs !== false ? date('c', $createdAtTs) : date('c');
            $relativePdf = str_replace('\\', '/', ltrim(str_replace(__DIR__, '', $filePath), '\\/'));
            $registry->registerPrestamo([
                'codigo_eda' => (string)$digitalPost['prestamo']['codigo_eda'],
                'agente' => $agenteNombre,
                'nombres' => (string)($digitalPost['prestamo']['nombres'] ?? ''),
                'apellidos' => (string)($digitalPost['prestamo']['apellidos'] ?? ''),
                'cedula' => (string)($digitalPost['prestamo']['cedula'] ?? ''),
                'celular' => (string)($digitalPost['prestamo']['celular'] ?? ''),
                'placa' => (string)($digitalPost['prestamo']['placa'] ?? ''),
                'modelo_equipo' => (string)($digitalPost['prestamo']['modelo_equipo'] ?? ''),
                'numero_serie' => (string)($digitalPost['prestamo']['numero_serie'] ?? ''),
                'codigo_impresora' => (string)($digitalPost['impresora']['codigo_impresora'] ?? ''),
                'modelo_impresora' => (string)($digitalPost['impresora']['modelo'] ?? ''),
                'numero_serie_impresora' => (string)($digitalPost['impresora']['numero_serie'] ?? ''),
                'observaciones_inicial' => (string)($digitalPost['prestamo']['observaciones'] ?? ''),
                'pdf' => $relativePdf,
                'created_at' => $createdAt,
                'fecha_documento' => $fechaDoc,
                'hora_documento' => $horaDoc,
                'digitalizado_desde_fisico' => true,
            ]);

            foreach ($extraPdfPaths as $capPath) {
                if (!is_string($capPath) || trim($capPath) === '') {
                    continue;
                }
                $registry->registerPrestamo([
                    'codigo_eda' => (string)$digitalPost['prestamo']['codigo_eda'],
                    'agente' => $agenteNombre,
                    'nombres' => (string)($digitalPost['prestamo']['nombres'] ?? ''),
                    'apellidos' => (string)($digitalPost['prestamo']['apellidos'] ?? ''),
                    'cedula' => (string)($digitalPost['prestamo']['cedula'] ?? ''),
                    'celular' => (string)($digitalPost['prestamo']['celular'] ?? ''),
                    'placa' => (string)($digitalPost['prestamo']['placa'] ?? ''),
                    'modelo_equipo' => (string)($digitalPost['prestamo']['modelo_equipo'] ?? ''),
                    'numero_serie' => (string)($digitalPost['prestamo']['numero_serie'] ?? ''),
                    'codigo_impresora' => (string)($digitalPost['impresora']['codigo_impresora'] ?? ''),
                    'modelo_impresora' => (string)($digitalPost['impresora']['modelo'] ?? ''),
                    'numero_serie_impresora' => (string)($digitalPost['impresora']['numero_serie'] ?? ''),
                    'observaciones_inicial' => (string)($digitalPost['prestamo']['observaciones'] ?? ''),
                    'pdf' => projectRelativePath((string)$capPath),
                    'created_at' => $createdAt,
                    'fecha_documento' => $fechaDoc,
                    'hora_documento' => $horaDoc,
                    'digitalizado_desde_fisico' => true,
                ]);
            }
        } else {
            $prestamoData = (array)($_POST['prestamo'] ?? []);
            $impresoraData = (array)($_POST['impresora'] ?? []);
            $firmasData = (array)($_POST['firmas'] ?? []);

            $requiredPrestamo = [
                'placa' => 'Placa',
                'nombres' => 'Nombres',
                'apellidos' => 'Apellidos',
                'cedula' => 'C.C',
                'celular' => 'Celular',
                'empresa_unidad' => 'Empresa/Unidad',
                'codigo_eda' => 'Codigo EDA',
                'modelo_equipo' => 'Modelo',
                'numero_simcard' => 'Numero de Sim card',
                'numero_serie' => 'Numero de serie (movil)',
            ];

            foreach ($requiredPrestamo as $field => $label) {
                if (trim((string)($prestamoData[$field] ?? '')) === '') {
                    throw new RuntimeException('El campo ' . $label . ' es obligatorio.');
                }
            }

            $requiredImpresora = [
                'codigo_impresora' => 'Codigo de impresora',
                'modelo' => 'Modelo de impresora',
                'numero_serie' => 'Numero de serie de impresora',
            ];
            foreach ($requiredImpresora as $field => $label) {
                if (trim((string)($impresoraData[$field] ?? '')) === '') {
                    throw new RuntimeException('El campo ' . $label . ' es obligatorio.');
                }
            }

            if (trim((string)($firmasData['firma_recibe'] ?? '')) === '' || trim((string)($firmasData['firma_entrega'] ?? '')) === '') {
                throw new RuntimeException('Las dos firmas son obligatorias en asignacion.');
            }

            $codigoEda = (string)($_POST['prestamo']['codigo_eda'] ?? '');
            if (trim($codigoEda) === '') {
                throw new RuntimeException('El codigo EDA es obligatorio para guardar y asociar el acta.');
            }

            $lookupService = new InventarioLookupService();
            $equipoInventario = $lookupService->buscarMovilPorCodigo($codigoEda);
            if ($equipoInventario === null) {
                throw new RuntimeException('No se encontro el equipo en inventario para el codigo EDA indicado.');
            }
            if (($equipoInventario['disponible'] ?? false) !== true) {
                $estadoActual = trim((string)($equipoInventario['estado_eda'] ?? 'Sin estado'));
                throw new RuntimeException('El dispositivo no se encuentra disponible. Estado actual: ' . $estadoActual . '.');
            }

            $codigoImpresora = trim((string)($_POST['impresora']['codigo_impresora'] ?? ''));
            if ($codigoImpresora === '') {
                throw new RuntimeException('El codigo de impresora es obligatorio para validar disponibilidad.');
            }
            $impresoraInventario = $lookupService->buscarImpresoraPorCodigo($codigoImpresora);
            if ($impresoraInventario === null) {
                throw new RuntimeException('No se encontro la impresora en inventario para el codigo indicado.');
            }
            if (($impresoraInventario['disponible'] ?? false) !== true) {
                $estadoImp = trim((string)($impresoraInventario['estado_impresora'] ?? 'Sin estado'));
                throw new RuntimeException('La impresora no se encuentra disponible. Estado actual: ' . $estadoImp . '.');
            }

            $fuenteEda = trim((string)($equipoInventario['fuente'] ?? ''));
            $fuenteImpresora = trim((string)($impresoraInventario['fuente'] ?? ''));
            if ($fuenteEda === '' || $fuenteImpresora === '') {
                throw new RuntimeException('No fue posible determinar el tipo de inventario (Sesdii/Zebra) para validar la asignacion.');
            }
            if ($fuenteEda !== $fuenteImpresora) {
                $tipoEda = $fuenteEda === 'sesdii' ? 'Sesdii' : 'Zebra';
                $tipoImp = $fuenteImpresora === 'sesdii' ? 'Sesdii' : 'Zebra';
                throw new RuntimeException('No se permite combinar tipos distintos: EDA ' . $tipoEda . ' con impresora ' . $tipoImp . '.');
            }

            $agenteNombre = trim(((string)($_POST['prestamo']['nombres'] ?? '')) . ' ' . ((string)($_POST['prestamo']['apellidos'] ?? '')));
            $outputPath = $service->buildPrestamoPathByCode(
                $codigoEda,
                $fuenteEda,
                (string)($_POST['prestamo']['placa'] ?? ''),
                $agenteNombre
            );
            $filePath = $service->generatePrestamo($_POST, $outputPath);

            $withCapacitacion = trim((string)(($_POST['capacitacion']['habilitada'] ?? '0'))) === '1';
            if ($withCapacitacion) {
                $extraPdfPaths = $service->generateCapacitacionActas($_POST, $codigoEda);
            }

            $relativePdf = str_replace('\\', '/', ltrim(str_replace(__DIR__, '', $filePath), '\\/'));
            $registry->registerPrestamo([
                'codigo_eda' => $codigoEda,
                'agente' => $agenteNombre,
                'nombres' => (string)($_POST['prestamo']['nombres'] ?? ''),
                'apellidos' => (string)($_POST['prestamo']['apellidos'] ?? ''),
                'cedula' => (string)($_POST['prestamo']['cedula'] ?? ''),
                'celular' => (string)($_POST['prestamo']['celular'] ?? ''),
                'placa' => (string)($_POST['prestamo']['placa'] ?? ''),
                'modelo_equipo' => (string)($_POST['prestamo']['modelo_equipo'] ?? ''),
                'numero_serie' => (string)($_POST['prestamo']['numero_serie'] ?? ''),
                'codigo_impresora' => (string)($_POST['impresora']['codigo_impresora'] ?? ''),
                'modelo_impresora' => (string)($_POST['impresora']['modelo'] ?? ''),
                'numero_serie_impresora' => (string)($_POST['impresora']['numero_serie'] ?? ''),
                'observaciones_inicial' => (string)($_POST['prestamo']['observaciones'] ?? ''),
                'pdf' => $relativePdf,
            ]);

            $fechaDoc = trim((string)($_POST['prestamo']['fecha'] ?? ''));
            $horaDoc = trim((string)($_POST['prestamo']['hora'] ?? ''));
            $createdAtTs = strtotime($fechaDoc . ' ' . $horaDoc);
            $createdAt = $createdAtTs !== false ? date('c', $createdAtTs) : date('c');

            foreach ($extraPdfPaths as $capPath) {
                if (!is_string($capPath) || trim($capPath) === '') {
                    continue;
                }
                $registry->registerPrestamo([
                    'codigo_eda' => $codigoEda,
                    'agente' => $agenteNombre,
                    'nombres' => (string)($_POST['prestamo']['nombres'] ?? ''),
                    'apellidos' => (string)($_POST['prestamo']['apellidos'] ?? ''),
                    'cedula' => (string)($_POST['prestamo']['cedula'] ?? ''),
                    'celular' => (string)($_POST['prestamo']['celular'] ?? ''),
                    'placa' => (string)($_POST['prestamo']['placa'] ?? ''),
                    'modelo_equipo' => (string)($_POST['prestamo']['modelo_equipo'] ?? ''),
                    'numero_serie' => (string)($_POST['prestamo']['numero_serie'] ?? ''),
                    'codigo_impresora' => (string)($_POST['impresora']['codigo_impresora'] ?? ''),
                    'modelo_impresora' => (string)($_POST['impresora']['modelo'] ?? ''),
                    'numero_serie_impresora' => (string)($_POST['impresora']['numero_serie'] ?? ''),
                    'observaciones_inicial' => (string)($_POST['prestamo']['observaciones'] ?? ''),
                    'pdf' => projectRelativePath((string)$capPath),
                    'created_at' => $createdAt,
                    'fecha_documento' => $fechaDoc,
                    'hora_documento' => $horaDoc,
                ]);
            }
        }

        $generatedRelative = projectRelativePath($filePath);
        $generatedLabel = basename($generatedRelative);
        $extraPdfUrls = [];
        foreach ($extraPdfPaths as $extraPath) {
            if (!is_string($extraPath) || trim($extraPath) === '') {
                continue;
            }
            $extraRelative = projectRelativePath($extraPath);
            $extraUrl = buildPublicFileUrl($extraRelative);
            if ($extraUrl !== '') {
                $extraPdfUrls[] = $extraUrl;
            }
        }
        $openInBlank = trim((string)($_POST['open_in_blank'] ?? '')) === '1';
        if ($openInBlank && in_array($formType, ['prestamo', 'devolucion', 'capacitacion_manual', 'copia_acta', 'digitalizacion_acta', 'nueva_imp_pst'], true)) {
            $pdfUrl = buildPublicFileUrl($generatedRelative);
            if ($pdfUrl === '') {
                throw new RuntimeException('No fue posible construir la ruta publica del PDF generado.');
            }
            $reloadUrl = '?view=' . urlencode($viewFromForm);
            $faviconFsPath = __DIR__ . '/assets/img/GCA_favicon.png';
            $faviconVersion = file_exists($faviconFsPath) ? (string)filemtime($faviconFsPath) : (string)time();
            $faviconIcoUrl = 'favicon.ico?v=' . rawurlencode($faviconVersion);
            $faviconPngUrl = 'assets/img/GCA_favicon.png?v=' . rawurlencode($faviconVersion);
            $reloadViewJson = json_encode($viewFromForm, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $pdfUrlJson = json_encode($pdfUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $reloadUrlJson = json_encode($reloadUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $extraPdfUrlsJson = json_encode($extraPdfUrls, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            header('Content-Type: text/html; charset=utf-8');
            echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Generando PDF...</title>';
            echo '<link rel="icon" type="image/x-icon" href="' . htmlspecialchars($faviconIcoUrl, ENT_QUOTES, 'UTF-8') . '">';
            echo '<link rel="shortcut icon" href="' . htmlspecialchars($faviconIcoUrl, ENT_QUOTES, 'UTF-8') . '">';
            echo '<link rel="icon" type="image/png" href="' . htmlspecialchars($faviconPngUrl, ENT_QUOTES, 'UTF-8') . '">';
            echo '</head><body>';
            echo '<script>';
            echo 'const reloadView = ' . $reloadViewJson . ';';
            echo 'const reloadUrl = ' . $reloadUrlJson . ';';
            echo 'const pdfUrl = ' . $pdfUrlJson . ';';
            echo 'const extraPdfUrls = ' . $extraPdfUrlsJson . ';';
            echo 'try { localStorage.setItem("prestamoEquipos_reload_view", JSON.stringify({ view: reloadView, ts: Date.now() })); } catch (e) {}';
            echo 'if (window.opener && !window.opener.closed) {';
            echo '  try { window.opener.location.href = reloadUrl; } catch (e) {}';
            echo '}';
            echo 'if (Array.isArray(extraPdfUrls)) {';
            echo '  extraPdfUrls.forEach(function(u){ try { window.open(u, "_blank"); } catch (e) {} });';
            echo '}';
            echo 'window.location.replace(pdfUrl);';
            echo '</script>';
            echo '<noscript><a href="' . htmlspecialchars($pdfUrl, ENT_QUOTES, 'UTF-8') . '">Abrir PDF</a></noscript>';
            echo '</body></html>';
            exit;
        }

        header('Location: ?view=' . urlencode($viewFromForm) . '&ok=1&file=' . urlencode($generatedRelative) . '&label=' . urlencode($generatedLabel));
        exit;
    } catch (Throwable $e) {
        header('Location: ?view=' . urlencode($viewFromForm) . '&error=' . urlencode($e->getMessage()));
        exit;
    }
}

$viewKey = $_GET['view'] ?? 'asignacion';
$currentView = $allowedViews[$viewKey] ?? $allowedViews['asignacion'];
$pageTitle = ucfirst($viewKey) . ' de Equipos';
?>
<!doctype html>
<html lang="es">
<?php include __DIR__ . '/View/partials/head.php'; ?>
<body>
    <?php include __DIR__ . '/View/partials/header.php'; ?>

    <main class="container" data-view="<?= htmlspecialchars($viewKey, ENT_QUOTES, 'UTF-8') ?>">
        <?php include $currentView; ?>
    </main>

    <?php include __DIR__ . '/View/partials/footer.php'; ?>
</body>
</html>
