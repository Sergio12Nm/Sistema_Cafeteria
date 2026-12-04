<?php
require __DIR__ . '/includes/bootstrap.php';
require_admin();
$title = 'Reporte por período';
$desde = $_GET['desde'] ?? date('Y-m-01');
$hasta = $_GET['hasta'] ?? date('Y-m-d');
function fecha_valida($date): bool {
    if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) return false;
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $parsed && $parsed->format('Y-m-d') === $date && $date >= '1000-01-01' && $date < '9999-12-31';
}
if (!fecha_valida($desde) || !fecha_valida($hasta) || $desde > $hasta) {
    http_response_code(400); $error = 'Selecciona fechas válidas; el inicio debe ser anterior o igual al fin.';
    $desde = date('Y-m-01'); $hasta = date('Y-m-d');
} else {
    $end = (new DateTimeImmutable($hasta))->modify('+1 day')->format('Y-m-d');
    $stmt = db()->prepare('SELECT COUNT(DISTINCT v.id_venta) AS numero_ventas, COALESCE(SUM(d.cantidad * d.precio_unitario), 0) AS ingresos, COALESCE(SUM(d.cantidad * d.costo_unitario), 0) AS costo FROM ventas v LEFT JOIN detalle_venta d ON d.id_venta = v.id_venta WHERE v.fecha_venta >= ? AND v.fecha_venta < ?');
    $stmt->execute([$desde . ' 00:00:00', $end . ' 00:00:00']); $report = $stmt->fetch();
}
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><p class="eyebrow">RESULTADOS</p><h1>Reporte por período</h1><p>Ventas y costos según los valores registrados en cada venta.</p></div></div>
<form class="panel date-filter" method="get"><div><label for="desde">Desde</label><input type="date" id="desde" name="desde" min="1000-01-01" max="9999-12-30" value="<?= e($desde) ?>" required></div><div><label for="hasta">Hasta</label><input type="date" id="hasta" name="hasta" min="1000-01-01" max="9999-12-30" value="<?= e($hasta) ?>" required></div><button class="button" type="submit">Consultar</button></form>
<?php if (isset($error)): ?><div class="notice error" role="alert"><?= e($error) ?></div><?php else: ?>
<p class="report-label">Del <?= e($desde) ?> al <?= e($hasta) ?> · <?= e($report['numero_ventas']) ?> venta(s)</p>
<div class="cards report-cards"><div class="panel metric"><span>Ventas</span><strong><?= money($report['ingresos']) ?></strong></div><div class="panel metric"><span>Costo</span><strong><?= money($report['costo']) ?></strong></div><div class="panel metric highlight"><span>Ganancia bruta</span><strong><?= money((float) $report['ingresos'] - (float) $report['costo']) ?></strong></div></div>
<p class="hint">Ganancia bruta = ventas − costo de los productos vendidos. No incluye otros gastos.</p>
<?php endif; require __DIR__ . '/includes/footer.php'; ?>