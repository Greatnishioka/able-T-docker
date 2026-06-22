<?php

namespace App\Http\Actions\Auth;

use App\Application\Auth\Exception\UnauthenticatedException;
use App\Application\Auth\UseCase\SendEmailVerificationNotificationUseCase;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\Auth\SendEmailVerificationNotificationRequest;
use App\Http\Responders\Auth\EmailVerificationResponder;
use Symfony\Component\HttpFoundation\Response;

final class SendEmailVerificationNotificationAction
{
    /**
     * send email verification notification use case と responder を受け取る。
     */
    public function __construct(
        private readonly SendEmailVerificationNotificationUseCase $sendEmailVerificationNotificationUseCase,
        private readonly EmailVerificationResponder $responder,
    ) {}

    /**
     * 認証済み user に email verification notification を再送する。
     *
     * @throws UnauthenticatedException
     */
    public function __invoke(SendEmailVerificationNotificationRequest $request): Response
    {
        $sent = ($this->sendEmailVerificationNotificationUseCase)();

        if (! $sent) {
            return $this->responder->success(HttpResponseCode::NO_CONTENT, '');
        }

        return $this->responder->success(HttpResponseCode::ACCEPTED, 'Verification link sent.');
    }
}
