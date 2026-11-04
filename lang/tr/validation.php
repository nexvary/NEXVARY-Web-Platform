<?php

declare(strict_types=1);

return [
    'required' => ':attribute alanı zorunludur.',
    'email' => ':attribute geçerli bir e-posta adresi olmalıdır.',
    'max' => ['string' => ':attribute en fazla :max karakter olmalıdır.'],
    'min' => ['string' => ':attribute en az :min karakter olmalıdır.'],
    'in' => ':attribute seçimi geçersiz.',
    'attributes' => [
        'name' => 'ad soyad',
        'email' => 'e-posta',
        'phone' => 'telefon',
        'company' => 'şirket',
        'country' => 'ülke',
        'reason' => 'iletişim nedeni',
        'preferred_contact' => 'iletişim yöntemi',
        'message' => 'mesaj',
    ],
];
