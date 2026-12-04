<?php

require_once __DIR__ . '/category_architecture.php';

use App\Models\Campaign;
use Illuminate\Support\Facades\DB;

$sample = DB::table('campaigns')->where('id', 1)->first();
for ($index = 1; $index <= 5; $index++) {
    $data = (array) $sample;
    unset($data['id']);
    $data['title'] = 'Paginação ' . $index;
    DB::table('campaigns')->insert($data);
}

$first = http('GET', '/api/campanhas?page=1', $participant);
$second = http('GET', '/api/campanhas?page=2', $participant);
check($first['total'] === 17 && $first['last_page'] === 3, 'Total de páginas incorreto.');
check(count($first['data']) === 6 && count($second['data']) === 6, 'Tamanho das páginas incorreto.');
check(count(http('GET', '/api/campanhas?page=3', $participant)['data']) === 5, 'Última página incorreta.');
check(
    array_intersect(array_column($first['data'], 'id'), array_column($second['data'], 'id')) === [],
    'Campanhas repetidas entre páginas.',
);
$filtered = http('GET', '/api/campanhas?page=1&q=Paginação&category=1&sort=popular', $participant);
check($filtered['total'] === 5, 'Filtros não foram preservados na paginação.');
check(http('GET', '/api/campanhas?page=4', $participant)['data'] === [], 'Página excedente incorreta.');
http('GET', '/api/campanhas?page=0', $participant, expected: 422);
http('GET', '/api/campanhas?page=abc', $participant, expected: 422);
http('GET', '/api/campanhas?page=1', expected: 401);
check(count(http('GET', '/api/campanhas', $participant)) === 17, 'Contrato sem paginação alterado.');

echo "OK: paginação do catálogo, filtros, páginas distintas, validação e contrato anterior.\n";
