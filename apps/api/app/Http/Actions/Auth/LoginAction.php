<?php

namespace App\Http\Actions\Auth;

use App\Application\Auth\Exception\InvalidCredentialsException;
use App\Application\Auth\UseCase\LoginUseCase;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Responders\Auth\UserResponder;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

final class LoginAction
{
    /**
     * login use case と responder を受け取る。
     */
    public function __construct(
        private readonly LoginUseCase $loginUseCase,
        private readonly UserResponder $responder,
    ) {}

    /**
     * credentials を検証してログインし、認証済み user を返す。
     *
     * @throws ValidationException
     */
    public function __invoke(LoginRequest $request): JsonResponse
    {
        try {
            $user = ($this->loginUseCase)($request->inputData());
        } catch (InvalidCredentialsException) {
            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        return $this->responder->success(HttpResponseCode::OK, 'Login successful.', $user);
    }
}
