<?php

declare(strict_types=1);

return [
    'required' => 'Il campo :attribute è obbligatorio.',
    'email' => 'Il campo :attribute deve contenere un indirizzo email valido.',
    'max' => ['string' => 'Il campo :attribute non può superare :max caratteri.'],
    'min' => ['string' => 'Il campo :attribute deve contenere almeno :min caratteri.'],
    'in' => 'Il valore di :attribute non è valido.',
    'attributes' => [
        'name' => 'nome',
        'email' => 'email',
        'phone' => 'telefono',
        'company' => 'azienda',
        'country' => 'paese',
        'reason' => 'motivo del contatto',
        'preferred_contact' => 'metodo di contatto',
        'message' => 'messaggio',
    ],
];
