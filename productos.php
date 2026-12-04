<?php
require __DIR__ . '/includes/bootstrap.php';
require_admin();
$title = 'Productos';
// LEFT JOIN conserva en el listado los productos que no tienen categoría asignada.
$stmt = db()->prepare('SELECT p.nombre_producto, p.descripcion, p.precio, c.nombre_categoria FROM productos p LEFT JOIN categorias c ON c.id_categoria = p.id_categoria ORDER BY c.nombre_categoria, p.nombre_producto');
$stmt->execute();
$productos = $stmt->fetchAll(); // Cada fila contiene un producto y su categoría.
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><p class="eyebrow">NUESTRO MENÚ</p><h1>Productos</h1><p>Consulta los productos disponibles y sus precios.</p></div><a class="button" href="venta.php">Nueva venta</a></div>
<div class="panel table-wrap">
    <table><thead><tr><th>Producto</th><th>Categoría</th><th class="number">Precio</th></tr></thead><tbody>
    <?php foreach ($productos as $producto): ?>
        <tr><td><strong><?= e($producto['nombre_producto']) ?></strong><?php if ($producto['descripcion']): ?><small><?= e($producto['descripcion']) ?></small><?php endif; ?></td><td><?= e($producto['nombre_categoria'] ?? 'Sin categoría') ?></td><td class="number"><?= money($producto['precio']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$productos): ?><tr><td colspan="3">No hay productos registrados.</td></tr><?php endif; ?>
    </tbody></table>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
