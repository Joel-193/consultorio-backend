<?php

use App\Rules\CedulaEcuatoriana;

function cedulaErrors(mixed $value): array
{
    $errors = [];
    (new CedulaEcuatoriana)->validate('cedula', $value, function (string $message) use (&$errors): void {
        $errors[] = $message;
    });

    return $errors;
}

it('accepts cédulas with a valid province, third digit and check digit', function (string $cedula) {
    expect(cedulaErrors($cedula))->toBe([]);
})->with(['1312345679', '0912345675', '1710034065', '0101010106', '3000000012']);

it('rejects values that are not exactly 10 digits', function (mixed $value) {
    expect(cedulaErrors($value))->toBe(['El campo :attribute debe tener 10 dígitos numéricos.']);
})->with(['131234567', '13123456790', '13123456a9', 1312345679, null]);

it('rejects cédulas with an invalid province, third digit or check digit', function (string $cedula) {
    expect(cedulaErrors($cedula))->toBe(['El campo :attribute no es una cédula ecuatoriana válida.']);
})->with([
    'wrong check digit' => '1312345670',
    'province 00' => '0012345678',
    'province 25' => '2512345678',
    'third digit 6' => '1362345678',
]);
