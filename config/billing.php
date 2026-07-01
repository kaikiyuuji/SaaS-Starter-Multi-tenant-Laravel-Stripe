<?php

return [
    'plans' => [
        'free' => [
            'price' => null,
            'features' => [],
        ],
        'starter' => [
            'price' => env('STRIPE_PRICE_STARTER', 'price_starter_monthly'),
            'features' => [
                'projects:create',
                'projects:update',
            ],
        ],
        'pro' => [
            'price' => env('STRIPE_PRICE_PRO', 'price_pro_monthly'),
            'features' => [
                'projects:create',
                'projects:update',
                'projects:delete',
            ],
        ],
        'business' => [
            'price' => env('STRIPE_PRICE_BUSINESS', 'price_business_monthly'),
            'features' => [
                'projects:create',
                'projects:update',
                'projects:delete',
            ],
        ],
    ],
];
