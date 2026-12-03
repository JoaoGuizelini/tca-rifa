<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Services\AccountService;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function __construct(protected AccountService $service) {}

    public function show(Request $request)
    {
        return $request->user();
    }

    public function store(RegisterRequest $request)
    {
        return $this->service->store($request->validated());
    }

    public function login(LoginRequest $request)
    {
        return $this->service->login($request->validated());
    }

    public function logout(Request $request)
    {
        $this->service->logout(
            $request->user(),
            (int) $request->user()->currentAccessToken()->getKey(),
        );

        return response()->noContent();
    }
}
