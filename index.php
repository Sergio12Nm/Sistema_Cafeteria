<?php
require __DIR__ . '/includes/bootstrap.php';
require_admin();
$title = 'Inicio';
// La cabecera y el pie se comparten entre todas las páginas.
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <p class="eyebrow">SISTEMA DE CAFETERÍA</p>
    <h1>Bienvenido a Coff3lux</h1>
    <p>Consulta el menú, registra ventas y revisa los resultados de cada día.</p>
    <a class="button" href="venta.php">Registrar una venta</a>
</section>
<section class="cards" aria-label="Módulos">
    <a class="card" href="productos.php"><h2>Productos</h2><p>Consulta categorías y precios.</p><span>Ver menú →</span></a>
    <a class="card" href="historial.php"><h2>Historial de ventas</h2><p>Revisa cada venta y sus productos.</p><span>Ver historial →</span></a>
    <a class="card" href="reporte.php"><h2>Reporte por período</h2><p>Consulta ventas, costos y ganancia bruta.</p><span>Ver reporte →</span></a>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
