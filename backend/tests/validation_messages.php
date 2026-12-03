<?php

require_once __DIR__ . '/category_architecture.php';

// Isolate the public-route throttle budget from the preceding authentication suite.
check(config('cache.default') === 'array', 'A suíte de mensagens exige cache isolado em memória.');
app('cache')->store('array')->flush();

use Illuminate\Http\UploadedFile;

function expectMessage(array $response, string $field, string $message): void
{
    check(
        in_array($message, $response['errors'][$field] ?? [], true),
        'Mensagem inválida para ' . $field . ': ' . json_encode($response, JSON_UNESCAPED_UNICODE),
    );
    check(
        !preg_match('/\(and |validation\.|:attribute|:min|:max/', $response['message']),
        'Resumo não traduzido ou placeholder exposto.',
    );
}

$missing = http('POST', '/api/cadastro', data: [], expected: 422);
expectMessage($missing, 'name', 'O campo nome é obrigatório.');
expectMessage($missing, 'password', 'O campo senha é obrigatório.');
check(
    str_contains($missing['message'], 'e mais') && str_contains($missing['message'], 'erros'),
    'Resumo de múltiplos erros não foi traduzido.',
);
$registration = [
    'name' => 'Nome com Letras Misturadas',
    'email' => 'admin@bilhete.test',
    'cpf' => '52998224725',
    'phone' => '123',
    'password' => 'SenhaValida123',
    'password_confirmation' => 'OutraSenha123',
];
$invalid = http('POST', '/api/cadastro', data: $registration, expected: 422);
expectMessage($invalid, 'email', 'Este e-mail já está cadastrado.');
expectMessage($invalid, 'cpf', 'Este CPF já está cadastrado.');
expectMessage($invalid, 'phone', 'Informe um telefone com DDD e 10 ou 11 dígitos.');
expectMessage($invalid, 'password', 'A confirmação da senha não coincide.');
expectMessage(
    http('POST', '/api/login', data: ['email' => 'invalido', 'password' => 'senha'], expected: 422),
    'email',
    'Informe um e-mail válido.',
);
expectMessage(
    http('POST', '/api/admin/categorias', $admin, [], 422),
    'name',
    'O campo nome da categoria é obrigatório.',
);
expectMessage(
    http('POST', '/api/admin/categorias', $admin, ['name' => 'Esporte'], 422),
    'name',
    'Já existe uma categoria com esse nome.',
);

$draft = [
    'title' => 'Título de Teste',
    'description' => 'Descrição de teste',
    'prize' => 'Prêmio',
    'rules' => 'Regulamento',
    'quantity' => 10,
    'price' => 100,
    'starts' => today()->format('Y-m-d'),
    'ends' => today()->addDay()->format('Y-m-d'),
    'category_id' => 1,
];
$invalid = http(
    'POST',
    '/api/estudio/campanhas',
    $organizer,
    array_replace($draft, [
        'quantity' => 0,
        'price' => 0,
        'ends' => today()->subDay()->format('Y-m-d'),
        'category_id' => 999999,
    ]),
    422,
);
expectMessage($invalid, 'quantity', 'A campanha deve ter entre 1 e 2000 números.');
expectMessage($invalid, 'price', 'O valor por número deve ficar entre R$ 0,01 e R$ 10.000,00.');
expectMessage(
    $invalid,
    'ends',
    'A data final deve ser igual ou posterior à data inicial e à data de hoje.',
);
expectMessage($invalid, 'category_id', 'Selecione uma categoria cadastrada.');
expectMessage(
    http(
        'POST',
        '/api/estudio/campanhas',
        $organizer,
        array_replace($draft, ['starts' => 'invalida']),
        422,
    ),
    'starts',
    'Informe a data inicial no formato AAAA-MM-DD.',
);
$invalid = http('POST', '/api/estudio/campanhas', $organizer, $draft, 422, [
    'photos' => [
        UploadedFile::fake()->create('foto.png', 4097, 'image/png'),
        UploadedFile::fake()->create('foto2.png', 1, 'image/png'),
    ],
]);
expectMessage($invalid, 'photos', 'Envie no máximo uma foto por campanha.');
expectMessage($invalid, 'photos.0', 'Cada foto deve ter no máximo 4 MB.');

expectMessage(
    http('POST', '/api/campanhas/1/reservar', $participant, ['numbers' => [1, 1]], 422),
    'numbers.0',
    'Não repita números na mesma reserva.',
);
expectMessage(
    http('POST', '/api/campanhas/1/reservar', $participant, ['numbers' => range(1, 51)], 422),
    'numbers',
    'Selecione no máximo 50 números por reserva.',
);
expectMessage(
    http(
        'POST',
        '/api/estudio/campanhas/1/status',
        $organizer,
        ['action' => 'resultado', 'winner' => 1],
        422,
    ),
    'winner',
    'O número vencedor é definido automaticamente pelo sorteio.',
);
expectMessage(
    http(
        'POST',
        '/api/verificacao',
        $participant,
        ['public_name' => 'Teste', 'bio' => 'Apresentação'],
        422,
    ),
    'document',
    'Envie um documento de identidade para solicitar a verificação.',
);
expectMessage(
    http(
        'POST',
        '/api/verificacao',
        $participant,
        ['public_name' => 'Teste', 'bio' => 'Apresentação'],
        422,
        [
            'document' => UploadedFile::fake()->create('documento.pdf', 5121, 'application/pdf'),
        ],
    ),
    'document',
    'O documento deve ter no máximo 5 MB.',
);
expectMessage(
    http(
        'POST',
        '/api/admin/campanhas/1',
        $admin,
        ['approve' => 'invalido', 'reason' => 'Teste'],
        422,
    ),
    'approve',
    'Informe uma decisão válida para a análise.',
);
expectMessage(
    http(
        'POST',
        '/api/admin/usuarios/' . $participant->id,
        $admin,
        ['suspended' => 'invalido'],
        422,
    ),
    'suspended',
    'Informe uma situação válida para a conta.',
);
expectMessage(
    http('GET', '/api/admin/auditoria?record=1', $admin, expected: 422),
    'entity',
    'Informe o tipo de registro para consultar o histórico individual.',
);
expectMessage(
    http('GET', '/api/admin/auditoria?page=0', $admin, expected: 422),
    'page',
    'O campo página deve ser no mínimo 1.',
);
echo "OK: mensagens de validação em português, campos legíveis, resumo plural, datas, limites, uploads, auditoria e regras preservadas.\n";
