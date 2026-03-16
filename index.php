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
                'message' => 'No se encontro un equipo para el codigo indicado.',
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

            $filteredItems[] = $item;
        }

        echo json_encode([
            'ok' => true,
            'items' => $filteredItems,
            'count' => count($filteredItems),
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

            $filteredItems[] = $item;
        }

        echo json_encode([
            'ok' => true,
            'items' => $filteredItems,
            'count' => count($filteredItems),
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
        $actaResults = array_values(array_filter($searchResults, $matchesYear));
    } elseif ($activeView === 'novedades') {
        $service = new PdfFormService();
        $actaResults = array_values(array_filter(
            $searchResults,
            static fn(array $acta): bool => (($acta['estado'] ?? '') === 'prestado') && $matchesYear($acta) && $matchesMonth($acta)
        ));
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
            $registry->markReturned((string)$acta['id']);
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

            $incomingNovedades = array_values(array_filter(
                (array)($_POST['novedades'] ?? []),
                static fn($row): bool => is_array($row) && trim((string)($row['detalle'] ?? '')) !== ''
            ));
            if (count($incomingNovedades) === 0) {
                throw new RuntimeException('Debes diligenciar al menos una novedad.');
            }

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

            $outputPath = $service->buildPrestamoPathByCode($codigoEda);
            $filePath = $service->generatePrestamo($_POST, $outputPath);

            $withCapacitacion = trim((string)(($_POST['capacitacion']['habilitada'] ?? '0'))) === '1';
            if ($withCapacitacion) {
                $extraPdfPaths = $service->generateCapacitacionActas($_POST, $codigoEda);
            }

            $relativePdf = str_replace('\\', '/', ltrim(str_replace(__DIR__, '', $filePath), '\\/'));
            $registry->registerPrestamo([
                'codigo_eda' => $codigoEda,
                'agente' => trim(((string)($_POST['prestamo']['nombres'] ?? '')) . ' ' . ((string)($_POST['prestamo']['apellidos'] ?? ''))),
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
        }

        $generated = basename($filePath);
        $extraPdfUrls = [];
        foreach ($extraPdfPaths as $extraPath) {
            if (!is_string($extraPath) || trim($extraPath) === '') {
                continue;
            }
            $extraPdfUrls[] = 'format/output/' . rawurlencode(basename($extraPath));
        }
        $openInBlank = trim((string)($_POST['open_in_blank'] ?? '')) === '1';
        if ($openInBlank && in_array($formType, ['prestamo', 'devolucion'], true)) {
            $pdfUrl = 'format/output/' . rawurlencode($generated);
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

        header('Location: ?view=' . urlencode($viewFromForm) . '&ok=1&file=' . urlencode($generated));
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
