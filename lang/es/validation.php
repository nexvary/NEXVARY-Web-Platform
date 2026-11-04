<?php

declare(strict_types=1);

return [
    'required' => 'El campo :attribute es obligatorio.',
    'email' => 'El campo :attribute debe contener un correo electrónico válido.',
    'max' => ['string' => 'El campo :attribute no puede superar :max caracteres.'],
    'min' => ['string' => 'El campo :attribute debe contener al menos :min caracteres.'],
    'in' => 'El valor de :attribute no es válido.',
    'attributes' => [
        'name' => 'nombre',
        'email' => 'correo',
        'phone' => 'teléfono',
        'company' => 'empresa',
        'country' => 'país',
        'reason' => 'motivo del contacto',
        'preferred_contact' => 'método de contacto',
        'message' => 'mensaje',
    ],
];
