<?php

/*
| Parámetros del módulo de Ingeniería Económica.
| La TMAR y su fuente se cambian en el archivo .env, sin tocar código:
|   ECONOMIA_TMAR=10
|   ECONOMIA_FUENTE_TMAR="Tasa de ... según ... (Anexo X)"
*/

return [
    // TMAR anual en porcentaje (10 = 10 %).
    'tmar' => (float) env('ECONOMIA_TMAR', 10),

    // Texto que se muestra en pantalla como fuente de la TMAR.
    'fuente_tmar' => env('ECONOMIA_FUENTE_TMAR', 'Predeterminada de simulación'),
];