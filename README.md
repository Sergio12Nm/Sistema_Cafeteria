# Coff3lux: sistema de cafetería

Aplicación PHP y MySQL para WampServer. Utiliza las tablas existentes de `cafeteria_coff3lux`, incluida `usuarios`.

## Configuración

1. Inicia Apache y MySQL en WampServer y comprueba que la base de datos esté importada en MySQL.
2. Revisa los datos de conexión en `config/database.php`. El usuario de MySQL necesita permisos para leer, insertar, actualizar y eliminar registros en las tablas de la aplicación.
3. Abre `http://localhost/Cafeter%C3%ADa/` e inicia sesión. Las contraseñas se guardan mediante `password_hash` y se verifican con `password_verify`.

## Uso

- **Administrador:** puede registrar ventas, consultar productos e historial y utilizar Administración para crear, consultar, editar y eliminar registros de las ocho tablas: categorías, productos, ingredientes, recetas, métodos de pago, ventas, detalles de venta y usuarios. Los registros referenciados por otros no se pueden eliminar hasta resolver esas relaciones. Al editar un usuario, deja la contraseña vacía para conservarla. El administrador no puede desactivar, eliminar ni quitar el rol a su propia cuenta.
- **Vendedor:** puede registrar ventas y abrir e imprimir el ticket desde el mensaje de confirmación. La impresión usa el diálogo del navegador; el tamaño final depende de la impresora y su configuración.
- **Reporte por período:** el administrador elige las fechas inicial y final, ambas incluidas. Se muestran el número de ventas, los ingresos, el costo y la ganancia bruta. La ganancia bruta no incluye otros gastos.

Los precios y costos se guardan en los detalles de cada venta; el nombre del producto y el método de pago se consultan de las tablas actuales. Las ventas se registran en una transacción. Las fechas usan la zona horaria `America/Mexico_City`, configurable en `includes/bootstrap.php`.

Se requiere JavaScript para mostrar la vista previa de la venta y habilitar la confirmación. El servidor valida y recalcula los importes al guardar. Para cerrar la sesión utiliza **Salir**.