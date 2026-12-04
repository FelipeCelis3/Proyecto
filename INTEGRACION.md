# Formulario de radicación · Lexgo (componente integrable)

Este proyecto entrega **solo el formulario** con identidad Lexgo (barra compacta con logo y colores). No incluye menú, encabezado completo ni pie de página.

## Archivos que debes copiar al servidor

Copia la carpeta completa del proyecto a tu hosting (cPanel), por ejemplo dentro de `/home/usuario/radicacion/`.

El formulario se muestra de dos formas:

### Opción A: enlazar el botón “Radicar solicitud” a la página del formulario

En tu página actual, coloca:

```html
<a href="/radicacion/public/formulario/index.php">Radicar solicitud</a>
```

Esa página contiene únicamente el componente del formulario con un envoltorio mínimo. No tiene menú ni pie.

### Opción B: meter el formulario dentro de tu propia página PHP

En la página tuya donde quieras mostrarlo:

```php
<?php
// Ajusta la ruta según donde hayas copiado el proyecto.
require_once __DIR__ . '/radicacion/app/bootstrap.php';

$actionFormulario  = '/radicacion/public/formulario/index.php';
$rutaLogoLexgo     = '/radicacion/public/formulario/lexgo-logo.png';
$cssFormulario     = '/radicacion/public/formulario/radicacion.css';
$jsFormulario      = '/radicacion/public/formulario/radicacion.js';

include __DIR__ . '/radicacion/app/includes/formulario-radicacion.php';
?>
```

El archivo `app/includes/formulario-radicacion.php` contiene **solo el formulario**: no tiene `<html>`, `<head>`, menú ni pie. Sus clases empiezan con `lxr-` para no chocar con los estilos de tu sitio.

> Si tu sitio usa HTTPS, el enlace y el `action` deben ser HTTPS.

## Estructura

- `app/includes/formulario-radicacion.php` — vista del formulario (solo el componente).
- `public/formulario/index.php` — endpoint que recibe el POST, valida, guarda y envía; en GET muestra el formulario.
- `public/formulario/radicacion.css` / `radicacion.js` — estilos y validación del componente.
- `public/formulario/lexgo-logo.png` — logo usado por la barra de marca.
- `app/lib/*.php` — lógica de validación, archivos, correo, seguridad e integración.
- `storage/` — almacenamiento privado (fuera de la carpeta pública si configuras DocumentRoot a `public/`).

## Correo

El destinatario está en `app/config/config.php`:

```php
'correo' => [
    'destinatario' => 'felipe.celis@lexgo.com.co',
    'modo_prueba_local' => true,
    ...
]
```

Para enviar correo real:

1. Copia `app/config/config.local.example.php` como `app/config/config.local.php`.
2. En `config.local.php` escribe la contraseña del buzón SMTP. **No la envíes por chat.**
3. Pon `modo_prueba_local` en `false`.
4. Confirma con el proveedor el host, puerto, cifrado y usuario SMTP.
5. Prueba con:

```bash
php scripts/probar-correo.php felipe.celis@lexgo.com.co
```

Mientras `modo_prueba_local` sea `true`, el correo no sale a Internet: se guarda como `.eml` en `storage/correos-prueba/`.

## Integración con Laravel

Está preparada pero **apagada** (`integracion.habilitada = false`). No se llama al sistema. El contrato JSON ya incluye:

```json
{
  "identificador_envio": "...",
  "nombre_titular": "...",
  "correo": "...",
  "cedula": "...",
  "tipo_tramite": "conciliacion_extrajudicial|insolvencia",
  "area_tramite": "penal|judicial|familiar|",
  "firma": "...",
  "archivos": [{"nombre":"...", "tamano":0, "tipo":"...", "sha256":"..."}]
}
```

## Opciones de trámite y área

Se configuran en `app/config/config.php` bajo `tramites.tipos` y `tramites.areas`. El valor interno es lo que se guarda y se envía; la etiqueta es lo que ve la persona.

- Conciliación extrajudicial → exige área: Penal / Judicial / Familiar.
- Insolvencia → el área se oculta, se limpia y no se envía.
