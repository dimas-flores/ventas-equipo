# SISventas — Flujo completo objetivo y aspectos pendientes

## Objetivo

Este documento define el flujo que debería cubrir un sistema completo de inventario, ventas y caja para un negocio minorista. Después contrasta ese objetivo con SISventas y convierte las brechas en un backlog priorizado.

La meta no es añadir funciones aisladas: es asegurar trazabilidad desde que una unidad entra al negocio hasta que se vende, devuelve, ajusta o vence; y que los saldos de inventario y dinero puedan explicarse con documentos y movimientos auditables.

---

# Parte I — Flujo completo que debería tener el sistema

## 1. Configuración inicial

Antes de operar, un administrador configura:

1. Datos de la empresa, moneda, impuestos, serie de comprobantes y sucursales/almacenes si aplica.
2. Usuarios, roles y permisos por acción: administrar catálogo, comprar, ajustar stock, vender, aplicar descuentos, abrir/cerrar caja, ver reportes y administrar usuarios.
3. Catálogos base: categorías, unidades de medida, marcas, proveedores, medios de pago, motivos de ajuste, motivos de devolución y tipos de comprobante.
4. Reglas operativas: impuesto incluido o adicional, redondeo, margen sugerido, política de crédito, mínimos de stock y caducidad.

## 2. Alta y mantenimiento de catálogo

El responsable de inventario crea o actualiza un producto con código o código de barras, nombre, categoría, unidad, costo, precio(s) de venta, impuesto, stock mínimo y, cuando corresponda, control por lote/serie/vencimiento.

El producto no debería ganar stock solo por crearse: el stock físico debe entrar a través de una compra, recepción, inventario inicial o ajuste documentado.

## 3. Abastecimiento y recepción de inventario

```text
Necesidad de reposición
  → orden de compra o compra directa
  → recepción física
  → validación de cantidad, costo, lote y vencimiento
  → ingreso de inventario (kardex)
  → actualización de stock y costo
  → cuenta por pagar o pago al proveedor, si aplica
```

Cada recepción debe generar un movimiento inmutable de inventario. Si hay lotes, las unidades quedan asociadas al lote recibido; al vender, se consumen por la regla definida (por ejemplo FEFO: vence primero, sale primero).

## 4. Control y mantenimiento de inventario

Durante la operación, el personal debe poder:

- Consultar existencias por producto, almacén y lote.
- Recibir alertas de bajo stock y vencimientos próximos.
- Hacer conteos físicos, registrar diferencias y aprobar ajustes con motivo.
- Registrar mermas, productos dañados, vencidos o robos.
- Transferir unidades entre almacenes/sucursales, si el negocio tiene más de una ubicación.
- Revisar el kardex: cada entrada o salida debe indicar fecha, origen, documento, usuario, cantidad, costo y saldo resultante.

## 5. Inicio de turno y caja

```text
Usuario inicia sesión
  → abre una caja/sesión con monto inicial
  → el sistema impide abrir una segunda caja propia
  → registra ingresos y egresos extraordinarios con motivo y autorización
  → el saldo esperado se actualiza con cada movimiento
```

La caja debe estar vinculada a la sucursal y al operador. Las operaciones manuales relevantes deberían requerir rol o aprobación; nunca se deben alterar acumulados sin crear el movimiento que los explica.

## 6. Venta en punto de venta

```text
Iniciar venta
  → identificar cliente (opcional o requerido según comprobante)
  → escanear/buscar productos
  → validar disponibilidad, precio, impuestos y restricciones
  → aplicar descuentos autorizados
  → calcular total
  → elegir uno o varios medios de pago
  → confirmar cobro
  → descontar inventario y lote de forma atómica
  → registrar movimiento(s) de caja según medios de pago
  → emitir comprobante/recibo
```

El sistema debe preservar el precio, impuesto, descuento, usuario, cliente, hora, caja y medio de pago históricos; no debe depender de los precios actuales del catálogo para reconstruir una venta pasada.

