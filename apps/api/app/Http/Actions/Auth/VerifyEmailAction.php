<?php

namespace App\Http\Actions\Auth;

use App\Application\Auth\UseCase\VerifyEmailUseCase;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\Auth\VerifyEmailRequest;
use App\Http\Responders\Auth\EmailVerificationResponder;
use Illuminate\Auth\Access\AuthorizationException;
use Symfony\Component\HttpFoundation\Response;

final class VerifyEmailAction
{
    /**
     * verify email use case と responder を受け取る。
     */
    public function __construct(
        private readonly VerifyEmailUseCase $verifyEmailUseCase,
        private readonly EmailVerificationResponder $responder,
    ) {}

    /**
     * signed URL の id と hash から email を認証済みにする。
     *
     * @throws AuthorizationException
     */
    public function __invoke(VerifyEmailRequest $request): Response
    {
        if (! ($this->verifyEmailUseCase)($request->inputData())) {
            throw new AuthorizationException;
        }

        return $this->responder->success(HttpResponseCode::OK, 'Email verified.');
    }
}
