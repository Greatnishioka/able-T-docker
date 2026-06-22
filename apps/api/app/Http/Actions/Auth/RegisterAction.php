<?php

namespace App\Http\Actions\Auth;

use App\Application\Auth\UseCase\RegisterUserUseCase;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Responders\Auth\UserResponder;
use Illuminate\Http\JsonResponse;

final class RegisterAction
{
    /**
     * register use case と responder を受け取る。
     */
    public function __construct(
        private readonly RegisterUserUseCase $registerUserUseCase,
        private readonly UserResponder $responder,
    ) {}

    /**
     * user を初回登録し、session にログイン状態を保存する。
     */
    public function __invoke(RegisterRequest $request): JsonResponse
    {
        $user = ($this->registerUserUseCase)($request->inputData());

        return $this->responder->success(
            HttpResponseCode::CREATED,
            'Registration successful. Please verify your email address.',
            $user,
        );
    }
}