## 7. Postventa: anulación, devolución y crédito

Las operaciones posteriores no deben borrar una venta de manera silenciosa. Deben quedar documentadas:

- **Anulación:** revierte una operación antes o bajo las condiciones permitidas, con motivo, usuario y autorización.
- **Devolución:** crea el documento inverso; devuelve dinero o saldo a favor y reingresa inventario solo si el producto es apto.
- **Nota de crédito:** ajusta una venta/comprobante conforme a la regla fiscal aplicable.
- **Venta a crédito/cobranza:** conserva una cuenta por cobrar, abonos, saldo y vencimiento.

## 8. Cierre de caja

```text
Operador declara efectivo contado
  → sistema calcula saldo esperado por medio de pago
  → compara esperado vs. contado
  → exige motivo ante diferencia
  → supervisor aprueba si corresponde
  → caja queda cerrada e inmutable
  → se genera reporte de turno
```

Un cierre debe incluir ventas, ingresos y salidas manuales, devoluciones, anulaciones y diferencias. Una caja cerrada solo debería reabrirse mediante un proceso auditable y autorizado.

## 9. Reportes, conciliación y auditoría

La administración necesita reportes filtrables por fecha, sucursal, usuario, producto y cliente:

- ventas brutas/netas, impuesto, descuentos y ticket promedio;
- cobros por medio de pago, caja y diferencias;
- utilidad estimada por producto/venta, basada en una política de costo definida;
- inventario actual, valorización, bajo stock, vencimientos y kardex;
- compras, proveedores y cuentas por pagar;
- devoluciones, anulaciones, ajustes y mermas;
- actividad de usuarios y cambios sensibles.

Los reportes deben ser exportables y no cambiar retrospectivamente cuando se edite el catálogo.

---

# Parte II — Estado actual de SISventas

SISventas ya cubre un núcleo funcional:

- Autenticación, usuarios y roles de Spatie.
- Catálogo básico de productos, búsqueda, stock, precio de compra y venta.
- Registro de lotes con cantidad y vencimiento al crear productos.
- Creación de ventas con cliente, detalles, validación de stock y transacción de base de datos.
- Descuento del stock agregado de `products` al vender.
- Caja por usuario: apertura, entradas, salidas, balance y cierre.
- Registro automático de una entrada de caja por cada venta cuando existe una caja abierta del vendedor.

No obstante, la mayoría de los flujos operativos descritos arriba son parciales o inexistentes. Las siguientes secciones detallan la brecha.

## A. Datos maestros y configuración

### Falta

- Datos legales/comerciales de empresa, sucursal y almacén.
- Categorías persistentes; hoy se infieren de prefijos de código.
- Proveedores, marcas, unidades de medida y múltiples listas de precios.
- Configuración central de moneda, impuesto, redondeo y política de precios.
- Series y correlativos para recibos/comprobantes.

### Resultado esperado

Los catálogos dejan de depender de valores fijos en código y la venta puede aplicar reglas contables configurables.

## B. Abastecimiento e ingresos de inventario

### Falta

- Proceso de orden de compra, compra directa y recepción.
- Ingreso documentado de unidades, costo, lote y vencimiento.
- Historial de compras y cuentas por pagar a proveedor.
- Reposición de stock con trazabilidad; actualmente un producto se crea o se edita directamente para modificar `stock`.
- Política de costo (último costo, promedio ponderado o FIFO) para calcular utilidad.

### Resultado esperado

Todo aumento de stock tiene un origen verificable y un costo asociado.

## C. Kardex, lotes y ajustes

### Implementado parcialmente

- Inventario físico administrado: se inicia un conteo en borrador, se registra la cantidad física de todos los productos y solo un administrador puede confirmarlo.
- Al confirmar, el sistema bloquea los registros involucrados, actualiza el stock y registra un `inventory_movements` por cada diferencia, con stock anterior/posterior, usuario, motivo y referencia del conteo.
- El conteo confirmado queda inmutable desde la interfaz.

