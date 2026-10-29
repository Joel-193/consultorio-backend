<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Duración de las citas
    |--------------------------------------------------------------------------
    |
    | Minutos que ocupa cada cita. Define la separación de los horarios libres
    | de la agenda y el solapamiento entre citas.
    |
    */

    'duracion_cita' => (int) env('CONSULTORIO_DURACION_CITA', 30),

];
