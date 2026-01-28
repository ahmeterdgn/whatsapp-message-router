<?php

declare(strict_types=1);

/**
 * Department configuration and routing rules
 */
return [
    'departments' => [
        'sales' => [
            'name' => 'Satis Birimi',
            'email' => $_ENV['DEPT_SALES_EMAIL'] ?? 'satis@example.com',
        ],
        'support' => [
            'name' => 'Destek Birimi',
            'email' => $_ENV['DEPT_SUPPORT_EMAIL'] ?? 'destek@example.com',
        ],
        'billing' => [
            'name' => 'Muhasebe Birimi',
            'email' => $_ENV['DEPT_BILLING_EMAIL'] ?? 'muhasebe@example.com',
        ],
        'general' => [
            'name' => 'Genel',
            'email' => $_ENV['DEPT_GENERAL_EMAIL'] ?? 'info@example.com',
        ],
    ],

    'routing_rules' => [
        [
            'department' => 'sales',
            'keywords' => [
                'fiyat', 'satin al', 'satin alma', 'price', 'buy', 'purchase',
                'teklif', 'siparis', 'order', 'urun', 'product', 'katalog'
            ],
        ],
        [
            'department' => 'support',
            'keywords' => [
                'sorun', 'hata', 'yardim', 'help', 'problem', 'issue', 'error',
                'calismiyor', 'bug', 'destek', 'support', 'ariza', 'bozuk'
            ],
        ],
        [
            'department' => 'billing',
            'keywords' => [
                'fatura', 'odeme', 'payment', 'invoice', 'refund', 'iade',
                'hesap', 'account', 'tutar', 'borc', 'alacak', 'makbuz'
            ],
        ],
    ],
];
