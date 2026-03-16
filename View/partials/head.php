<head>
    <?php
    $faviconFsPath = dirname(__DIR__, 2) . '/assets/img/GCA_favicon.png';
    $faviconVersion = file_exists($faviconFsPath) ? (string)filemtime($faviconFsPath) : (string)time();
    $scriptName = (string)($_SERVER['SCRIPT_NAME'] ?? '/prestamoEquipos/index.php');
    $appBasePath = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
    $appBasePath = $appBasePath === '.' ? '' : $appBasePath;
    $faviconIcoHref = ($appBasePath !== '' ? $appBasePath : '') . '/favicon.ico?v=' . rawurlencode($faviconVersion);
    $faviconPngHref = ($appBasePath !== '' ? $appBasePath : '') . '/assets/img/GCA_favicon.png?v=' . rawurlencode($faviconVersion);
    ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'PRÉSTAMO Y DEVOLUCIÓN DE ELEMENTOS', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="image/x-icon" href="<?= htmlspecialchars($faviconIcoHref, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" href="<?= htmlspecialchars($faviconIcoHref, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="icon" type="image/png" href="<?= htmlspecialchars($faviconPngHref, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars($faviconPngHref, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="icon" type="image/x-icon" href="/favicon.ico?v=<?= htmlspecialchars($faviconVersion, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
