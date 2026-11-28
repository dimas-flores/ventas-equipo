# Módulo de Caja - Documentación de Implementación

## Descripción General
El módulo de Caja es un sistema transaccional que gestiona el flujo de efectivo (Entradas/Salidas) siguiendo la arquitectura CRUD de productos. Permite abrir cajas, registrar movimientos y cerrar cajas con un balance final.

## Componentes Implementados

### 1. Modelos
- **Caja.php** - Modelo principal que representa una sesión de caja
  - Relaciones: usuario, movimientos
  - Método: `calcularSaldoFinal()` - Calcula el balance
  
- **MovimientoCaja.php** - Modelo que registra entradas y salidas
  - Relaciones: caja, usuario, venta
  - Tipos: entrada, salida

### 2. Migraciones
- **2026_01_15_180000_create_cajas_table.php**
  - Campos: id, user_id, fecha_apertura, fecha_cierre, saldo_inicial, total_entradas, total_salidas, saldo_final, estado, observaciones

- **2026_01_15_180001_create_movimientos_caja_table.php**
  - Campos: id, caja_id, user_id, tipo, monto, concepto, descripcion, sale_id

### 3. Controller - CajaController
Métodos implementados:
- `index()` - Muestra caja actual y historial de cerradas
- `create()` - Formulario para abrir nueva caja
- `store()` - Guarda nueva caja
- `show()` - Detalle de caja específica
- `edit()` - Editar observaciones
- `update()` - Actualizar caja
- `cerrar()` - Cierre de caja (calcula balance final)
- `destroy()` - Eliminar caja cerrada
- `registrarEntrada()` - AJAX para registrar entrada
- `registrarSalida()` - AJAX para registrar salida

### 4. Vistas
- **cajas/index.blade.php** - Panel principal con caja actual, movimientos y historial
- **cajas/create.blade.php** - Formulario para abrir caja
- **cajas/edit.blade.php** - Editar observaciones de caja abierta
- **cajas/show.blade.php** - Detalle completo de caja con todos los movimientos

### 5. Rutas
```php
Route::resource('cajas', CajaController::class);
Route::post('/cajas/{caja}/cerrar', [CajaController::class, 'cerrar'])->name('cajas.cerrar');
Route::post('/cajas/registrar-entrada', [CajaController::class, 'registrarEntrada'])->name('cajas.registrar-entrada');
Route::post('/cajas/registrar-salida', [CajaController::class, 'registrarSalida'])->name('cajas.registrar-salida');
```

### 6. Policy - CajaPolicy
- Autorización: Solo el usuario propietario puede ver, editar o eliminar su caja
- `view()` - Verifica que el usuario sea propietario
- `update()` - Verifica que el usuario sea propietario
- `delete()` - Verifica que el usuario sea propietario

### 7. Seeder - CajaSeeder
Crea datos de ejemplo:
- 1 caja cerrada con movimientos históricos
- 1 caja abierta con movimientos actuales

## Características Principales

### Dashboard
- Tarjeta de estado de caja mostrando balance actual
- Link rápido para abrir/ver caja
- Integración con estadísticas de productos

### Panel de Caja (index)
- Visualización de caja actual abierta
- Resumen de saldos (inicial, entradas, salidas, balance final)
- Tabla de movimientos recientes en tiempo real
- Botones: Entrada, Salida, Editar, Cerrar Caja
- Historial de cajas cerradas con paginación

### Registro de Movimientos
- Modal de entrada: Concepto, monto, descripción
- Modal de salida: Concepto, monto, descripción
- Actualización dinámica con AJAX
- Validación de datos

### Cierre de Caja
- Cálculo automático de balance final
- Confirmación de cierre
- Registro de fecha de cierre
- Transición de estado a "cerrada"

## Restricciones y Validaciones
- Solo se puede abrir una caja por usuario por vez
- No se pueden editar cajas cerradas
- No se pueden eliminar cajas abiertas
- La búsqueda de productos usa AJAX sin recarga de página
- Autorización por Policy para acceso a cajas

## Integración con Otros Módulos
- **Productos**: Muestra stock y balance en dashboard
- **Sales**: Los movimientos pueden vincularse a ventas via sale_id (expandible)
- **Users**: Cada caja pertenece a un usuario específico

## Flujo de Uso Típico
1. Usuario abre nueva caja (saldo inicial)
2. Registra entradas conforme vende o recibe pagos
3. Registra salidas por gastos operativos
4. Sistema calcula balance en tiempo real
5. Al finalizar jornada, cierra la caja
6. Sistema genera historial para auditoría

## Mejoras Futuras Posibles
- Vincular movimientos a tickets de ventas automáticamente
- Reportes de caja por período
- Exportar a PDF/Excel
- Arqueo de caja (verificación física vs sistema)
- Multi-usuario por caja
- Cierre de caja masivo por rol admin
