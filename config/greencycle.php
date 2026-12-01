<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Reglas del vivero
    |--------------------------------------------------------------------------
    |
    | Valores de las reglas de negocio. Los tiempos se pueden reducir desde el
    | .env para pruebas y demostraciones.
    |
    */

    'max_level' => 10,

    'max_health' => 100,

    'health_per_care' => 20,

    // Árboles ACTIVE o MATURE (aún sin cosechar) que una persona puede tener a la vez.
    'max_active_trees' => (int) env('GREENCYCLE_MAX_ACTIVE_TREES', 5),

    'care_cooldown_minutes' => (int) env('GREENCYCLE_CARE_COOLDOWN_MINUTES', 60),

    // Cooldown de los cuidados manuales mientras el Acelerador está vigente.
    'accelerated_cooldown_minutes' => (int) env('GREENCYCLE_ACCELERATED_COOLDOWN_MINUTES', 30),

];
