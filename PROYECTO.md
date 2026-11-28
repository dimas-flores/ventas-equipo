# SISventas — Guía funcional y técnica

## Propósito

SISventas es una aplicación web para operar ventas, inventario, caja y usuarios de un pequeño negocio. Está pensada para que cada vendedor gestione su jornada: abre una caja, registra ventas con productos disponibles y cierra la caja con el balance resultante.

## Stack y arquitectura

| Capa | Tecnología / ubicación |
| --- | --- |
| Backend | PHP 8.2+, Laravel 12 |
| Autenticación | Laravel Breeze; rutas en `routes/auth.php` |
| Autorización | `spatie/laravel-permission` y políticas Laravel |
| Persistencia | Eloquent, migraciones en `database/migrations/` |
| Frontend | Blade, Tailwind CSS, Alpine.js y Vite |
| Pruebas | PHPUnit / `php artisan test` |

El recorrido habitual de una solicitud es: ruta → controlador → modelo/relaciones Eloquent → vista Blade. Las políticas se registran en `app/Providers/AppServiceProvider.php` y se aplican a ventas, productos y cajas.

## Módulos

### Productos e inventario

- Rutas: `/products`.
- Código: `ProductController`, `Product`, `ProductBatch` y vistas en `resources/views/Products/`.
- Cada producto tiene código único, nombre, descripción, costo, precio de venta, stock y stock mínimo.
- Al crear productos, el sistema permite el alta en lote: calcula inicialmente `sale_price = purchase_price × 1.2` y crea un `ProductBatch` con número de lote, cantidad y vencimiento.
- El listado admite búsqueda por código, nombre o descripción y usa paginación.

### Ventas

- Rutas: `/sales`, más `GET /api/search-customers` y `GET /api/search-products` para los formularios dinámicos.
- Código: `SalesController`, `Sale`, `SaleDetail`, `Customer` y vistas en `resources/views/sales/`.
- Una venta pertenece a un usuario y a un cliente; tiene muchos detalles. Cada detalle conserva producto, cantidad, precio usado y subtotal.
- El cliente se busca por documento (`document_id`) y se crea cuando aún no existe.

### Caja

- Rutas: `/cash-boxes`, `/cash-boxes/{cashBox}/close`, `/cash-boxes/register-entry` y `/cash-boxes/register-exit`.
- Código: `CashBoxController`, `CashBox`, `CashBoxMovement` y vistas en `resources/views/cash-boxes/`.
- Cada caja pertenece a un usuario y agrupa movimientos de entrada y salida. Solo puede haber una caja abierta por usuario.
- Su balance teórico es `opening_balance + total_entries - total_exits`.

### Usuarios, autenticación y roles

- Rutas: `/users`, `/profile`, `/login`, `/register` y las rutas de recuperación/verificación de Breeze.
- Código: `UserController`, `User` y `resources/views/users/`.
- Los roles reales usados por el código son `admin` y `user`; el administrador supera las políticas globales.
- Un usuario no administrador ve solo sus ventas. Los administradores pueden operar ventas de todos los usuarios.

## Flujo de operación

```text
Autenticación
  └─> Dashboard
       ├─> Abrir caja con saldo inicial
       ├─> Consultar o registrar productos
       └─> Nueva venta (solo con caja propia abierta)
            ├─> Buscar/crear cliente por documento
            ├─> Buscar productos con stock
            ├─> Validar cantidades y disponibilidad
            ├─> Crear venta y detalles
            ├─> Descontar el stock de cada producto
            └─> Registrar una entrada por el total en la caja abierta

Fin de turno
  └─> Registrar salidas si existen → cerrar caja → persistir saldo de cierre
```

## Flujo técnico de una venta

`SalesController@store` valida cliente e ítems y abre una transacción de base de datos. Busca o crea el cliente, crea la venta inicialmente con total cero, procesa cada producto, verifica que el stock alcance, crea un `SaleDetail` y reduce `products.stock`. Después actualiza total e impuesto. Si el vendedor tiene una caja abierta, crea un `CashBoxMovement` de tipo `entry` y suma el total a `cash_boxes.total_entries`. Cualquier excepción provoca rollback y no debe dejar ventas parciales ni stock modificado.

