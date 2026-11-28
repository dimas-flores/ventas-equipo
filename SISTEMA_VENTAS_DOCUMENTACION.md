# Sistema de Ventas e Inventario - Documentación

## Arquitectura General

El sistema está dividido en tres módulos principales interconectados:

### 1. Módulo de Productos (Inventario)
- **Ubicación:** `/products`
- **Función:** Gestión del catálogo y stock
- **Modelos:** `Products`
- **Características:**
  - Tabla de 50 productos de ejemplo
  - Búsqueda dinámica en tiempo real
  - Información de stock y precios

### 2. Módulo de Ventas (Core)
- **Ubicación:** `/ventas`
- **Función:** Registrar y gestionar transacciones de venta
- **Modelos:** `Sales`, `SaleDetails`
- **Características:**
  - Crear nuevas ventas
  - Seleccionar productos y cantidades
  - Cálculo automático de totales e impuestos (19%)
  - Decremento automático de stock

### 3. Módulo de Caja (Registro de Flujo)
- **Ubicación:** `/cajas`
- **Función:** Gestionar efectivo y balance
- **Modelos:** `Caja`, `MovimientoCaja`
- **Características:**
  - Abrir/cerrar cajas
  - Registrar entradas y salidas
  - Balance en tiempo real
  - Historial transaccional

## Flujo de Venta Completo

```
DASHBOARD (Usuario ve opción de nueva venta)
        ↓
    CREAR VENTA
        ↓
    Selecciona Cliente
        ↓
    Agrega Productos
        ├── Reduce stock de PRODUCTS
        └── Calcula total + impuesto (19%)
        ↓
    GUARDAR VENTA
        ├── Registra en tabla SALES
        ├── Registra detalles en SALE_DETAILS
        ├── Decrementa stock en PRODUCTS
        └── Registra entrada automática en CAJA (si hay abierta)
        ↓
    VER DETALLE / HISTORIAL
```

## Tablas y Relaciones

### Tabla: products
```sql
- id (PK)
- category_id (FK)
- code (único)
- name
- description
- purchase_price
- sale_price
- stock (DECRECE con ventas)
- min_stock
```

### Tabla: sales
```sql
- id (PK)
- user_id (FK) - Quién registró la venta
- customer_id (FK) - Cliente
- sale_date
- total (suma de sale_details)
- tax (19% de total)
- status ('completada')
```

### Tabla: sale_details
```sql
- id (PK)
- sale_id (FK)
- product_id (FK)
- quantity
- price (precio al momento de venta)
- subtotal (qty × price)
```

### Tabla: cajas
```sql
- id (PK)
- user_id (FK)
- fecha_apertura
- fecha_cierre (NULL si está abierta)
- saldo_inicial
- total_entradas (suma automática)
- total_salidas (suma automática)
- saldo_final (inicial + entradas - salidas)
- estado ('abierta' o 'cerrada')
```

### Tabla: movimientos_caja
```sql
- id (PK)
- caja_id (FK)
- user_id (FK)
- tipo ('entrada' o 'salida')
- monto
- concepto
- descripcion
- sale_id (FK) - Vinculado a venta si aplica
```

## Interacciones Clave

### 1. Al Crear Venta
```php
// En SalesController@store
- Valida cliente y productos
- Para cada producto:
  * Verifica stock disponible
  * Crea SaleDetails
  * Decrementa stock: Product::decrement('stock', qty)
- Crea record en Sales
- Calcula impuesto (19%)
- Si hay Caja abierta:
  * Crea MovimientoCaja de tipo 'entrada'
  * Incrementa Caja->total_entradas
```

### 2. Al Editar Venta
```php
// Restaura stock antiguo (rollback)
- Incrementa stock de items eliminados
- Crea nuevos SaleDetails
- Decrementa stock nuevamente
- Recalcula totales
```

### 3. Al Eliminar Venta
```php
// Restore completo
- Incrementa stock de todos los productos
- Elimina MovimientoCaja si existe
- Elimina detalles
- Elimina venta
```

### 4. Transacciones Atómicas
- Usa `DB::beginTransaction()` y `DB::commit()`
- Si hay error, `DB::rollBack()` revierte todos los cambios
- Garantiza integridad de datos

## Dashboard

El dashboard muestra:
- **Total de Productos** (contar)
- **Stock Total** (suma)
- **Stock Bajo** (count donde stock <= min_stock)
- **Botón Nueva Venta** (acceso rápido)
- **Link al Historial de Ventas**

## Flujo Diario Recomendado

```
INICIO DE TURNO
├── Abrir Caja (saldo inicial)
└── Comprobar Stock

DURANTE EL TURNO
├── Crear Ventas (desde Dashboard)
│   ├── Cliente selecciona productos
│   ├── Stock se reduce automáticamente
│   └── Efectivo entra a la caja
├── Consultar Stock (ver si hay bajo)
└── Editar Ventas si es necesario

FIN DE TURNO
├── Cerrar Caja (balance final)
├── Ver Historial de Ventas
└── Generar Reporte
```

## Validaciones Implementadas

✅ **Stock:** No permite vender más que stock disponible
✅ **Cliente:** Requerido para toda venta
✅ **Productos:** Mínimo uno por venta
✅ **Precios:** Solo números positivos
✅ **Cantidades:** Solo números positivos enteros
✅ **Usuario:** Solo ve sus propias ventas/cajas (Policy)

## Cálculos Automáticos

- **Subtotal:** cantidad × precio unitario
- **Total:** suma de subtotales
- **Impuesto:** total × 0.19 (19%)
- **Balance Caja:** saldo_inicial + entradas - salidas
- **Stock:** stock_anterior - cantidad_vendida

## Casos de Error Manejados

❌ Stock insuficiente → Rollback + Mensaje de error
❌ Cliente no existe → Validación rechaza
❌ Venta sin productos → Validación rechaza
❌ Acceso no autorizado → Policy bloquea
❌ Datos inválidos → Validación rechaza

## Datos de Prueba

Al correr seeders:
- 50 productos con stock variado
- 1 caja cerrada (histórica)
- 1 caja abierta (actual)
- 7 movimientos de ejemplo

**Usuario de prueba:** test@example.com / password

## Próximas Mejoras Posibles

- [ ] Reportes por período
- [ ] Exportar a PDF/Excel
- [ ] Devoluciones de venta
- [ ] Descuentos y promociones
- [ ] Búsqueda avanzada de ventas
- [ ] Estadísticas de productos más vendidos
- [ ] Sistema de comisiones
- [ ] Multi-sucursal
