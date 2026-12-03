<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;
use App\Repositories\TokenRepository;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountService
{
    public function __construct(
        protected UserRepository $repository,
        protected TokenRepository $tokens,
    ) {}

    public function store(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $user = $this->repository->store(
                Arr::only($data, ['name', 'email', 'cpf', 'phone', 'password']),
            );

            return $this->tokens->issue($user->fresh(), $data['device_name'] ?? 'Bilhete');
        });
    }

    public function login(array $data): array
    {
        $user = $this->repository->findByEmail($data['email']);
        if (!$user || !Hash::check($data['password'], $user->password) || $user->suspended) {
            throw ValidationException::withMessages([
                'email' => 'Credenciais inválidas ou conta suspensa.',
            ]);
        }
        return $this->tokens->issue($user, $data['device_name'] ?? 'Bilhete');
    }

    public function logout(User $user, int $tokenId): void
    {
        $this->tokens->revoke($user, $tokenId);
    }
}
