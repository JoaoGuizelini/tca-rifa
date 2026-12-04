<?php

require_once __DIR__ . '/category_architecture.php';

use Symfony\Component\HttpKernel\Exception\HttpException;
use App\Services\AuditService;
use App\Services\CampaignService;
use App\Services\CategoryService;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;

// Verify the exceptions supported by Laravel preserve the existing API contract.
$cases = [
    [fn() => app(CategoryService::class)->remove(1), 409, 'Categoria em uso.'],
    [fn() => app(CampaignService::class)->find(999999, $participant), 404, ''],
    [fn() => app(AuditService::class)->all([], $participant), 403, ''],
    [fn() => app(CampaignService::class)->store(['photos' => [1, 2]], $organizer), 422, 'Envie somente uma foto por campanha.'],
];

foreach ($cases as [$operation, $status, $message]) {
    $caught = null;
    try {
        $operation();
    } catch (HttpException $error) {
        $caught = $error;
    }
    check($caught instanceof HttpException, 'Service não lançou a exceção esperada.');
    check($caught->getStatusCode() === $status, 'Status da exceção alterado.');
    check($caught->getMessage() === $message, 'Mensagem da regra alterada.');

    $response = app(ExceptionHandler::class)->render(Request::create('/api/campanhas'), $caught);
    check($response->getStatusCode() === $status, 'Conversão HTTP incorreta.');
    check(json_decode($response->getContent(), true) === ['message' => $message], 'Contrato JSON alterado.');
}

check(\App\Models\Category::find(1) !== null, 'Falha de negócio removeu uma categoria em uso.');
echo "OK: exceções HTTP integradas ao Laravel, mensagens, contrato JSON e proteção de persistência.\n";
