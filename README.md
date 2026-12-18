# Sistema web - Centro de Conciliación

Aplicación en **Laravel 12** (PHP 8.3+) para el Centro de Conciliación: acceso con roles, recepción firmada de radicaciones, identidad por **firma**, cuentas de cliente creadas por el centro, archivos adjuntos privados, gestión de firmas y operadoras, línea de tiempo por etapas, pagos, festivos de Colombia e historial de sesiones. Interfaz en español (locale `es`, zona horaria `America/Bogota`), vistas Blade y CSS/JS propio en `public/` (sin React ni Node en el servidor).

> **Alcance:** no incluye la ventana de operadoras ni el formulario público. El formulario externo (otra página PHP del mismo servidor) envía las radicaciones por un endpoint interno firmado con HMAC y envía el correo al centro.

## Requisitos

- PHP **8.3 o superior**
- Composer
- MySQL o MariaDB
- Extensiones PHP habituales de Laravel (`openssl`, `pdo`, `pdo_mysql`, `mbstring`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `curl`, etc.)

## Ejecución en local

1. Instalar dependencias:
   ```bash
   composer install
   ```
2. Crear entorno y clave:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   En Windows (PowerShell): `Copy-Item .env.example .env`
3. Configurar `.env` (`DB_*`). Para pruebas locales, `MAIL_MAILER=log` deja los correos en `storage/logs/laravel.log`.
4. Migraciones y seeders:
   ```bash
   php artisan migrate
   php artisan db:seed
   ```
5. Cola de correos (`QUEUE_CONNECTION=database`): el correo de confirmación a la persona se envía en cola. Hay que dejar corriendo un worker:
   ```bash
   php artisan queue:work
   ```
6. Servidor:
   ```bash
   php artisan serve
   ```
   Acceso: `http://localhost:8000`

## Roles y módulos

Slugs de rol: `usuario`, `operador`, `administrador`, `programador`.

Módulos en `config/modulos.php` (acciones habituales `ver`, `crear`, `editar`; el módulo `festivos` solo lo usa el programador por middleware además de permisos):

| Módulo | Quién lo usa |
| --- | --- |
| `usuarios` | Programador (permisos y cuentas, incluida la firma de cada cliente) |
| `radicaciones` | Cliente (cuenta de una firma) |
| `gestion_radicaciones` | Administrador y programador |
| `firmas` | Administrador y programador |
| `festivos` | Solo programador |
| `historial_accesos` | Administrador y programador |
| `mis_casos` | Operador (procesos asignados) |

Los permisos se asignan por rol y se copian a cada usuario; se ajustan por persona desde Usuarios. Se verifican en el servidor (middleware `permiso:modulo,accion`).

## Identidad por firma y cuentas de cliente

- La **firma** (texto normalizado: sin espacios sobrantes, minúsculas y sin tildes) es la identidad del cliente.
- El formulario **no crea cuentas ni envía accesos**. Solo busca o crea la firma, la asigna a una operadora y crea la radicación con sus etapas y archivos. Nombre, cédula y correo de la radicación son datos de contacto (`titular_*`).
- Una radicación pertenece a una **firma** (`radicaciones.firma_id`). `radicaciones.usuario_id` queda como historial y ya no da acceso.
- **Cuenta de cliente:** la crea el centro en **Usuarios** (rol `usuario`). Pertenece a **una sola firma** (`usuarios.firma_id`, único). El cliente ve todas las radicaciones de su firma, anteriores y futuras.
- **Correo de acceso** (`usuarios.correo_acceso`): opcional. Es único entre todas las cuentas y no puede ser el correo de un usuario del personal. Es distinto del correo de contacto de las radicaciones, que **nunca** sirve para entrar.
- **Login:** un solo campo “Firma o correo” y la contraseña. Orden de búsqueda: 1) correo del personal, 2) correo de acceso de un cliente, 3) firma de un cliente. El error es siempre genérico y hay límite de intentos por identificador+IP y por IP.
- Un cliente puede entrar con su firma o con su correo de acceso, con la misma contraseña. Puede tener varias sesiones abiertas.
- **Contraseñas de cliente:** no hay enlaces de creación ni de recuperación por correo. El centro restablece la contraseña desde Usuarios; la temporal se muestra una sola vez y el cliente debe cambiarla al entrar. En la pantalla de ingreso, “¿Olvidaste tu contraseña?” indica comunicarse con el centro.
- **Mover radicación a otra firma:** permiso editar en gestión, nota obligatoria, registrada en actividad. La operadora asignada no cambia.

