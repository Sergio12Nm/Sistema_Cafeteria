<?php
require __DIR__ . '/includes/bootstrap.php';
require_admin();
$title = 'Historial de ventas';
$pdo = db();
// Calcula el total de cada venta con los precios guardados en sus detalles.
// LEFT JOIN también permite mostrar una venta que no tenga detalles.
$stmt = $pdo->prepare('SELECT v.id_venta, v.fecha_venta, m.nombre_metodo, COALESCE(SUM(d.cantidad * d.precio_unitario), 0) AS total FROM ventas v JOIN metodos_pago m ON m.id_metodo = v.id_metodo LEFT JOIN detalle_venta d ON d.id_venta = v.id_venta GROUP BY v.id_venta, v.fecha_venta, m.nombre_metodo ORDER BY v.fecha_venta DESC, v.id_venta DESC');
$stmt->execute();
$sales = $stmt->fetchAll();
// Obtiene los productos vendidos; el nombre proviene del catálogo actual.
$stmt = $pdo->prepare('SELECT d.id_venta, p.nombre_producto, d.cantidad, d.precio_unitario, d.costo_unitario FROM detalle_venta d JOIN productos p ON p.id_producto = d.id_producto ORDER BY d.id_venta DESC, d.id_detalle');
$stmt->execute();
// Agrupa las filas por ID para encontrar fácilmente los detalles de cada venta.
$details = [];
foreach ($stmt as $detail) {
    $details[$detail['id_venta']][] = $detail;
}
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><p class="eyebrow">CONSULTA</p><h1>Historial de ventas</h1><p>Ventas registradas y productos incluidos en cada una.</p></div><a class="button" href="venta.php">Nueva venta</a></div>
<?php if (!$sales): ?><div class="panel empty">Aún no hay ventas registradas.</div><?php endif; ?>
<?php foreach ($sales as $sale): ?>
    <details class="panel sale-card"><summary><span><strong>Venta #<?= e($sale['id_venta']) ?></strong><small><?= e($sale['fecha_venta']) ?> · <?= e($sale['nombre_metodo']) ?></small></span><span class="sale-total"><?= money($sale['total']) ?> <span aria-hidden="true">⌄</span></span></summary>
        <div class="table-wrap"><table><thead><tr><th>Producto</th><th class="number">Cantidad</th><th class="number">Precio unitario</th><th class="number">Subtotal</th></tr></thead><tbody>
        <?php foreach ($details[$sale['id_venta']] ?? [] as $item): ?><tr><td><?= e($item['nombre_producto']) ?></td><td class="number"><?= e($item['cantidad']) ?></td><td class="number"><?= money($item['precio_unitario']) ?></td><td class="number"><?= money((float) $item['precio_unitario'] * (int) $item['cantidad']) ?></td></tr><?php endforeach; ?>
        <?php if (empty($details[$sale['id_venta']])): ?><tr><td colspan="4">Esta venta no tiene detalles.</td></tr><?php endif; ?>
        </tbody></table></div>
        <div class="sale-actions"><a class="button button-small" href="ticket.php?id=<?= e($sale['id_venta']) ?>">Ver e imprimir ticket</a></div>
    </details>
<?php endforeach; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
