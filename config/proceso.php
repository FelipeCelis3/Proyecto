<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Etapas del proceso de conciliación
    |--------------------------------------------------------------------------
    | El orden es obligatorio. La etapa actual de una radicación es la primera
    | que no tiene "completada_en". Cuando todas están completas, el proceso
    | queda finalizado. El pago es independiente de estas etapas.
    |
    | "dias_espera_habiles" permite exigir días hábiles antes de avanzar a la
    | siguiente etapa. Hoy está en null: se puede avanzar de inmediato.
    |
    | "requiere_pdf" define si la etapa se completa al cargar un PDF. La etapa
    | 1 nace completada desde la recepción y no requiere documento.
    */
    'etapas' => [
        [
            'numero' => 1,
            'clave' => 'radicacion_recibida',
            'nombre' => 'Radicación recibida',
            'dias_espera_habiles' => null,
            'requiere_pdf' => false,
        ],
        [
            'numero' => 2,
            'clave' => 'revision_requisitos',
            'nombre' => 'Designación por parte del Centro de Conciliación',
            'dias_espera_habiles' => null,
            'requiere_pdf' => true,
        ],
        [
            'numero' => 3,
            'clave' => 'citacion_audiencia',
            'nombre' => 'Aceptación del cargo por parte del operador',
            'dias_espera_habiles' => null,
            'requiere_pdf' => true,
        ],
        [
            'numero' => 4,
            'clave' => 'audiencia_conciliacion',
            'nombre' => 'Auto admisorio',
            'dias_espera_habiles' => null,
            'requiere_pdf' => true,
        ],
        [
            'numero' => 5,
            'clave' => 'cierre_proceso',
            'nombre' => 'Cierre del proceso',
            'dias_espera_habiles' => null,
            'requiere_pdf' => true,
        ],
    ],

    // Espera global cuando una etapa no define su propio valor.
    'dias_espera_habiles' => null,

    // País usado para generar los festivos.
    'pais' => 'Colombia',

    // PDF de etapas: se guarda una versión nueva cada vez que se corrige.
    'documentos' => [
        'disk' => 'local',
        'carpeta' => 'radicaciones_etapas',
        'max_bytes' => (int) (env('ETAPA_PDF_MAX_BYTES') ?: 20 * 1024 * 1024),
        'extensiones' => ['pdf'],
        'mimes' => ['application/pdf'],
    ],
];
