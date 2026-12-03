<?php

namespace App\Repositories;

use App\Models\User;

class TokenRepository
{
    public function issue(User $user, string $deviceName): array
    {
        $expires = now()->addMinutes(config('sanctum.expiration'));
        $token = $user->createToken($deviceName, ['*'], $expires);

        return [
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expires->toIso8601String(),
            'user' => $user,
        ];
    }

    public function revoke(User $user, int $tokenId): void
    {
        $user->tokens()->whereKey($tokenId)->delete();
    }
}
