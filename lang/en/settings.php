<?php

return [
    'title' => 'Settings',
    'save' => 'Save settings',
    'saved' => 'Settings saved.',
    'logo_hint' => 'PNG or SVG with a transparent background works best. Max 1MB.',
    'err_payment' => 'Enable at least one payment method.',
    'err_phone' => 'The WhatsApp number may only contain digits (and a leading +).',

    'group_general' => 'Store',
    'group_contact' => 'Contact',
    'group_orders' => 'Orders & delivery',
    'group_social' => 'Social media',
    'hint_contact' => 'Shown to customers on the store.',
    'hint_orders' => 'Delivery fees themselves are set per branch on the Branches page.',

    'fields' => [
        'store_name_ar' => 'Store name (Arabic)',
        'store_name_en' => 'Store name (English)',
        'store_logo' => 'Logo',
        'hotline' => 'Hotline',
        'whatsapp' => 'Customer service WhatsApp',
        'email' => 'Contact email',
        'min_order_total' => 'Minimum order',
        'free_delivery_over' => 'Free delivery for orders from',
        'low_stock_threshold' => 'Default low-stock alert',
        'expiry_alert_days' => 'Expiry alert (days before)',
        'allow_pickup' => 'Allow branch pickup',
        'payment_cash' => 'Cash on delivery',
        'payment_card' => 'Card payment',
        'payment_wallet' => 'Mobile wallet',
        'payment_online' => 'Online payment (Paymob: cards & wallets)',
        'facebook' => 'Facebook',
        'instagram' => 'Instagram',
        'tiktok' => 'TikTok',
        'remove_store_logo' => 'Remove logo',
    ],

    'help' => [
        'min_order_total' => '0 = no minimum.',
        'free_delivery_over' => '0 = no free delivery.',
        'low_stock_threshold' => 'Applies to new products and branches.',
        'expiry_alert_days' => 'Products expiring within this many days show up in alerts.',
    ],
];
