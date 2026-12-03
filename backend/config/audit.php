<?php

return [
    'enabled' => env('AUDITING_ENABLED', true),
    'implementation' => App\Models\Audit::class,
    'user' => [
        'morph_prefix' => 'user',
        'guards' => ['sanctum'],
        'resolver' => OwenIt\Auditing\Resolvers\UserResolver::class,
    ],
    'resolvers' => [
        'ip_address' => OwenIt\Auditing\Resolvers\IpAddressResolver::class,
        'user_agent' => OwenIt\Auditing\Resolvers\UserAgentResolver::class,
        'url' => App\Audit\UrlResolver::class,
    ],
    'events' => ['created', 'updated', 'deleted', 'restored'],
    'strict' => true,
    'exclude' => ['password', 'remember_token', 'cpf', 'phone', 'email', 'document'],
    'empty_values' => false,
    'allowed_empty_values' => [],
    'allowed_array_values' => true,
    'timestamps' => false,
    'threshold' => 0,
    'driver' => 'database',
    'drivers' => ['database' => ['table' => 'audits', 'connection' => null]],
    'queue' => ['enable' => false],
    'console' => false,
];
