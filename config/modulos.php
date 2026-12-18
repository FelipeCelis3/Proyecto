<?php

return [
    [
        'slug' => 'usuarios',
        'nombre' => 'Usuarios',
        'activo' => true,
    ],
    [
        'slug' => 'radicaciones',
        'nombre' => 'Radicaciones',
        'activo' => true,
    ],
    [
        'slug' => 'gestion_radicaciones',
        'nombre' => 'Gestión de radicaciones',
        'activo' => true,
        'acciones' => ['ver', 'crear', 'editar'],
    ],
    [
        'slug' => 'firmas',
        'nombre' => 'Firmas',
        'activo' => true,
        'acciones' => ['ver', 'crear', 'editar'],
    ],
    [
        'slug' => 'festivos',
        'nombre' => 'Festivos',
        'activo' => true,
        'acciones' => ['ver', 'crear', 'borrar'],
    ],
    [
        'slug' => 'historial_accesos',
        'nombre' => 'Historial de accesos',
        'activo' => true,
        'acciones' => ['ver'],
    ],
    [
        'slug' => 'mis_casos',
        'nombre' => 'Mis casos',
        'activo' => true,
        'acciones' => ['ver', 'editar'],
    ],
];
