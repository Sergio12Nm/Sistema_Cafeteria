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
        <a class="brand" href="index.php">Cafetería Coff3lux</a>
        <?php $navUser = current_user(); ?>
        <?php if ($navUser): ?>
        <nav aria-label="Navegación principal">
            <?php if ($navUser['rol'] === 'administrador'): ?>
            <a href="index.php">Inicio</a><a href="productos.php">Productos</a>
            <?php endif; ?>
            <a href="venta.php">Nueva venta</a>
            <?php if ($navUser['rol'] === 'administrador'): ?>
            <a href="historial.php">Historial</a><a href="reporte.php">Reporte por período</a><a href="admin.php">Administración</a>
            <?php endif; ?>
            <span><?= e($navUser['nombre']) ?> (<?= e($navUser['rol']) ?>)</span>
            <form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><button class="button button-small" type="submit">Salir</button></form>
        </nav>
        <?php endif; ?>
    </div>
</header>
<main class="wrap">
