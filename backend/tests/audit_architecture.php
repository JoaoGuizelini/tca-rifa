<?php

require_once __DIR__ . '/permission_architecture.php';

use App\Models\Audit;
use App\Models\Campaign;
use App\Models\Category;
use App\Models\Organizer;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

check(Audit::count() > 0, 'Os eventos Eloquent não geraram auditoria.');
foreach (
    [Campaign::class, Category::class, Organizer::class, Reservation::class, User::class]
    as $type
) {
    check(Audit::where('auditable_type', $type)->exists(), 'Entidade não auditada: ' . $type);
}
$drawAudit = Audit::where('auditable_type', Campaign::class)
    ->where('auditable_id', 1)
    ->get()
    ->first(fn($audit) => ($audit->new_values['status'] ?? null) === 'encerrada');
check($drawAudit && $drawAudit->user_id === $organizer->id, 'Sorteio sem responsável no audit.');
check(
    ($drawAudit->old_values['status'] ?? null) === 'ativa' &&
        in_array($drawAudit->new_values['winner'] ?? null, [1, 2], true),
    'Auditoria não preservou antes/depois do sorteio.',
);
foreach (['confirmada', 'expirada'] as $status) {
    check(
        Audit::where('auditable_type', Reservation::class)
            ->get()
            ->contains(fn($audit) => ($audit->new_values['status'] ?? null) === $status),
        'Estado de reserva não auditado: ' . $status,
    );
}
check(
    Audit::where('auditable_type', Organizer::class)
        ->get()
        ->contains(fn($audit) => ($audit->new_values['status'] ?? null) === 'aprovado'),
    'Decisão de identidade sem auditoria.',
);
check(
    Audit::where('auditable_type', User::class)
        ->get()
        ->contains(fn($audit) => array_key_exists('suspended', $audit->new_values)),
    'Suspensão sem auditoria.',
);
foreach (Audit::all() as $audit) {
    foreach (['password', 'remember_token', 'cpf', 'phone', 'email', 'document'] as $secret) {
        check(
            !array_key_exists($secret, $audit->old_values) &&
                !array_key_exists($secret, $audit->new_values),
            'Dado privado gravado: ' . $secret,
        );
    }
}

http('GET', '/api/admin/auditoria', expected: 401);
http('GET', '/api/admin/auditoria', $participant, expected: 403);
http('GET', '/api/admin/auditoria', $organizer, expected: 403);
$before = Audit::count();
http(
    'POST',
    '/api/admin/categorias?token=NAO_GRAVAR',
    $admin,
    ['name' => 'Categoria auditada'],
    204,
);
$category = Category::where('name', 'Categoria auditada')->firstOrFail()->toArray();
$created = Audit::where('auditable_type', Category::class)
    ->where('auditable_id', $category['id'])
    ->latest('id')
    ->firstOrFail();
