<?php

require_once __DIR__ . '/audit_architecture.php';

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;

$credentials = [
    'email' => $participant->email,
    'password' => 'SenhaLocalTeste123',
    'device_name' => 'Teste Sanctum',
];
$first = http('POST', '/api/login', data: $credentials);
$second = http('POST', '/api/login', data: $credentials);
check(
    $first['token_type'] === 'Bearer' &&
        $first['user']['id'] === $participant->id &&
        !isset($first['user']['password']),
    'Contrato de autenticação inválido.',
);
$stored = PersonalAccessToken::findToken($first['token']);
check(
    $stored &&
        $stored->name === 'Teste Sanctum' &&
        strlen($stored->token) === 64 &&
        $stored->token !== $first['token'],
    'Token não foi armazenado como hash.',
);
check(
    $stored->expires_at->isFuture() && $stored->expires_at->lessThanOrEqualTo(now()->addHours(8)),
    'Validade do token inválida.',
);
check(
    http('GET', '/api/eu', token: $first['token'])['id'] === $participant->id,
    'Bearer não autenticou.',
);
http('GET', '/api/eu', token: 'invalido', expected: 401);
http('GET', '/api/eu', expected: 401);
http('GET', '/api/csrf', expected: 404);
http('POST', '/api/logout', expected: 401);
http('POST', '/api/logout', token: $first['token'], expected: 204);
http('GET', '/api/eu', token: $first['token'], expected: 401);
check(
    http('GET', '/api/eu', token: $second['token'])['id'] === $participant->id,
    'Logout revogou outro dispositivo.',
);

revoke($participant, 'campaign.index');
http('GET', '/api/campanhas', token: $second['token'], expected: 403);
grant($participant, 'campaign.index');
http('GET', '/api/campanhas', token: $second['token']);
User::whereKey($participant->id)->update(['suspended' => true]);
http('GET', '/api/eu', token: $second['token'], expected: 403);
User::whereKey($participant->id)->update(['suspended' => false]);
http('GET', '/api/eu', token: $second['token']);
PersonalAccessToken::findToken($second['token'])
    ->forceFill(['expires_at' => now()->subMinute()])
    ->save();
http('GET', '/api/eu', token: $second['token'], expected: 401);

// A previously authenticated web guard must never authorize a cookie-only API request.
Auth::forgetGuards();
Auth::guard('web')->setUser($admin);
$cookieOnly = Request::create('/api/eu', 'GET', server: ['HTTP_ACCEPT' => 'application/json']);
$response = $kernel->handle($cookieOnly);
$kernel->terminate($cookieOnly, $response);
check($response->getStatusCode() === 401, 'A API aceitou uma sessão web sem token.');
Auth::forgetGuards();

foreach (Illuminate\Support\Facades\Route::getRoutes() as $route) {
    if (!str_starts_with($route->uri(), 'api/')) {
        continue;
    }
    $middleware = $app['router']->gatherRouteMiddleware($route);
    check(
        !in_array(Illuminate\Session\Middleware\StartSession::class, $middleware, true),
        'Rota de tokens iniciou sessão.',
    );
    check(
        !in_array('auth.session', $route->gatherMiddleware(), true),
        'Rota de tokens exige autenticação de sessão.',
    );
}
echo "OK: Sanctum Bearer real, hash, expiração, logout por dispositivo, token inválido/revogado, suspensão, revogação de permissões e rejeição de sessão web.\n";
