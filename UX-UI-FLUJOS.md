# Flujos y pantallas UX/UI

## Tareas principales

El usuario registra productos, abre su caja, vende y consulta reportes. El flujo de negocio y sus reglas están descritos en `AGENTS.md`.

## Mapa de pantallas

| Recorrido | Vistas Blade | Qué debe entender el usuario |
| --- | --- | --- |
| Acceso y panel | `auth/login.blade.php`, `dashboard.blade.php` | Sesión y acciones disponibles. |
| Productos | `products/index.blade.php` y parciales | Stock, precio y operaciones de catálogo. |
| Caja | `cash-boxes/index.blade.php` y parciales | Apertura, movimientos, saldo y cierre. |
| Venta | `sales/index.blade.php` y parciales | Cliente, detalle, disponibilidad y total. |
| Control | `inventory-counts/`, `reports/`, `audit/`, `users/` | Revisar diferencias, resultados y permisos. |

Las vistas están bajo `resources/views/`. Los componentes reutilizables se encuentran en `components/atoms` y `components/molecules`.

## Prueba práctica

Pedir a un vendedor que abra caja y registre una venta. Comprobar si entiende los mensajes de stock insuficiente y el saldo final. Revisar también el cierre de caja y las pantallas en móvil. `AGENTS.md` documenta reglas técnicas que no deben inferirse solo desde la interfaz.
