<?php

return [

    'company' => [
        'name' => env('FALCON_COMPANY_NAME', 'Falcon Debt Managers'),
        'legal' => env('FALCON_COMPANY_LEGAL', 'Bailiffs & Auctioneers Limited'),
        'location' => env('FALCON_COMPANY_LOCATION', 'Lusaka, Zambia'),
        'email' => env('FALCON_COMPANY_EMAIL', 'noreply@falcondebtmanagers.com'),
    ],

    'default_currency' => env('FALCON_DEFAULT_CURRENCY', 'ZMW'),

    'currencies' => [
        'ZMW' => 'Zambian Kwacha (ZMW)',
        'USD' => 'US Dollar (USD)',
        'GBP' => 'British Pound (GBP)',
        'EUR' => 'Euro (EUR)',
        'ZAR' => 'South African Rand (ZAR)',
        'KES' => 'Kenyan Shilling (KES)',
        'NGN' => 'Nigerian Naira (NGN)',
    ],

    'reference_prefix' => env('FALCON_REFERENCE_PREFIX', 'BRW'),

];
