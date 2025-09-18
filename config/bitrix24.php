<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Bitrix24 Application Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains the configuration options for your Bitrix24 application.
    | These values are used when your app is installed and authenticates with
    | Bitrix24 instances.
    |
    */

    'client_id' => env('BITRIX24_CLIENT_ID'),
    'client_secret' => env('BITRIX24_CLIENT_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | Application Handlers
    |--------------------------------------------------------------------------
    |
    | URLs that Bitrix24 will call during app lifecycle events
    |
    */

    'handlers' => [
        'install' => env('APP_URL') . '/bitrix24/install',
        'uninstall' => env('APP_URL') . '/bitrix24/uninstall',
        'placement' => env('APP_URL') . '/bitrix24/placement',
    ],

    /*
    |--------------------------------------------------------------------------
    | Application Scopes
    |--------------------------------------------------------------------------
    |
    | The permissions your application requires from Bitrix24
    |
    */

    'scopes' => [
        'crm',
        'catalog',
        'lists',
        'task',
        'user',
        'sonet_group'
    ],

    /*
    |--------------------------------------------------------------------------
    | Application Placements
    |--------------------------------------------------------------------------
    |
    | Define where your application can be embedded within Bitrix24
    |
    */

    'placements' => [
        'CRM_LEAD_LIST_TOOLBAR' => [
            'title' => 'BTX Voucher - Leads',
            'description' => 'Manage vouchers for leads',
            'handler' => env('APP_URL') . '/bitrix24/crm/lead/toolbar'
        ],
        'CRM_DEAL_LIST_TOOLBAR' => [
            'title' => 'BTX Voucher - Deals',
            'description' => 'Manage vouchers for deals',
            'handler' => env('APP_URL') . '/bitrix24/crm/deal/toolbar'
        ],
        'CALL_CARD' => [
            'title' => 'BTX Voucher - Call',
            'description' => 'Quick voucher actions during calls',
            'handler' => env('APP_URL') . '/bitrix24/call/card'
        ]
    ],

    /*
    |--------------------------------------------------------------------------
    | Application Settings
    |--------------------------------------------------------------------------
    |
    | General application information and metadata
    |
    */

    'app' => [
        'name' => 'BTX Voucher',
        'description' => 'Advanced voucher management system for Bitrix24',
        'version' => '1.0.0',
        'icon' => env('APP_URL') . '/images/bitrix24-icon.png',
        'languages' => ['en', 'de', 'fr', 'es']
    ],

    /*
    |--------------------------------------------------------------------------
    | Event Handlers
    |--------------------------------------------------------------------------
    |
    | Bitrix24 events that your application wants to listen to
    |
    */

    'events' => [
        'ONCRMDEALUPDATE' => env('APP_URL') . '/bitrix24/webhooks/deal-update',
        'ONCRMLEADUPDATE' => env('APP_URL') . '/bitrix24/webhooks/lead-update',
        'ONTASKUPDATE' => env('APP_URL') . '/bitrix24/webhooks/task-update',
    ],

    /*
    |--------------------------------------------------------------------------
    | API Configuration
    |--------------------------------------------------------------------------
    |
    | Settings for making API calls to Bitrix24
    |
    */

    'api' => [
        'timeout' => 30,
        'retry_attempts' => 3,
        'retry_delay' => 1000, // milliseconds
    ]
];