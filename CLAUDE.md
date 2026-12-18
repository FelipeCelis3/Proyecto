# CLAUDE.md - Guía para el agente de código

Este archivo resume decisiones, convenciones y flujos del proyecto para asistentes de código (OpenCode/Claude). Está alineado con el estado actual del repo.

## Stack y ejecución

- **Backend:** PHP 8.3+, **Laravel 12**, MySQL/MariaDB.
- **Frontend:** Blade + CSS/JS propio en `public/` (sin React/Node en servidor).
- **Locale/tiempo:** `es`, zona `America/Bogota`.
- **Pruebas:** `php artisan test` sobre MySQL **`centro_conciliacion_test`** (nunca SQLite). Configuración en `phpunit.xml`.
- **Ejecutable PHP en este entorno (Windows):** `C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe` (no suele estar en PATH). Ejemplo: `& "C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe" artisan test --colors=never`.
- **Cola:** `QUEUE_CONNECTION=database`. Para que salgan los correos en cola hace falta `php artisan queue:work`. En pruebas se usa `sync`.

## Regla de negocio: identidad y acceso (firma)

### Firma y radicación

- La **firma** es la identidad del cliente: normalizada con `FirmaService::normalizar()` (trim, espacios colapsados, minúsculas, sin tildes según config). La comparación lógica es por `nombre_normalizado`.
- Una radicación pertenece a una **firma** (`radicaciones.firma_id`). `radicaciones.usuario_id` es nullable y queda como historial; no se usa para acceso ni para permisos.
- El **formulario no crea cuentas ni envía accesos**. El servicio de recepción solo: encuentra o crea la firma, la asigna a operadora (fija, rotativa o nueva), crea la radicación con número consecutivo, etapas y archivos, y guarda `titular_nombre`, `titular_cedula` y `titular_correo` como datos de contacto.

### Cuentas de cliente (las crea el centro)

- Una **cuenta de cliente** es un usuario con rol `usuario` y pertenece a **una sola firma**: `usuarios.firma_id` (nullable, único). Máximo una cuenta de cliente por firma.
- La crea el centro en la ventana **Usuarios** (permiso `usuarios.crear`). Al elegir rol `usuario` aparecen la **firma** (obligatoria, solo firmas activas sin otra cuenta) y el **correo de acceso** (opcional).
- El cliente ve todas las radicaciones de **su firma**, las anteriores y las futuras, sin migrar nada.
- `usuarios.correo_acceso`: opcional, normalizado (minúsculas, sin espacios), **único** entre todas las cuentas y **no** puede coincidir con el correo de un usuario del personal (cualquier rol distinto de `usuario`).
- `titular_correo` de las radicaciones es **solo contacto** y **nunca** sirve para ingresar.
- Cambiar firma o correo de acceso queda en `registro_actividad` con el valor anterior y el nuevo (sin contraseñas). Las sesiones abiertas no se cierran.

### Login (`/`, `LoginRequest`)

- Un solo campo **`identificador`** ("Firma o correo") y la contraseña.
- Orden de búsqueda: 1) personal (roles distintos de `usuario`) por correo normalizado; 2) cliente por `correo_acceso`; 3) cliente por firma normalizada (`firmas.nombre_normalizado` → `usuarios.firma_id`).
- Error siempre genérico. Límites por identificador+IP y por IP con espera creciente; se registran fallos repetidos.
- Los clientes pueden tener varias sesiones simultáneas.

### Contraseñas

- **No** hay enlaces de creación ni de recuperación por correo para clientes. El centro restablece la contraseña desde Usuarios (temporal de 12 caracteres mostrada una sola vez, `debe_cambiar_password = true`).
- "¿Olvidaste tu contraseña?" en el login muestra: "Comunícate con el centro para restablecerla".
- El cambio obligatorio de contraseña sigue el flujo existente (`password.cambio`).
- Mínimo de caracteres en `config/radicacion.php` (`firma_password.min_caracteres`). Aviso al cambiar: "Esta contraseña la usa toda tu firma. Si la cambias, avísales a tus compañeros."

### Correo de confirmación a la persona

- `config('radicacion.enviar_confirmacion_a_la_persona')` (`RADICACION_ENVIAR_CONFIRMACION_PERSONA`, por defecto `true`).
- Se envía a `titular_correo` después de confirmar la transacción, en cola (`RadicacionConfirmacionNotification`). Solo lleva el número de radicado y el texto "El centro se comunicará contigo para entregarte tu acceso". Sin enlaces ni contraseñas.
- Si el envío falla se registra en log (`radicacion.confirmacion_no_enviada`); la radicación no se pierde.
- El correo al centro lo envía el formulario externo, no esta aplicación.

### Indicador "revisar"

- Se usa **solo** `revisar_misma_cedula_otra_firma` (insignia/filtro en gestión). No bloquea radicación.

### Eliminado (no volver a implementar)

- Creación automática de cuentas desde el formulario.
- Correo de acceso de la firma y enlaces de creación de contraseña (`firma_password_tokens`, `FirmaPasswordService`, `EnlaceFirmaNotification`).
- Acción "Reenviar acceso" y "Verificar y enviar acceso".
- Recuperación de contraseña por correo para clientes (`RecuperarPasswordController`) y el restablecimiento por enlace (`RestablecerPasswordController`, `RestablecerPasswordNotification`).
- Verificación opcional de firma nueva (`requiere_verificacion_firma_nueva`, `firmas.verificada_en`).
- `firmas.user_id` (la relación pasó a `usuarios.firma_id`).

