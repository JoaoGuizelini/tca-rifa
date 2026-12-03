<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AuditRequest;
use App\Services\AuditService;

class AuditController extends Controller
{
    public function __construct(protected AuditService $service) {}

    public function index(AuditRequest $request)
    {
        if ($request->boolean('record')) {
            $filters = $request->validated();
            return $this->service->audit(
                $filters['entity'],
                $filters['entity_id'],
                $filters,
                $request->user(),
            );
        }
        return $this->service->all($request->validated(), $request->user());
    }
}
