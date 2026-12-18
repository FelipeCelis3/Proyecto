<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Recepción de radicaciones
    |--------------------------------------------------------------------------
    */

    'campo_cedula' => 'cedula',
    'campo_firma' => 'firma',

    // Normalización de firma (comparación): trim, espacios colapsados, minúsculas, sin tildes.
    'normalizacion_firma' => true,

    'enviar_confirmacion_a_la_persona' => (bool) env('RADICACION_ENVIAR_CONFIRMACION_PERSONA', true),
    'correo_centro_max_adjuntos_mb' => (int) env('RADICACION_CORREO_CENTRO_MAX_ADJUNTOS_MB', 100),

    /*
    | Contraseña de la firma (cuenta compartida por todos sus integrantes).
    */
    'firma_password' => [
        'min_caracteres' => (int) env('FIRMA_PASSWORD_MIN_CARACTERES', 10),
    ],

    /*
    | Cuando el formulario escribe una firma que no existe, se crea y se le
    | asigna la operadora que toca en la rotación global. Con este valor en
    | true la firma queda fija a esa operadora desde el primer uso; con false
    | queda rotativa y seguirá rotando en cada radicación.
    */
    'fijar_firma_nueva_al_primer_uso' => (bool) env('RADICACION_FIJAR_FIRMA_NUEVA', true),

    'campos_sistema' => [
        'nombre' => 'nombre',
        'correo' => 'correo',
        'cedula' => 'cedula',
        'firma' => 'firma',
        'tipo_proceso' => 'tipo_proceso',
        'area' => 'area',
        // Compatibilidad temporal (formularios antiguos)
        'nombre_titular' => 'nombre_titular',
        'tipo_tramite' => 'tipo_tramite',
        'area_tramite' => 'area_tramite',
    ],

    // Tipo de proceso (único). Valores permitidos:
    'tipos_proceso' => [
        'insolvencia_persona_natural' => 'Insolvencia de persona natural',
        'insolvencia_persona_no_natural' => 'Insolvencia de persona no natural',
        'conciliacion_extrajudicial' => 'Conciliación extrajudicial',
    ],

    // Área (obligatoria solo si tipo_proceso = conciliacion_extrajudicial)
    'areas' => [
        'laboral' => 'Laboral',
        'civil_comercial' => 'Civil / Comercial',
        'familia' => 'Familia',
        'penal' => 'Penal',
    ],

    /*
    | Seguridad del webhook interno.
    */
    'webhook_secret' => env('RADICACION_WEBHOOK_SECRET', ''),
    'webhook_header' => 'X-Radicacion-Firma',
    'ips_permitidas' => array_values(array_filter(array_map('trim', explode(',', (string) env('RADICACION_IPS_PERMITIDAS', ''))))),
    'max_intentos_por_minuto' => (int) env('RADICACION_WEBHOOK_MAX_INTENTOS', 30),

    /*
    | Mensaje de éxito mostrado al cliente tras enviar la radicación (editable).
    */
    'mensaje_exito_cliente' => 'Tu solicitud fue enviada. Tu número de radicado es :numero. El centro la revisará y te asignará una operadora.',

    /*
    | Archivos adjuntos
    */
    'archivos' => [
        'entrada_path' => env('RADICACIONES_ENTRADA_PATH') ?: storage_path('app/radicaciones_entrada'),
        'destino_path' => 'radicaciones',
        'max_total_bytes' => (int) (env('RADICACION_MAX_TOTAL_BYTES') ?: 200 * 1024 * 1024),
        'max_bytes' => (int) (env('RADICACION_MAX_ARCHIVO_BYTES') ?: 200 * 1024 * 1024),
        'max_archivos' => (int) (env('RADICACION_MAX_ARCHIVOS') ?: 20),
        'extensiones' => [
            'pdf', 'jpg', 'jpeg', 'png', 'webp',
            'doc', 'docx', 'xls', 'xlsx', 'zip', 'txt',
        ],
        'mimes_peligrosos' => [
            'application/x-dosexec',
            'application/x-msdownload',
            'application/x-msdos-program',
            'application/x-executable',
            'application/x-sharedlib',
            'application/x-sh',
            'text/x-php',
            'application/x-httpd-php',
            'text/x-shellscript',
        ],
    ],
];