### Aún falta

- Kardex para las demás fuentes de stock (ventas, compras, devoluciones y mermas); por ahora los movimientos se generan únicamente por ajustes de inventario físico.
- Inventario inicial guiado y ajustes manuales con aprobación/evidencia diferenciados.
- Mermas, productos vencidos, dañados y transferencias.
- Consumo de lotes en venta. Hoy los lotes se crean, pero el flujo de venta solo reduce `products.stock`; no reduce `product_batches.quantity` ni elige un lote.
- Alertas de vencimiento y de stock bajo accionables.

### Resultado esperado

El saldo de cada producto se puede explicar movimiento por movimiento y se conoce qué lote fue vendido.

## D. Punto de venta y cobros

### Falta

- Escaneo de códigos de barra, atajos POS y búsqueda optimizada.
- Medios de pago: efectivo, tarjeta, transferencia/Yape, billeteras y pago mixto.
- Cálculo de vuelto, referencia de operación y conciliación por medio de pago.
- Descuentos, promociones, precios especiales y autorización de descuentos.
- Cotizaciones/pedidos pendientes y suspensión/recuperación de una venta.
- Comprobante imprimible con numeración y datos de negocio.
- Integración con facturación electrónica, si es requerida por la operación.
- Venta a crédito, límites de crédito y cobranza.

### Resultado esperado

La venta representa cómo se cobra realmente y produce un comprobante utilizable por el cliente y el negocio.

## E. Consistencia de ventas, impuestos y caja

### Falta o debe corregirse

- Definir una única regla de impuesto. `store()` trata el total como impuesto incluido y lo desglosa; `update()` suma 19 % del total. Esto produce valores incompatibles.
- Al eliminar una venta se borra el `CashBoxMovement`, pero no se reduce `cash_boxes.total_entries`; por tanto, el saldo acumulado puede quedar incorrecto.
- No existen anulaciones ni devoluciones documentadas; actualmente se elimina una venta y se restaura stock.
- No existe bloqueo/concurrencia robusta para evitar que dos ventas simultáneas consuman el mismo último stock.
- El cierre no compara efectivo esperado contra efectivo contado ni registra diferencias.
- La caja no separa saldos por medio de pago ni maneja aprobación de ingresos/salidas sensibles.

### Resultado esperado

Cada corrección de una venta deja una traza, inventario y caja quedan consistentes y los impuestos tienen una definición verificable.

## F. Clientes y postventa

### Falta

- Perfil completo de cliente, contacto, dirección, historial y preferencias.
- Cuenta corriente, crédito, abonos y vencimientos.
- Devoluciones parciales o totales, cambios y notas de crédito.
- Historial de comunicaciones o fidelización, si el negocio lo requiere.

## G. Usuarios, permisos y auditoría

### Falta

- Aplicar de manera consistente las políticas a las acciones de productos y usuarios; existen políticas, pero algunos controladores no las invocan de forma explícita.
- Permisos granulares por acción en lugar de depender principalmente del rol global.
- Registro de auditoría: quién cambió precios, stock, caja, roles, ventas o configuraciones y cuándo.
- Prohibición o proceso de aprobación para editar/eliminar operaciones cerradas.
- Gestión de sesiones, recuperación segura y eventualmente segundo factor para administradores.

## H. Reportes y operación administrativa

### Falta

- Reportes de ventas, caja, impuestos, utilidad, productos más vendidos y desempeño por vendedor.
- Reportes de inventario, valorización, rotación, bajo stock, vencimientos y kardex.
- Filtros por fecha, usuario, producto, cliente y, a futuro, sucursal.
- Exportación a Excel/PDF/CSV e impresión de cierres.
- Tablero con métricas reales y alertas accionables.

## I. Calidad, operación y despliegue

### Falta

