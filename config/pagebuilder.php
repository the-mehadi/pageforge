<?php

return [
    'editor' => [
        'enabled' => true,
        'prefix' => 'admin/pagebuilder',
        'domain' => null,
        'middleware' => ['web', 'auth'],
    ],

    'public' => [
        'enabled' => true,
        'prefix' => 'pages',
        'domain' => null,
        'middleware' => ['web'],
        'layout' => 'pagebuilder::layout',
    ],

    'media' => [
        'disk' => 'public',
        'directory' => 'pagebuilder',
        'max_size' => 5120,
        'allow_svg' => false,
        'allowed_types' => [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'video/mp4',
            'video/webm',
            'application/pdf',
        ],
    ],

    'cache' => [
        'store' => null,
        'ttl' => 3600,
        'prefix' => 'pagebuilder',
    ],

    'permissions' => [
        'edit' => null,
        'publish' => null,
    ],

    'schema_version' => 1,

    'widgets' => [],
];
