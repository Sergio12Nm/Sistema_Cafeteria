<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) { http_response_code(400); exit('Venta inválida.'); }
$stmt = db()->prepare('SELECT v.id_venta, v.fecha_venta, m.nombre_metodo FROM ventas v JOIN metodos_pago m ON m.id_metodo = v.id_metodo WHERE v.id_venta = ?');
$stmt->execute([$id]); $sale = $stmt->fetch();
if (!$sale) { http_response_code(404); exit('Venta no encontrada.'); }
$stmt = db()->prepare('SELECT p.nombre_producto, d.cantidad, d.precio_unitario, d.cantidad * d.precio_unitario AS subtotal FROM detalle_venta d JOIN productos p ON p.id_producto = d.id_producto WHERE d.id_venta = ? ORDER BY d.id_detalle');
$stmt->execute([$id]); $items = $stmt->fetchAll();
$total = array_sum(array_column($items, 'subtotal'));
$title = 'Ticket'; require __DIR__ . '/includes/header.php';
?>
<div class="ticket panel"><h1>Coff3lux</h1><p>Venta #<?= e($sale['id_venta']) ?><br><?= e($sale['fecha_venta']) ?><br>Pago: <?= e($sale['nombre_metodo']) ?></p>
<table><thead><tr><th>Producto</th><th>Cant.</th><th>Precio</th><th>Subtotal</th></tr></thead><tbody>
<?php foreach ($items as $item): ?><tr><td><?= e($item['nombre_producto']) ?></td><td><?= e($item['cantidad']) ?></td><td><?= money($item['precio_unitario']) ?></td><td><?= money($item['subtotal']) ?></td></tr><?php endforeach; ?>
</tbody></table><p class="ticket-total">Total: <?= money($total) ?></p><p>¡Gracias por tu compra!</p>
<button class="button no-print" onclick="window.print()">Imprimir ticket</button> <a class="button no-print" href="venta.php">Nueva venta</a> <?php if (current_user()['rol'] === 'administrador'): ?><a class="button no-print" href="historial.php">Volver al historial</a><?php endif; ?></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