- Pruebas Feature de los flujos críticos: venta, stock insuficiente, concurrencia, caja, cierre, devolución y permisos.
- Pruebas Unit de cálculos de impuesto, saldo y costo.
- Validación de rendimiento para catálogos y ventas de volumen alto.
- Manejo de errores, monitoreo, logs estructurados y alertas.
- Backups de base de datos, restauración probada y plan de continuidad.
- Configuración de producción: HTTPS, secretos, colas, caché, almacenamiento, tareas programadas y despliegue reproducible.
- Documentación de instalación con una base de datos nueva; el `DatabaseSeeder` actual supone un usuario y rol preexistentes.

---

# Parte III — Hoja de ruta recomendada

## Fase 0 — Estabilizar el núcleo existente

Objetivo: hacer confiable lo que ya está implementado.

1. Decidir y unificar la regla de impuesto; migrar o recalcular datos solo con validación del negocio.
2. Corregir la reversión de caja al anular/eliminar una venta.
3. Reemplazar la eliminación directa por estados o por un flujo de anulación auditado.
4. Proteger el descuento de stock contra concurrencia mediante bloqueo/transacción adecuada.
5. Aplicar autorización uniforme y añadir pruebas Feature del núcleo.

**Criterio de salida:** una venta, su anulación y su efecto en stock/caja son siempre explicables y consistentes.

## Fase 1 — Inventario trazable

1. Crear movimientos de inventario/kardex.
2. Crear proveedores, compras y recepciones.
3. Incorporar inventario inicial, ajustes, mermas y motivos.
4. Conectar lotes y vencimientos a las salidas de venta con una estrategia de despacho.
5. Crear alertas de stock mínimo y vencimiento.

**Criterio de salida:** no se puede modificar stock sin generar un documento y movimiento asociado.

## Fase 2 — POS y caja operativa

1. Incorporar pagos, pagos mixtos, vuelto y referencias.
2. Implementar descuentos con límites y autorización.
3. Crear recibo/comprobante imprimible y definir la necesidad de integración fiscal.
4. Implementar arqueo de caja, diferencia y aprobación de cierre.
5. Implementar devoluciones, anulaciones y notas de crédito.

**Criterio de salida:** el reporte de caja concilia con cada venta y cada cobro real.

## Fase 3 — Gestión y reportes

1. Incorporar reportes de ventas, inventario, utilidad, caja y actividad.
2. Exportar reportes y comprobantes.
3. Añadir cuentas por cobrar si se venderá a crédito.
4. Añadir sucursales/almacenes y transferencias si el negocio lo necesita.

**Criterio de salida:** administración puede tomar decisiones y auditar operaciones sin consultar directamente la base de datos.

## Fase 4 — Producción y evolución

1. Backups automáticos, monitoreo, seguridad y despliegue.
2. Suite de pruebas de regresión y pruebas de carga.
3. Auditoría completa y políticas de retención de datos.
4. Evaluar integración tributaria, e-commerce, lectores de código de barras y otros canales.

**Criterio de salida:** el sistema puede operar continuamente y recuperarse de errores sin perder trazabilidad.

## Decisiones de negocio que deben tomarse antes de implementar

- ¿El impuesto está incluido en el precio o se agrega al final? ¿Es siempre 19 %?
- ¿Qué país y normativa tributaria debe soportarse? La referencia a `S/.` sugiere Perú, pero el 19 % no coincide con el IGV peruano habitual; no debe codificarse una suposición sin confirmación.
- ¿Habrá una o varias sucursales/almacenes?
- ¿Se venderá a crédito, se emitirán comprobantes fiscales o ambos?
- ¿Qué medios de pago se aceptan y cómo se conciliará cada uno?
- ¿Los productos requieren control por lote, serie, vencimiento o todos ellos?
- ¿Quién puede cambiar precios, ajustar stock, autorizar descuentos y reabrir caja?

Estas respuestas determinan el diseño de datos y deben acordarse antes de desarrollar módulos financieros o fiscales.
