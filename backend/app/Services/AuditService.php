<?php

namespace App\Services;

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
        abort_unless($this->permissions->isAuthorized('audit.index', $user), 403);
        return $this->repository->all($filters);
    }

    public function audit(string $entity, int|string $id, array $filters, User $user): array
    {
        abort_unless($this->permissions->isAuthorized('audit.index', $user), 403);
        return $this->repository->audit($entity, $id, $filters);
    }
}
