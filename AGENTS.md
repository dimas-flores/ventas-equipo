# AGENTS.md — SISventas

## Contexto

SISventas es una aplicación web de ventas e inventario construida con Laravel 12 (PHP 8.2+). Usa Blade, Tailwind CSS, Vite y Alpine.js en el frontend; Laravel Breeze para autenticación; y `spatie/laravel-permission` para roles y permisos.

Los módulos de negocio son:

- Productos e inventario (`products`, `Product`, `ProductBatch`).
- Ventas (`sales`, `sale_details`, `Sale`, `SaleDetail`, `Customer`).
- Caja (`cash_boxes`, `cash_box_movements`, `CashBox`, `CashBoxMovement`).
- Usuarios y roles (`users`, `User`, Spatie Permission).

## Mapa rápido

- Rutas web: `routes/web.php`; autenticación: `routes/auth.php`.
- Controladores: `app/Http/Controllers/`.
- Modelos y relaciones: `app/Models/`.
- Políticas y registro de Gates: `app/Policies/`, `app/Providers/AppServiceProvider.php`.
- Migraciones y seeders: `database/migrations/`, `database/seeders/`.
- Vistas Blade: `resources/views/`; los componentes atomizados están en `resources/views/components/atoms` y `molecules`.
- JavaScript y estilos: `resources/js/`, `resources/css/`.

## Flujo de negocio esencial

1. El usuario se autentica y abre su propia caja (`cash_boxes.status = open`). Sin caja abierta no puede crear una venta.
2. Al crear una venta, se busca o crea el cliente por `document_id` y se crean la venta y sus detalles dentro de una transacción de base de datos.
3. Cada detalle valida el stock, reduce `products.stock` y conserva el precio enviado en la venta.
4. La venta registra una entrada en la caja abierta del vendedor e incrementa `total_entries`.
5. Al eliminar una venta se restaura el stock y se elimina el movimiento de caja asociado. Al editarla se repone primero el stock de los detalles previos y luego se procesa el nuevo detalle.
6. El saldo de cierre es `opening_balance + total_entries - total_exits`; cerrar una caja fija ese saldo y cambia su estado a `closed`.

## Invariantes y precauciones

- Las mutaciones de venta deben seguir siendo atómicas. Usa `DB::transaction()` o el patrón transaccional ya empleado.
- No permitas que el stock sea negativo. Si se modifica la lógica de ventas, conserva la validación de disponibilidad y los rollback.
- La caja abierta es por usuario. Los ingresos/salidas manuales y la venta se vinculan a la caja abierta del usuario autenticado.
- Los administradores pasan las políticas globalmente. Las ventas de usuarios no administradores se filtran por `user_id` y las políticas limitan ver/editar/eliminar a su dueño.
- Los lotes se crean al registrar productos, pero las ventas actualmente reducen el stock agregado de `products`; no descuentan ni seleccionan `product_batches`.
- Mantén los valores de estado y tipo que usa el código: `open`/`closed`, `entry`/`exit`, y `completed` para una venta creada.
- `sale_price` se calcula inicialmente como costo × 1.2; el formulario de venta puede enviar el precio del detalle. No asumas que ambos siempre coinciden.

## Deuda técnica conocida

- `SISTEMA_VENTAS_DOCUMENTACION.md` contiene nombres y comportamientos antiguos (por ejemplo rutas en español y estados distintos). El código y las migraciones son la fuente de verdad.
- El cálculo de impuesto no es consistente: `store()` desglosa un total con IGV incluido (`total / 1.19`), mientras que `update()` calcula `total * 0.19`. Corregirlo requiere una decisión funcional y pruebas de regresión.
- Al borrar una venta se borra su movimiento de caja, pero no se decrementa `cash_boxes.total_entries`; cualquier cambio en ese flujo debe mantener ambos datos consistentes.
- `ProductController` no aplica explícitamente autorización en sus acciones; no endurecer o relajar permisos sin revisar rutas, políticas y vistas.
- `DatabaseSeeder` presupone que existe el usuario con ID 1 y el rol `admin`; para entornos nuevos, ejecuta/ajusta los seeders de roles antes de depender de él.

## Desarrollo y verificación

Desde la raíz del repositorio:

```sh
composer setup       # instala dependencias, crea .env, genera key, migra, instala y compila assets
composer dev         # servidor Laravel, cola, logs y Vite en paralelo
composer test        # limpia config y ejecuta la suite
npm run build        # valida la compilación de frontend
vendor/bin/pint      # formatea PHP
```

No versionar `.env`, `vendor/`, `node_modules/`, logs ni artefactos de compilación. Antes de modificar una ruta, un modelo o una migración, busca sus consumidores y acompaña cambios de lógica crítica con pruebas Feature.
