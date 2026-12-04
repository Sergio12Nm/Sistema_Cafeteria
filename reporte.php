<?php
require __DIR__ . '/includes/bootstrap.php';
$title = 'Reporte diario';
// Si no se seleccionó una fecha, se consulta el día actual.
$date = $_GET['fecha'] ?? date('Y-m-d');
$valid = is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date);
if ($valid) {
    // Verifica que la fecha exista y esté dentro del rango admitido por MySQL.
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    $valid = $parsed && $parsed->format('Y-m-d') === $date && $date >= '1000-01-01' && $date < '9999-12-31';
}
if (!$valid) {
    http_response_code(400);
    $error = 'Selecciona una fecha válida.';
    $date = date('Y-m-d');
} else {
    // Cuenta cada venta una vez y suma los importes históricos de sus detalles.
    // El intervalo incluye el inicio del día y excluye el inicio del siguiente.
    $stmt = db()->prepare('SELECT COUNT(DISTINCT v.id_venta) AS numero_ventas, COALESCE(SUM(d.cantidad * d.precio_unitario), 0) AS ingresos, COALESCE(SUM(d.cantidad * d.costo_unitario), 0) AS costo FROM ventas v LEFT JOIN detalle_venta d ON d.id_venta = v.id_venta WHERE v.fecha_venta >= ? AND v.fecha_venta < ?');
    $stmt->execute([$date . ' 00:00:00', $parsed->modify('+1 day')->format('Y-m-d') . ' 00:00:00']);
    $report = $stmt->fetch();
}
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><p class="eyebrow">RESULTADOS</p><h1>Reporte diario</h1><p>Ventas y costos según los valores registrados en cada venta.</p></div></div>
<form class="panel date-filter" method="get"><div><label for="fecha">Fecha</label><input type="date" id="fecha" name="fecha" min="1000-01-01" max="9999-12-30" value="<?= e($date) ?>" required></div><button class="button" type="submit">Consultar</button></form>
<?php if (isset($error)): ?><div class="notice error" role="alert"><?= e($error) ?></div><?php else: ?>
<p class="report-label">Resultados del <?= e($date) ?> · <?= e($report['numero_ventas']) ?> venta(s)</p>
<div class="cards report-cards"><div class="panel metric"><span>Ventas</span><strong><?= money($report['ingresos']) ?></strong></div><div class="panel metric"><span>Costo</span><strong><?= money($report['costo']) ?></strong></div><div class="panel metric highlight"><span>Ganancia bruta</span><strong><?= money((float) $report['ingresos'] - (float) $report['costo']) ?></strong></div></div>
<p class="hint">Ganancia bruta = ventas − costo de los productos vendidos. No incluye otros gastos.</p>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
