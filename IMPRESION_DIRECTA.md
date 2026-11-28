# Impresión directa de boletas

Chrome y Edge muestran la vista previa de impresión cuando se abren normalmente. Para que el botón **Imprimir** o la tecla **F5** envíen la boleta directamente a la impresora térmica, el punto de venta debe abrirse con el modo `kiosk-printing`.

## Preparación del equipo de caja

1. Instala la impresora térmica y configúrala en Windows con papel de 80 mm.
2. Establece la impresora POS-80 como impresora predeterminada.
3. Abre el sistema con el lanzador incluido:

```bat
scripts\abrir-pos-kiosco.bat "https://tu-dominio.com/login"
```

Para desarrollo local se puede ejecutar el archivo sin parámetros y usará `http://127.0.0.1:8000/login`.

Para crear o actualizar el acceso directo **SISventas POS** en el escritorio:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\crear-acceso-directo-pos.ps1 -Url "https://tu-dominio.com/login"
```

En desarrollo local se puede omitir `-Url`.

El lanzador usa un perfil independiente y abre el dominio publicado en pantalla completa, por lo que no interfiere con las ventanas normales del navegador. Para cerrar el modo POS usa `Alt + F4`.

Antes de abrir Chrome, el lanzador configura ese perfil con márgenes en **Ninguno** y desactiva **Encabezados y pies de página**. Por eso no deben imprimirse la fecha, el título de la boleta, la URL ni el contador de páginas.

Mientras la boleta esté visible en el modal, **F5** imprime solamente el recibo y **F6** cierra la boleta para iniciar una nueva venta. Fuera del modal, ambas teclas conservan su comportamiento normal.

La solución utiliza únicamente el driver oficial de la POS-80, la impresora predeterminada de Windows y Chrome o Edge con `--kiosk-printing`. No necesita Java ni servicios de impresión adicionales.

El modo kiosco confirma la impresión automáticamente. Chromium puede mostrar un destello muy breve mientras crea el trabajo de impresión; es parte del navegador y no afecta el envío automático ni el corte configurado en el driver.