Al editar una venta, se restaura primero el stock de los detalles previos, se eliminan esos detalles y se crean los nuevos. Al eliminarla, se restaura el stock, se elimina el movimiento de caja asociado, los detalles y finalmente la venta.

## Modelo de datos y relaciones

```text
User 1 ── * Sale * ── 1 Customer
               │
               └── * SaleDetail * ── 1 Product 1 ── * ProductBatch

User 1 ── * CashBox 1 ── * CashBoxMovement
                                └── 0..1 Sale
```

Tablas principales:

- `products`: catálogo y stock agregado.
- `product_batches`: lote, cantidad y fecha de vencimiento por producto.
- `customers`: documento e identificación del cliente.
- `sales` y `sale_details`: cabecera y líneas de una venta.
- `cash_boxes` y `cash_box_movements`: jornada de caja y sus movimientos.
- `users`, `roles`, `permissions` y tablas de Spatie: acceso y permisos.

## Reglas que deben preservarse

1. No vender sin una caja abierta del usuario autenticado.
2. No permitir stock negativo ni ventas sin al menos un ítem válido.
3. Todas las escrituras que afecten venta, detalle, stock y caja deben permanecer atómicas.
4. Mantener valores existentes: caja `open`/`closed`, movimiento `entry`/`exit` y venta nueva `completed`.
5. Un administrador tiene acceso total; un usuario normal debe quedar restringido a sus propias ventas.
6. No asumir que el inventario por lote ya se descuenta: las ventas actuales solo afectan `products.stock`.

## Estructura de directorios

```text
app/Http/Controllers/     Casos de uso HTTP
app/Models/               Entidades Eloquent y relaciones
app/Policies/             Reglas de acceso
database/migrations/      Esquema de la base de datos
database/seeders/         Datos de arranque/prueba
resources/views/          Pantallas Blade y componentes
resources/js/, css/       Activos de frontend
routes/                   Rutas web, auth y consola
tests/                    Pruebas Unit y Feature
```

## Preparación y comandos

Desde la raíz del repositorio:

```sh
composer setup       # dependencias PHP/JS, .env, key, migraciones y build
composer dev         # Laravel, cola, logs y Vite en paralelo
composer test        # limpia configuración y ejecuta pruebas
npm run build        # compila los recursos de frontend
vendor/bin/pint      # formatea el código PHP
```

Configura la conexión a base de datos en `.env` antes de migrar. No versionar `.env`, `vendor/`, `node_modules/`, logs ni recursos generados.

## Seeders

Hay seeders separados para roles/permisos, usuarios de prueba, productos, clientes y cajas. `RolesAndPermissionsSeeder` es el más seguro para crear `admin` y `user` mediante `firstOrCreate`. El `DatabaseSeeder` actual asume que ya existe el usuario con ID 1 y que existe el rol `admin`; no debe ejecutarse como único seeder sobre una base vacía sin revisar esa condición.

## Riesgos y trabajo pendiente

- La documentación histórica usa algunos nombres en español (`/ventas`, `abierta`, `entrada`) que no coinciden con el código actual; la fuente de verdad es el código, rutas y migraciones.
- El impuesto es inconsistente: al crear, se desglosa un total que incluye 19 %; al editar, se calcula como 19 % adicional del total. Hace falta definir la regla contable y cubrirla con pruebas antes de modificarla.
- Al borrar una venta se borra su movimiento de caja, pero `total_entries` no se reduce. Puede desalinear el acumulado de la caja respecto a sus movimientos.
- Los controles de acceso de productos existen como políticas, pero el controlador no las invoca explícitamente en cada acción; revisar ese diseño antes de cambiar permisos.
- Los tests actuales son en buena medida los predeterminados de Laravel. Priorizar pruebas Feature para ventas, stock, caja, autorizaciones e impuesto.

## Referencias del repositorio

- `AGENTS.md`: instrucciones específicas para agentes y mantenedores.
- `SISTEMA_VENTAS_DOCUMENTACION.md`: documento histórico del dominio; contrastarlo con la implementación antes de usarlo como especificación.
- `MODULO_CAJA_DOCUMENTACION.md` y `GUIA_USO_CAJA.md`: material adicional sobre caja.
- `FRONTEND_ATOMIZADO.md`: guía de la organización de componentes visuales.
