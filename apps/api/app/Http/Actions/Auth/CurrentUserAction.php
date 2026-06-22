<?php

namespace App\Http\Actions\Auth;

use App\Application\Auth\Exception\UnauthenticatedException;
use App\Application\Auth\UseCase\CurrentUserUseCase;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\Auth\CurrentUserRequest;
use App\Http\Responders\Auth\UserResponder;
use Illuminate\Http\JsonResponse;

final class CurrentUserAction
{
    /**
     * current user use case と responder を受け取る。
     */
    public function __construct(
        private readonly CurrentUserUseCase $currentUserUseCase,
        private readonly UserResponder $responder,
    ) {}

    /**
     * session の認証済み user を返す。
     *
     * @throws UnauthenticatedException
     */
    public function __invoke(CurrentUserRequest $request): JsonResponse
    {
        $user = ($this->currentUserUseCase)();

        return $this->responder->success(HttpResponseCode::OK, 'Current user retrieved.', $user);
    }
}
