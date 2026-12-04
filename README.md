# Coff3lux: sistema de cafetería

Aplicación sencilla de PHP y MySQL para WampServer. Utiliza las tablas existentes de `cafeteria_coff3lux` y no necesita instalar dependencias ni ejecutar migraciones.

## Configuración

1. Inicia WampServer y comprueba que Apache y MySQL estén activos. Confirma que la base `cafeteria_coff3lux` está importada en la instancia MySQL (no en MariaDB).
2. Revisa `config/database.php`. La configuración inicial utiliza `127.0.0.1`, puerto `3306`, usuario `root` y contraseña vacía, valores comprobados en esta instalación. Si tu conexión cambia, modifícalos allí. El usuario necesita permisos de lectura y para insertar en `ventas` y `detalle_venta`.
3. Abre `http://localhost/Cafeter%C3%ADa/` en el navegador. El nombre de la carpeta lleva tilde; el navegador también puede codificarla automáticamente.

## Cómo probar

- **Productos:** abre Productos y comprueba los nombres, categorías y precios.
- **Nueva venta:** introduce cantidades positivas en al menos dos productos, elige un método de pago y revisa el total estimado. Pulsa Confirmar venta. La operación crea datos reales en tu base y muestra el número y el total guardados. El servidor consulta de nuevo los precios y costos y registra cabecera y detalles en una sola transacción.
- **Historial:** abre la venta recién creada para revisar sus productos, cantidades, precios unitarios y subtotales.
- **Reporte diario:** selecciona la fecha de la venta y comprueba ventas, costo y ganancia bruta. Como referencia, las ventas preexistentes son del 29/11/2026.
- **Validación:** intenta confirmar sin productos o sin método de pago. El formulario debe impedir o rechazar la operación.

Se requiere JavaScript para mostrar la vista previa y habilitar la confirmación. La validación y el cálculo definitivo se realizan también en el servidor. Las fechas de nuevas ventas usan la zona horaria `America/Mexico_City`; se puede cambiar en `includes/bootstrap.php`.

Los precios y costos unitarios se guardan en `detalle_venta` para conservarlos históricamente. El total se calcula sumando los detalles; la ganancia bruta no descuenta otros gastos. El nombre del producto y el método de pago se consultan de las tablas actuales, ya que la estructura original no almacena copias históricas de esos nombres.
