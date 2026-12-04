<?php

namespace App\Services;

use Symfony\Component\HttpKernel\Exception\HttpException;


use App\Models\User;
use App\Repositories\AuditRepository;

class AuditService
{
    public function __construct(
        protected AuditRepository $repository,
        protected PermissionService $permissions,
    ) {}

    public function all(array $filters, User $user): array
    {
        if (!$this->permissions->isAuthorized('audit.index', $user)) {
            throw new HttpException(403);
        }
        return $this->repository->all($filters);
    }

    public function audit(string $entity, int|string $id, array $filters, User $user): array
    {
        if (!$this->permissions->isAuthorized('audit.index', $user)) {
            throw new HttpException(403);
        }
        return $this->repository->audit($entity, $id, $filters);
    }
}
