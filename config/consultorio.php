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

    /*
    |--------------------------------------------------------------------------
    | Administrador inicial
    |--------------------------------------------------------------------------
    |
    | Cuenta que crea el seeder de producción. Obligatoria fuera de local y testing.
    |
    */

    'admin' => [
        'nombre' => env('ADMIN_NOMBRE', 'Administrador'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Datos del consultorio en los recibos
    |--------------------------------------------------------------------------
    |
    | Encabezado del recibo de pago en PDF. Los datos vacíos no se imprimen.
    |
    */

    'nombre' => env('CONSULTORIO_NOMBRE', 'Consultorio Dr. Freddy Pin P.'),
    'direccion' => env('CONSULTORIO_DIRECCION'),
    'telefono' => env('CONSULTORIO_TELEFONO'),
    'ruc' => env('CONSULTORIO_RUC'),

];