## Recepción de radicaciones (endpoint interno)

`POST /api/radicaciones/recepcion` (HMAC-SHA256 en `X-Radicacion-Firma`, sobre el cuerpo crudo).

Campos relevantes (nombres configurables en `config/radicacion.php`):
- `identificador_envio` (único, idempotencia).
- Titular: `nombre`, `correo`, `cedula`, y `firma` (texto libre, 3 a 80 caracteres).
- **`tipo_proceso`:** `insolvencia_persona_natural`, `insolvencia_persona_no_natural`, `conciliacion_extrajudicial`.
- **`area`:** obligatoria solo si el tipo es `conciliacion_extrajudicial` (`laboral`, `civil_comercial`, `familia`, `penal`). En insolvencia se ignora y se guarda en `null`.
- Archivos opcionales (`nombre`, `tamano`, `tipo`, `sha256`), con las mismas reglas de carpeta compartida y límites.

Al recibir una radicación:
- Se asigna operadora (fija, rotativa o nueva, según la firma).
- Si `RADICACION_ENVIAR_CONFIRMACION_PERSONA` está activo (por defecto sí), se encola un correo a `correo` con el número de radicado y el texto “El centro se comunicará contigo para entregarte tu acceso”. Sin enlaces ni contraseñas. Si el correo falla, la radicación no se pierde.

Respuestas habituales: `201` creado, `200` idempotente, `401` firma, `403` IP, `422` validación, `409` conflicto de estado, `503` operadoras o firma no disponibles.

## Pantalla del cliente

- Ruta `/radicaciones`: saludo “Hola, {firma}”; “Sesión activa de la firma”; historial con titular y etapa (sin fecha); línea de tiempo con fecha/hora (America/Bogota) en etapas **2–5** completadas según el documento que las completó.
- Con etapa 5 completa, enlace “Visualiza tu proceso” a `/radicaciones/{id}/documentos-proceso`, que muestra todos los PDFs de las etapas 2 a 5 en orden de subida. Esa página y la descarga de sus PDFs son públicas (sin login) mientras la etapa 5 esté completa.

## Gestión de radicaciones

Módulo `gestion_radicaciones` (`ver`, `crear`, `editar`). Incluye filtros por `tipo_proceso`, área, firma, operadora, asesor, estado de pago y revisión. Acción de **mover radicación a otra firma** (permiso editar, nota obligatoria).

## Procesos (operador)

Módulo `mis_casos`: en el menú aparece como **Procesos**. Lista solo las radicaciones asignadas al operador, con buscador. En el detalle se muestran los datos del usuario y la subida de PDF por etapa (solo la etapa actual).

## Usuarios de prueba (seeders)

`php artisan db:seed` crea usuarios de ejemplo (cambios obligatorios según seeders). Revisa los seeders actuales antes de usarlos; **no** los ejecutes en producción con datos reales mezclados.

## Pruebas automatizadas

Suite sobre MySQL `centro_conciliacion_test`:

```bash
php artisan test
```

En este equipo puede ser necesario usar la ruta completa de PHP de Laragon (ver `CLAUDE.md`).

## Sesiones e historial de accesos

Registro de sesiones, cierre por inactividad programado y módulo `historial_accesos`.

## Seguridad

CSRF en pantallas, HMAC en endpoint interno, permisos en servidor, contraseñas con hash, regeneración de sesión al iniciar sesión y cambio obligatorio de contraseña en el primer ingreso o tras restablecer.

## Comandos y seeders (referencia)

- `php artisan radicaciones:simular-envio ...` (soporta `tipo_proceso` y `area`).
- `php artisan sesiones:cerrar-vencidas` (programado).
- `php artisan queue:work` (necesario para los correos en cola).

## Despliegue (cPanel) y pendientes

Mantener las pautas generales del proyecto: `.env` fuera del repositorio, `RADICACION_WEBHOOK_SECRET`, carpeta compartida `RADICACIONES_ENTRADA_PATH`, cron (`schedule:run`), worker de colas (`queue:work`) y SMTP real en producción. Usar HTTPS y ejecutar migraciones con control.

## Documentación para agentes

- Instrucciones y convenciones del repo: **`CLAUDE.md`**.
