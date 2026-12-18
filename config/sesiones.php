<?php

return [
    // Minutos sin actividad después de los cuales una sesión se considera vencida.
    'minutos_inactividad' => (int) env('SESIONES_MINUTOS_INACTIVIDAD', 30),
];
