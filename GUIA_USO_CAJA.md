# Guía de Uso - Módulo de Caja

## Acceso al Módulo

### Desde el Dashboard
1. Inicia sesión en la aplicación
2. En el dashboard verás una tarjeta "Estado Caja"
3. Si hay caja abierta: Verás el balance y un enlace "Ver caja"
4. Si no hay caja: Verás un enlace "Abrir caja"

### Acceso Directo
- URL: `http://localhost:8000/cajas`
- Solo disponible para usuarios autenticados

## Operaciones Principales

### 1. Abrir Nueva Caja

**Pasos:**
1. Haz clic en "Abrir Nueva Caja" (o "Abrir caja" desde dashboard si no hay abierta)
2. Completa el formulario:
   - **Saldo Inicial**: Cantidad de efectivo inicial (obligatorio)
   - **Observaciones**: Notas adicionales (opcional)
3. Haz clic en "Abrir Caja"

**Restricción:** Solo puede haber una caja abierta por usuario

### 2. Registrar Entrada

**Pasos:**
1. En el panel de caja abierta, haz clic en "+ Entrada"
2. Se abrirá un modal con los siguientes campos:
   - **Concepto**: Tipo de entrada (Venta, Pago de cliente, etc.)
   - **Monto**: Cantidad en pesos
   - **Descripción**: Detalles adicionales
3. Haz clic en "Guardar"
4. La entrada se registra inmediatamente sin recargar la página

**Ejemplos de Conceptos:**
- Venta
- Pago de cliente
- Reembolso
- Ingreso adicional

### 3. Registrar Salida

**Pasos:**
1. En el panel de caja abierta, haz clic en "- Salida"
2. Se abrirá un modal con los siguientes campos:
   - **Concepto**: Tipo de salida (Gasto, Pago, etc.)
   - **Monto**: Cantidad en pesos
   - **Descripción**: Detalles adicionales
3. Haz clic en "Guardar"
4. La salida se registra inmediatamente sin recargar la página

**Ejemplos de Conceptos:**
- Gasto operativo
- Mantenimiento
- Transporte
- Suministros

### 4. Ver Movimientos

**Ubicación:** Panel de caja abierta, sección "Movimientos Recientes"

**Información mostrada:**
- Hora del movimiento
- Tipo (Entrada/Salida)
- Concepto
- Monto (+/-)
- Usuario que registró

**Actualización:** Se actualiza en tiempo real cada vez que registras un movimiento

### 5. Editar Caja

**Pasos:**
1. En el panel de caja, haz clic en "Editar"
2. Puedes modificar:
   - Observaciones (solo este campo es editable)
3. Los siguientes datos son solo lectura:
   - Fecha de apertura
   - Saldo inicial
   - Total de entradas/salidas
   - Balance actual

### 6. Cerrar Caja

**Pasos:**
1. En el panel de caja, haz clic en "Cerrar Caja"
2. Se pedirá confirmación
3. El sistema calculará automáticamente:
   - Saldo final = Saldo inicial + Entradas - Salidas
   - Fecha de cierre (actual)
4. La caja cambia a estado "CERRADA"

**Importante:** Una caja cerrada NO se puede editar, solo se puede ver o eliminar

### 7. Ver Historial de Cajas Cerradas

**Ubicación:** Sección "Historial de Cajas Cerradas" en la página de cajas

**Información mostrada:**
- Fecha de apertura y cierre
- Saldo inicial
- Total de entradas
- Total de salidas
- Saldo final
- Usuario
- Botón "Ver" para detalle completo

**Paginación:** Se muestran 10 cajas por página

### 8. Ver Detalle de Caja

**Acceso:**
- Desde el historial, haz clic en "Ver"
- También se muestra cuando cierras una caja

**Información completa:**
- Estado de la caja
- Fechas de apertura y cierre
- Todos los saldos
- Tabla completa de movimientos con detalles

**Acciones disponibles:**
- Si es caja cerrada: Botón "Eliminar"
- Botón "Volver" para regresar

## Indicadores Visuales

### Estados de Caja
- **ABIERTA** (Verde): Caja activa, acepta movimientos
- **CERRADA** (Rojo): Caja finalizada, solo lectura

### Estados de Movimientos
- **Entrada** (Verde): Ingreso de dinero (+)
- **Salida** (Rojo): Egreso de dinero (-)

### Balance
- Tarjeta azul: Muestra el balance actual calculado en tiempo real
- Fórmula: Saldo Inicial + Entradas - Salidas

## Flujo Recomendado Diario

```
INICIO DEL DÍA
↓
1. Abrir nueva caja con saldo inicial
↓
DURANTE EL DÍA
↓
2. Registrar ventas y pagos como ENTRADAS
3. Registrar gastos como SALIDAS
4. Consultar movimientos según sea necesario
↓
FIN DEL DÍA
↓
5. Cerrar caja (sistema calcula balance)
↓
6. Guardar comprobante (screenshot o PDF)
```

## Resolución de Problemas

### "Ya existe una caja abierta"
**Solución:** Cierra la caja actual antes de abrir una nueva. Ve a la sección de caja abierta y haz clic en "Cerrar Caja".

### El movimiento no aparece inmediatamente
**Solución:** El sistema usa AJAX. Si no aparece, recarga la página (F5). Si persiste el problema, verifica que los datos sean válidos.

### No puedo editar una caja
**Solución:** Solo se pueden editar cajas abiertas. Si está cerrada, solo puedes verla o eliminarla.

### La autorización fue denegada
**Solución:** Solo puedes acceder a tus propias cajas. Cada usuario tiene sus cajas independientes.

## Tips Útiles

- Anota el saldo inicial correctamente (es la base de todos los cálculos)
- Usa descripciones claras en los movimientos para auditoría
- Revisa regularmente el balance para detectar discrepancias
- El historial de cajas se conserva para auditoría
- Los movimientos incluyen timestamp automático
- El sistema registra qué usuario hizo cada movimiento

## Requisitos Técnicos

- Navegador moderno (Chrome, Firefox, Safari, Edge)
- JavaScript habilitado (para AJAX)
- Conexión a la red estable
- Sesión activa en el sistema