check(
    $created->user_id === $admin->id &&
        $created->event === 'created' &&
        !str_contains($created->url, 'NAO_GRAVAR'),
    'Responsável ou URL de auditoria inválidos.',
);
http(
    'POST',
    '/api/admin/categorias/' . $category['id'],
    $admin,
    ['name' => 'Categoria alterada'],
    204,
);
$baseHistory = app(App\Services\CategoryService::class)->audit($category['id']);
check(
    $baseHistory->total() === 2 && $baseHistory->items()[0]->event === 'updated',
    'BaseService/BaseRepository audit($id) não delegou a consulta do registro.',
);
foreach (
    [
        'campaign' => 1,
        'category' => $category['id'],
        'organizer' => Audit::where('auditable_type', Organizer::class)->firstOrFail()
            ->auditable_id,
        'reservation' => Reservation::firstOrFail()->id,
        'user' => $participant->id,
    ]
    as $entity => $entityId
) {
    $history = http(
        'GET',
        '/api/admin/auditoria?record=1&entity=' . $entity . '&entity_id=' . $entityId,
        $admin,
    );
    check($history['total'] > 0, 'Histórico por registro vazio: ' . $entity);
    foreach ($history['data'] as $entry) {
        check(
            $entry['entity'] === $entity && (int) $entry['entity_id'] === (int) $entityId,
            'Histórico misturou registros de outra entidade ou ID.',
        );
    }
}
http('GET', '/api/admin/auditoria?record=1', $admin, expected: 422);
http('GET', '/api/admin/auditoria?record=1&entity=qualquer&entity_id=1', $admin, expected: 422);
http(
    'GET',
    '/api/admin/auditoria?record=1&entity=category&entity_id=999999',
    $admin,
    expected: 404,
);
http(
    'GET',
    '/api/admin/auditoria?record=1&entity=campaign&entity_id=1',
    $participant,
    expected: 403,
);
http('GET', '/api/admin/auditoria?record=1&entity=campaign&entity_id=1', $organizer, expected: 403);
http('GET', '/api/admin/auditoria?record=1&entity=campaign&entity_id=1', expected: 401);
http('DELETE', '/api/admin/categorias/' . $category['id'], $admin, expected: 204);
http(
    'GET',
    '/api/admin/auditoria?record=1&entity=category&entity_id=' . $category['id'],
    $admin,
    expected: 404,
);
check(Audit::count() === $before + 3, 'CRUD não gerou exatamente três registros.');
$filtered = http(
    'GET',
    '/api/admin/auditoria?entity=category&entity_id=' . $category['id'] . '&event=updated',
    $admin,
);
check(
    $filtered['total'] === 1 &&
        $filtered['data'][0]['old_values']['name'] === 'Categoria auditada' &&
        $filtered['data'][0]['new_values']['name'] === 'Categoria alterada',
    'Filtro ou valores anteriores/novos inválidos.',
);
check($filtered['data'][0]['actor']['id'] === $admin->id, 'Responsável não aparece na consulta.');
$page = http('GET', '/api/admin/auditoria?page=2', $admin);
check($page['current_page'] === 2 && count($page['data']) <= 20, 'Paginação inválida.');
http('GET', '/api/admin/auditoria?entity=qualquer', $admin, expected: 422);
revoke($admin, 'audit.index');
http('GET', '/api/admin/auditoria', $admin, expected: 403);
http('GET', '/api/admin/auditoria?record=1&entity=campaign&entity_id=1', $admin, expected: 403);
grant($admin, 'audit.index');

$before = Audit::count();
try {
    DB::transaction(function () {
        Category::create(['name' => 'Rollback auditado']);
        throw new RuntimeException('rollback esperado');
    });
} catch (RuntimeException $error) {
    check($error->getMessage() === 'rollback esperado', 'Erro inesperado no rollback.');
}
check(
    Audit::count() === $before && !Category::where('name', 'Rollback auditado')->exists(),
    'Auditoria sobreviveu ao rollback da operação.',
);
Audit::creating(fn() => throw new RuntimeException('falha audit esperada'));
try {
    app(App\Services\CategoryService::class)->store(['name' => 'Falha de auditoria']);
    throw new RuntimeException('Falha de audit não propagada.');
} catch (RuntimeException $error) {
    check($error->getMessage() === 'falha audit esperada', 'Falha de audit não propagada.');
} finally {
    Audit::flushEventListeners();
}
check(
    !Category::where('name', 'Falha de auditoria')->exists(),
    'Operação persistiu sem auditoria.',
);
// Only the three newest audit migrations are rolled back in this disposable DB.
$usersBefore = DB::table('users')->count();
$campaignsBefore = DB::table('campaigns')->count();
revoke($admin, 'category.store');
check(
    Illuminate\Support\Facades\Artisan::call('migrate:rollback', [
        '--step' => 4,
        '--path' => [
            'database/migrations/2026_12_01_000000_create_audits_table.php',
            'database/migrations/2026_12_01_000001_add_audit_resource.php',
            'database/migrations/2026_12_01_000002_add_audit_permission.php',
        ],
        '--force' => true,
    ]) === 0,
    'Rollback da auditoria falhou.',
);
check(
    !Illuminate\Support\Facades\Schema::hasTable('audits') &&
        !App\Models\Resource::where('name', 'audit.index')->exists(),
    'Rollback incompleto da auditoria.',
);
check(
    Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]) === 0,
    'Reaplicação da auditoria falhou.',
);
check(
    Audit::count() === 0 &&
        DB::table('users')->count() === $usersBefore &&
        DB::table('campaigns')->count() === $campaignsBefore,
    'Migrações alteraram dados principais.',
);
check(
    !app(App\Services\PermissionService::class)->isAuthorized('category.store', $admin),
    'Migração reaplicou grant revogado.',
);
grant($admin, 'category.store');
echo "OK: auditoria do ZIP, eventos, responsável, antes/depois, dados privados excluídos, consulta autorizada, revogação, filtros, paginação e atomicidade.\n";
