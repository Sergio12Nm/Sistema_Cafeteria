<?php
require __DIR__ . '/includes/bootstrap.php';
$me = require_admin();
// Solo estas tablas y columnas pueden usarse para construir consultas.
$schemas = [
    'categorias' => ['label'=>'Categorías', 'keys'=>['id_categoria'], 'fields'=>['id_categoria'=>['ID','auto'], 'nombre_categoria'=>['Nombre','text',50], 'descripcion'=>['Descripción','optional',150]]],
    'productos' => ['label'=>'Productos', 'keys'=>['id_producto'], 'fields'=>['id_producto'=>['ID','auto'], 'nombre_producto'=>['Nombre','text',100], 'descripcion'=>['Descripción','optional',200], 'precio'=>['Precio','decimal'], 'costo'=>['Costo','decimal'], 'id_categoria'=>['Categoría','fk_optional','categorias','id_categoria','nombre_categoria']]],
    'ingredientes' => ['label'=>'Ingredientes', 'keys'=>['id_ingrediente'], 'fields'=>['id_ingrediente'=>['ID','auto'], 'nombre_ingrediente'=>['Nombre','text',100], 'unidad_medida'=>['Unidad de medida','optional',30]]],
    'producto_ingrediente' => ['label'=>'Recetas', 'keys'=>['id_producto','id_ingrediente'], 'fields'=>['id_producto'=>['Producto','fk','productos','id_producto','nombre_producto'], 'id_ingrediente'=>['Ingrediente','fk','ingredientes','id_ingrediente','nombre_ingrediente'], 'cantidad'=>['Cantidad','decimal_positive']]],
    'metodos_pago' => ['label'=>'Métodos de pago', 'keys'=>['id_metodo'], 'fields'=>['id_metodo'=>['ID','auto'], 'nombre_metodo'=>['Nombre','text',50]]],
    'ventas' => ['label'=>'Ventas', 'keys'=>['id_venta'], 'fields'=>['id_venta'=>['ID','auto'], 'fecha_venta'=>['Fecha y hora','datetime'], 'id_metodo'=>['Método de pago','fk','metodos_pago','id_metodo','nombre_metodo']]],
    'detalle_venta' => ['label'=>'Detalles de venta', 'keys'=>['id_detalle'], 'fields'=>['id_detalle'=>['ID','auto'], 'id_venta'=>['Venta','fk','ventas','id_venta','id_venta'], 'id_producto'=>['Producto','fk','productos','id_producto','nombre_producto'], 'cantidad'=>['Cantidad','integer'], 'precio_unitario'=>['Precio unitario','decimal'], 'costo_unitario'=>['Costo unitario','decimal']]],
    'usuarios' => ['label'=>'Usuarios', 'keys'=>['id_usuario'], 'fields'=>['id_usuario'=>['ID','auto'], 'nombre'=>['Nombre','text',100], 'usuario'=>['Usuario','text',50], 'contrasena'=>['Contraseña','password'], 'rol'=>['Rol','role'], 'activo'=>['Activo','active']]],
];
$table = $_GET['tabla'] ?? 'productos';
if (!is_string($table) || !isset($schemas[$table])) { http_response_code(404); exit('Tabla no encontrada.'); }
$schema = $schemas[$table]; $fields = $schema['fields']; $keys = $schema['keys']; $pdo = db(); $error = ''; $edit = null;
function key_values($input, array $keys): ?array {
    if (!is_array($input)) return null;
    $values = [];
    foreach ($keys as $key) {
        $v = $input[$key] ?? null;
        if (!is_string($v) || !preg_match('/^[1-9][0-9]{0,9}$/', $v) || (float)$v > 2147483647) return null;
        $values[$key] = $v;
    }
    return $values;
}
$where = implode(' AND ', array_map(static fn($k) => "`$k` = ?", $keys));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $original = key_values($_POST['key'] ?? null, $keys);
    try {
        if ($action === 'delete') {
            if (!$original) throw new DomainException('Registro inválido.');
            if ($table === 'usuarios' && (int)$original['id_usuario'] === (int)$me['id_usuario']) throw new DomainException('No puedes eliminar tu propia cuenta.');
            $stmt = $pdo->prepare("DELETE FROM `$table` WHERE $where"); $stmt->execute(array_values($original));
        } elseif ($action === 'save') {
            $editing = ($_POST['editing'] ?? '') === '1';
            if ($editing && !$original) throw new DomainException('Registro inválido.');
            $values = [];
            foreach ($fields as $name => $spec) {
                $type = $spec[1]; if ($type === 'auto') continue;
                $v = $_POST['field'][$name] ?? null;
                if (!is_string($v)) throw new DomainException('Completa todos los campos requeridos.');
                if ($type !== 'password') $v = trim($v);
                if ($type === 'password') {
                    if ($editing && $v === '') continue;
                    if (strlen($v) < 8 || strlen($v) > 255) throw new DomainException('La contraseña debe tener entre 8 y 255 caracteres.');
                    $v = password_hash($v, PASSWORD_DEFAULT);
                } elseif (in_array($type, ['text','optional'], true)) {
                    if (($type === 'text' && $v === '') || mb_strlen($v, 'UTF-8') > $spec[2]) throw new DomainException('Revisa el campo ' . $spec[0] . '.');
                    if ($type === 'optional' && $v === '') $v = null;
                } elseif ($type === 'fk' || $type === 'fk_optional') {
                    if ($type === 'fk_optional' && $v === '') $v = null;
                    elseif (!preg_match('/^[1-9][0-9]{0,9}$/', $v) || (float)$v > 2147483647) throw new DomainException('Selecciona un valor válido para ' . $spec[0] . '.');
                } elseif ($type === 'integer') {
                    if (!preg_match('/^[1-9][0-9]{0,8}$/', $v)) throw new DomainException('La cantidad debe ser un entero positivo.');
                } elseif ($type === 'decimal' || $type === 'decimal_positive') {
                    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $v) || ($type === 'decimal_positive' && (float)$v <= 0)) throw new DomainException('Revisa el importe o cantidad de ' . $spec[0] . '.');
                } elseif ($type === 'datetime') {
                    $v = strlen($v) === 16 ? $v . ':00' : $v;
                    $dt = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s', $v);
                    if (!$dt || $dt->format('Y-m-d\TH:i:s') !== $v || $dt->format('Y') < '1000') throw new DomainException('Fecha y hora inválidas.');
                    $v = $dt->format('Y-m-d H:i:s');
                } elseif ($type === 'role' && !in_array($v, ['administrador','vendedor'], true)) throw new DomainException('Rol inválido.');
                elseif ($type === 'active' && !in_array($v, ['0','1'], true)) throw new DomainException('Estado inválido.');
                $values[$name] = $v;
            }
            if ($table === 'usuarios' && $editing && (int)$original['id_usuario'] === (int)$me['id_usuario'] && ($values['rol'] !== 'administrador' || $values['activo'] !== '1')) throw new DomainException('No puedes desactivar tu cuenta ni quitarte el rol de administrador.');
            if ($editing) {
                $set = implode(', ', array_map(static fn($n) => "`$n` = ?", array_keys($values)));
                $stmt = $pdo->prepare("UPDATE `$table` SET $set WHERE $where"); $stmt->execute(array_merge(array_values($values), array_values($original)));
            } else {
                $cols = implode(', ', array_map(static fn($n) => "`$n`", array_keys($values)));
                $stmt = $pdo->prepare("INSERT INTO `$table` ($cols) VALUES (" . implode(', ', array_fill(0, count($values), '?')) . ')'); $stmt->execute(array_values($values));
            }
        } else throw new DomainException('Operación inválida.');
        $_SESSION['admin_notice'] = 'Operación realizada correctamente.';
        header('Location: admin.php?tabla=' . urlencode($table)); exit;
    } catch (DomainException $ex) { $error = $ex->getMessage(); }
      catch (PDOException $ex) { $error = 'No se pudo guardar o eliminar. Comprueba que no haya valores duplicados y que existan las referencias; los registros relacionados impiden eliminar.'; }
}
if (isset($_GET['edit'])) {
    $original = key_values($_GET['edit'], $keys);
    if (!$original) { http_response_code(400); exit('Registro inválido.'); }
    $stmt = $pdo->prepare("SELECT * FROM `$table` WHERE $where"); $stmt->execute(array_values($original)); $edit = $stmt->fetch();
    if (!$edit) { http_response_code(404); exit('Registro no encontrado.'); }
}
$rows = $pdo->query("SELECT * FROM `$table` ORDER BY " . implode(', ', array_map(static fn($k) => "`$k` DESC", $keys)))->fetchAll();
$options = [];
foreach ($fields as $name => $spec) if (in_array($spec[1], ['fk','fk_optional'], true)) {
    $options[$name] = $pdo->query("SELECT `{$spec[3]}` AS id, `{$spec[4]}` AS nombre FROM `{$spec[2]}` ORDER BY `{$spec[4]}`")->fetchAll();
}
$notice = $_SESSION['admin_notice'] ?? ''; unset($_SESSION['admin_notice']);
$title = 'Administración'; require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><p class="eyebrow">ADMINISTRADOR</p><h1>Administración</h1><p>Consulta y administra los registros de cada tabla.</p></div></div>
<nav class="admin-nav" aria-label="Tablas"><?php foreach ($schemas as $name => $item): ?><a class="button button-small" href="admin.php?tabla=<?= e($name) ?>" <?= $name === $table ? 'aria-current="page"' : '' ?>><?= e($item['label']) ?></a><?php endforeach; ?></nav>
<h2><?= e($schema['label']) ?></h2>
<?php if ($notice): ?><div class="notice success" role="status"><?= e($notice) ?></div><?php endif; ?>
<?php if ($error): ?><div class="notice error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form class="panel admin-form" method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="editing" value="<?= $edit ? '1' : '0' ?>">
<?php if ($edit): foreach ($keys as $key): ?><input type="hidden" name="key[<?= e($key) ?>]" value="<?= e($edit[$key]) ?>"><?php endforeach; endif; ?>
<?php foreach ($fields as $name => $spec): if ($spec[1] === 'auto') continue; $type = $spec[1]; $value = $edit[$name] ?? ''; if ($type === 'password') $value = ''; if ($type === 'datetime' && $value) $value = date('Y-m-d\TH:i:s', strtotime($value)); ?>
<div><label for="field-<?= e($name) ?>"><?= e($spec[0]) ?><?= $type === 'password' && $edit ? ' (dejar vacía para conservar)' : '' ?></label>
<?php if (in_array($type, ['fk','fk_optional'], true)): ?><select id="field-<?= e($name) ?>" name="field[<?= e($name) ?>]" <?= $type === 'fk' ? 'required' : '' ?>><option value="">Selecciona</option><?php foreach ($options[$name] as $option): ?><option value="<?= e($option['id']) ?>" <?= (string)$value === (string)$option['id'] ? 'selected' : '' ?>><?= e($option['nombre']) ?> (<?= e($option['id']) ?>)</option><?php endforeach; ?></select>
<?php elseif ($type === 'role' || $type === 'active'): $choices = $type === 'role' ? ['administrador'=>'Administrador','vendedor'=>'Vendedor'] : ['1'=>'Sí','0'=>'No']; ?><select id="field-<?= e($name) ?>" name="field[<?= e($name) ?>]"><?php foreach ($choices as $v => $label): ?><option value="<?= e($v) ?>" <?= (string)$value === (string)$v ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
<?php else: $htmlType = $type === 'password' ? 'password' : ($type === 'datetime' ? 'datetime-local' : (in_array($type, ['integer','decimal','decimal_positive'], true) ? 'number' : 'text')); ?><input id="field-<?= e($name) ?>" name="field[<?= e($name) ?>]" type="<?= e($htmlType) ?>" <?= $type === 'datetime' ? 'step="1"' : '' ?> value="<?= e($value) ?>" <?= $type !== 'optional' && !($type === 'password' && $edit) ? 'required' : '' ?> <?= in_array($type, ['integer','decimal','decimal_positive'], true) ? 'min="' . ($type === 'integer' ? '1' : ($type === 'decimal_positive' ? '0.01' : '0')) . '" step="' . ($type === 'integer' ? '1' : '0.01') . '"' : '' ?> <?= in_array($type, ['text','optional'], true) ? 'maxlength="' . (int)$spec[2] . '"' : '' ?> <?= $type === 'password' ? 'minlength="8" maxlength="255" autocomplete="new-password"' : '' ?>><?php endif; ?></div>
<?php endforeach; ?><div class="actions"><button class="button" type="submit"><?= $edit ? 'Guardar cambios' : 'Agregar' ?></button><?php if ($edit): ?><a class="button" href="admin.php?tabla=<?= e($table) ?>">Cancelar</a><?php endif; ?></div></form>
<div class="panel table-wrap"><table><thead><tr><?php foreach ($fields as $name => $spec): if ($spec[1] !== 'password'): ?><th><?= e($spec[0]) ?></th><?php endif; endforeach; ?><th>Acciones</th></tr></thead><tbody>
<?php foreach ($rows as $row): $query = http_build_query(['tabla'=>$table,'edit'=>array_intersect_key($row, array_flip($keys))]); ?><tr><?php foreach ($fields as $name => $spec): if ($spec[1] !== 'password'): ?><td><?= e($row[$name] ?? '—') ?></td><?php endif; endforeach; ?><td><div class="actions"><?php if ($table === 'ventas'): ?><a class="button button-small" href="ticket.php?id=<?= e($row['id_venta']) ?>">Ver e imprimir ticket</a><?php endif; ?><a class="button button-small" href="admin.php?<?= e($query) ?>">Editar</a><form method="post" onsubmit="return confirm('¿Eliminar este registro?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><?php foreach ($keys as $key): ?><input type="hidden" name="key[<?= e($key) ?>]" value="<?= e($row[$key]) ?>"><?php endforeach; ?><button class="button button-small" type="submit">Eliminar</button></form></div></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="<?= count($fields) + 1 ?>">No hay registros.</td></tr><?php endif; ?></tbody></table></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
