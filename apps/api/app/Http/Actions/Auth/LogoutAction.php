<?php

namespace App\Http\Actions\Auth;

use App\Application\Auth\UseCase\LogoutUseCase;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\Auth\LogoutRequest;
use App\Http\Responders\Auth\LogoutResponder;
use Symfony\Component\HttpFoundation\Response;

final class LogoutAction
{
    /**
     * logout use case と responder を受け取る。
     */
    public function __construct(
        private readonly LogoutUseCase $logoutUseCase,
        private readonly LogoutResponder $responder,
    ) {}

    /**
     * session を破棄してログアウトする。
     */
    public function __invoke(LogoutRequest $request): Response
    {
        ($this->logoutUseCase)();

        return $this->responder->success(HttpResponseCode::NO_CONTENT, '');
    }
}