## Tipo de proceso y área (radicaciones)

- Campo en BD: `tipo_proceso` en `radicaciones` (nullable para datos antiguos "Sin definir"; ver `config/radicacion.php`):
  - `insolvencia_persona_natural`
  - `insolvencia_persona_no_natural`
  - `conciliacion_extrajudicial`
- `area` (nullable): `laboral`, `civil_comercial`, `familia`, `penal`. **Obligatoria solo** si `tipo_proceso === conciliacion_extrajudicial`; si es insolvencia se guarda `null`.

## Gestión / mover radicación entre firmas

- Acción **"Mover radicación a otra firma"** (permiso editar): requiere nota obligatoria y queda registrada. Al mover, la radicación pasa a la firma destino con sus pagos, etapas y PDF; **no** se crean ni buscan cuentas. La **operadora asignada (`operador_id`) no cambia**.
- Ventana **Firmas**: asignación (fija/rotativa/nueva) sin verificación ni correo de acceso. Muestra la cuenta de cliente de cada firma solo para consulta.

## Pantalla del cliente (`/radicaciones`)

- Saludo "Hola, {firma}" y "Sesión activa de la firma". El nombre de cada persona queda en historial con `titular_nombre`.
- **No se muestra fecha de radicación** al cliente. Gestión y operadora sí la ven donde aplique.
- Historial: titular + etapa, sin fecha, del más reciente al más antiguo.
- Línea de tiempo: junto a cada etapa **2–5 completada** se muestra fecha/hora (America/Bogota) del PDF que la completó y quién lo subió; etapa 1 y pendientes sin fecha. "Ver documento" disponible.
- Con etapa **5 completa**, enlace "Visualiza tu proceso" a `/radicaciones/{id}/documentos-proceso`: lista **todos** los PDFs de las etapas 2 a 5 en orden de subida, incrustados en la página, sin fecha ni "subido por". La página y la descarga de sus PDFs son **públicas** (sin login) mientras la etapa 5 esté completa.

## Procesos del operador (`mis_casos`)

- En el menú aparece como **Procesos** (`mis_casos.index`).
- Lista solo las radicaciones asignadas (`operador_id`), con buscador.
- En el detalle: datos del usuario (titular, cédula, correo, firma, operadora, estado) y "Subir PDF por etapa" (solo la etapa actual, desde la 2). No hay archivos adjuntos ni datos del formulario en esta pantalla.

## Archivos clave (referencia rápida)

- Recepción API: `app/Http/Controllers/Api/RadicacionRecepcionController.php`, `app/Services/RadicacionRecepcionService.php`, request `app/Http/Requests/Api/RecepcionRadicacionRequest.php`, notificación `app/Notifications/RadicacionConfirmacionNotification.php`.
- Firmas: `app/Services/FirmaService.php`, `app/Http/Controllers/Firmas/FirmasController.php`.
- Modelos: `app/Models/Firma.php` (`cuentaCliente()`), `app/Models/User.php` (`firma()` por `firma_id`).
- Login: `app/Http/Requests/Auth/LoginRequest.php`, `app/Http/Controllers/Auth/LoginController.php`.
- Cuentas de cliente (Usuarios): `app/Http/Controllers/Usuarios/UsuariosController.php`, requests `GuardarUsuarioRequest` y `ActualizarUsuarioRequest`, vistas `resources/views/usuarios/crear.blade.php` y `editar.blade.php`.
- Gestión radicaciones: `app/Http/Controllers/GestionRadicaciones/GestionRadicacionesController.php`, `app/Services/RadicacionGestionService.php`.
- Pantalla del cliente: `app/Http/Controllers/Radicaciones/RadicacionUsuarioController.php`, vistas `resources/views/radicaciones/`.
- Procesos del operador: `app/Http/Controllers/MisCasos/MisCasosController.php`, vistas `resources/views/mis_casos/`.

## Configuración importante (`config/radicacion.php`)

Claves: `normalizacion_firma`, `enviar_confirmacion_a_la_persona`, `firma_password.min_caracteres`, mapeos de campos del sistema, HMAC/IPS, límites de archivos. Los secretos reales van en `.env` (no documentar valores).

## Migraciones recientes (referencia)

- `2026_12_09_000001_refactor_tipo_proceso_area.php`
- `2026_12_09_000002_refactor_firma_identity_and_revisar.php`
- `2026_12_09_000003_firma_password_tokens_and_access_email.php` (histórica; su tabla se elimina después)
- `2026_12_10_000001_cuentas_cliente_por_firma.php`: agrega `usuarios.firma_id` (único) y `usuarios.correo_acceso` (único); llena la firma desde `firmas.user_id` o la primera radicación; no copia correos repetidos.
- `2026_12_10_000002_radicaciones_usuario_id_historial.php`: `radicaciones.usuario_id` pasa a nullable.
- `2026_12_10_000003_quitar_cuentas_legado_por_firma.php`: elimina `firma_password_tokens`, `firmas.user_id` y `firmas.verificada_en`.
- `2026_12_10_105821_create_jobs_table.php` y `2026_12_10_105822_create_failed_jobs_table.php`: cola de base de datos.

## Notas operativas

- No crear commits salvo que el usuario lo pida.
- No exponer secretos en chat/logs.
- Si algo falla por PATH de PHP, usar la ruta completa de Laragon indicada arriba.
- Antes de migraciones que cambian datos, sacar respaldo de la base (`mysqldump` con `MYSQL_PWD` desde `.env`).
- Documentación pública detallada: `README.md`.
