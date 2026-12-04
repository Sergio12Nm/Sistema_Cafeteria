<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();
$title = 'Nueva venta';
$pdo = db();
$errors = [];
$quantities = [];
$selectedMethod = '';

// Solo se intenta registrar una venta cuando se envía el formulario por POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Comprueba el token de la sesión antes de procesar los datos recibidos.
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        $errors[] = 'La sesión del formulario venció. Recarga la página e inténtalo de nuevo.';
    }
    $selectedMethod = $_POST['metodo'] ?? '';
    if (!is_string($selectedMethod) || !preg_match('/^[1-9][0-9]{0,9}$/', $selectedMethod) || (float) $selectedMethod > 2147483647) {
        $errors[] = 'Selecciona un método de pago válido.';
        $selectedMethod = '';
    }
    // Acepta identificadores válidos y cantidades enteras entre 0 y 10000.
    $input = $_POST['cantidad'] ?? null;
    if (!is_array($input) || count($input) > 1000) {
        $errors[] = 'Las cantidades enviadas no son válidas.';
    } else {
        foreach ($input as $id => $quantity) {
            $id = (string) $id;
            if (!preg_match('/^[1-9][0-9]{0,9}$/', $id) || (float) $id > 2147483647 || !is_string($quantity) || !preg_match('/^(0|[1-9][0-9]{0,3}|10000)$/', $quantity)) {
                $errors[] = 'Usa cantidades enteras entre 0 y 10000 para cada producto.';
                break;
            }
            // Los productos con cantidad cero no forman parte de la venta.
            if ((int) $quantity > 0) {
                $quantities[(int) $id] = (int) $quantity;
            }
        }
        if (!$quantities && !$errors) {
            $errors[] = 'Agrega al menos un producto a la venta.';
        }
    }

    if (!$errors) {
        try {
            // Cabecera y detalles se confirman juntos; si algo falla se revierten.
            $pdo->beginTransaction();
            // FOR SHARE mantiene estables las filas consultadas durante la transacción.
            $methodStmt = $pdo->prepare('SELECT id_metodo FROM metodos_pago WHERE id_metodo = ? FOR SHARE');
            $methodStmt->execute([$selectedMethod]);
            if (!$methodStmt->fetch()) {
                throw new DomainException('El método de pago seleccionado ya no existe.');
            }
            // Los precios y costos se leen de la base dentro de la transacción, nunca del formulario.
            ksort($quantities); // Consulta los productos siempre en el mismo orden.
            $productStmt = $pdo->prepare('SELECT id_producto, precio, costo FROM productos WHERE id_producto = ? FOR SHARE');
            $items = [];
            foreach ($quantities as $id => $quantity) {
                $productStmt->execute([$id]);
                $product = $productStmt->fetch();
                if (!$product || (float) $product['precio'] < 0 || (float) $product['costo'] < 0) {
                    throw new DomainException('Uno de los productos ya no existe o tiene un precio o costo inválido.');
                }
                $items[] = [$id, $quantity, $product['precio'], $product['costo']];
            }
            // Primero se guarda la cabecera y se obtiene su ID para los detalles.
            $saleStmt = $pdo->prepare('INSERT INTO ventas (fecha_venta, id_metodo) VALUES (?, ?)');
            $saleStmt->execute([date('Y-m-d H:i:s'), $selectedMethod]);
            $saleId = (int) $pdo->lastInsertId();
            // Se guardan copias del precio y costo actuales para conservar el historial.
            $detailStmt = $pdo->prepare('INSERT INTO detalle_venta (id_venta, id_producto, cantidad, precio_unitario, costo_unitario) VALUES (?, ?, ?, ?, ?)');
            foreach ($items as [$id, $quantity, $price, $cost]) {
                $detailStmt->execute([$saleId, $id, $quantity, $price, $cost]);
            }
            // El total se obtiene en el servidor con los valores guardados, no con el total mostrado por JavaScript.
            $totalStmt = $pdo->prepare('SELECT COALESCE(SUM(cantidad * precio_unitario), 0) FROM detalle_venta WHERE id_venta = ?');
            $totalStmt->execute([$saleId]);
            $total = $totalStmt->fetchColumn();
            $pdo->commit();
            // Guarda un aviso temporal y redirige para evitar reenviar el formulario al recargar.
            $_SESSION['sale_success'] = ['id' => $saleId, 'total' => $total];
            unset($_SESSION['csrf']);
            header('Location: venta.php');
            exit;
        } catch (Throwable $exception) {
            // No deja una venta parcialmente registrada si ocurre un error.
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $exception instanceof DomainException ? $exception->getMessage() : 'No se pudo registrar la venta. Inténtalo nuevamente.';
        }
    }
}
// Carga los datos necesarios para mostrar el formulario, incluso si hubo errores.
$productStmt = $pdo->prepare('SELECT p.id_producto, p.nombre_producto, p.precio, c.nombre_categoria FROM productos p LEFT JOIN categorias c ON c.id_categoria = p.id_categoria ORDER BY c.nombre_categoria, p.nombre_producto');
$productStmt->execute();
$products = $productStmt->fetchAll();
$methodStmt = $pdo->prepare('SELECT id_metodo, nombre_metodo FROM metodos_pago ORDER BY nombre_metodo');
$methodStmt->execute();
$methods = $methodStmt->fetchAll();
$success = $_SESSION['sale_success'] ?? null; // El aviso se muestra una sola vez.
unset($_SESSION['sale_success']);
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><p class="eyebrow">PUNTO DE VENTA</p><h1>Nueva venta</h1><p>Indica la cantidad de cada producto y elige cómo se pagará.</p></div></div>
<?php if ($success): ?><div class="notice success" role="status">Venta #<?= e($success['id']) ?> registrada. Total: <strong><?= money($success['total']) ?></strong>. <a class="button button-small" href="ticket.php?id=<?= e($success['id']) ?>">Ver e imprimir ticket</a></div><?php endif; ?>
<?php if ($errors): ?><div class="notice error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<?php if (!$products || !$methods): ?><div class="notice error">Se necesitan productos y métodos de pago registrados para crear una venta.</div><?php endif; ?>
<form method="post" id="sale-form">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <div class="panel table-wrap"><table><thead><tr><th>Producto</th><th>Categoría</th><th class="number">Precio</th><th>Cantidad</th><th class="number">Subtotal</th></tr></thead><tbody>
    <?php foreach ($products as $product): $id = (int) $product['id_producto']; ?>
        <tr><td><strong><?= e($product['nombre_producto']) ?></strong></td><td><?= e($product['nombre_categoria'] ?? 'Sin categoría') ?></td><td class="number"><?= money($product['precio']) ?></td><td><label class="sr-only" for="quantity-<?= $id ?>">Cantidad de <?= e($product['nombre_producto']) ?></label><input class="quantity" id="quantity-<?= $id ?>" type="number" name="cantidad[<?= $id ?>]" min="0" max="10000" step="1" value="<?= e($quantities[$id] ?? 0) ?>" data-price="<?= e($product['precio']) ?>" required></td><td class="number subtotal">—</td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <div class="panel checkout"><div><label for="metodo">Método de pago</label><select id="metodo" name="metodo" required><option value="">Selecciona una opción</option><?php foreach ($methods as $method): ?><option value="<?= e($method['id_metodo']) ?>" <?= (string) $method['id_metodo'] === $selectedMethod ? 'selected' : '' ?>><?= e($method['nombre_metodo']) ?></option><?php endforeach; ?></select></div><div class="checkout-total"><span>Total estimado</span><strong id="total">$0.00</strong><small>El servidor recalcula el total al registrar la venta.</small></div><button class="button" type="submit" disabled>Confirmar venta</button></div>
    <noscript><p>Activa JavaScript para ver el total antes de confirmar la venta.</p></noscript>
</form>
<script src="assets/js/venta.js" defer></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
