<?php // Cabecera compartida: cada página puede definir su propio título. ?>
<?php if (!isset($title)) { $title = 'Coff3lux'; } ?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | Coff3lux</title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
<header class="site-header">
    <div class="wrap header-inner">
        <a class="brand" href="index.php">☕ Coff3lux</a>
        <nav aria-label="Navegación principal">
            <a href="index.php">Inicio</a>
            <a href="productos.php">Productos</a>
            <a href="venta.php">Nueva venta</a>
            <a href="historial.php">Historial</a>
            <a href="reporte.php">Reporte diario</a>
        </nav>
    </div>
</header>
<main class="wrap">
