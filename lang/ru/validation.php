<?php

declare(strict_types=1);

return [
    'required' => 'Поле :attribute обязательно.',
    'email' => 'Поле :attribute должно содержать корректный адрес электронной почты.',
    'max' => ['string' => 'Поле :attribute должно содержать не более :max символов.'],
    'min' => ['string' => 'Поле :attribute должно содержать не менее :min символов.'],
    'in' => 'Недопустимое значение поля :attribute.',
    'attributes' => [
        'name' => 'имя',
        'email' => 'электронная почта',
        'phone' => 'телефон',
        'company' => 'компания',
        'country' => 'страна',
        'reason' => 'причина обращения',
        'preferred_contact' => 'способ связи',
        'message' => 'сообщение',
    ],
];
