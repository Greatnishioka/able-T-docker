<?php

namespace App\Http\Responders\Auth;

use App\Http\Enums\HttpResponseCode;
use App\Http\Resources\Auth\EmailVerificationResources;
use App\Http\Responders\BaseResponder;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

final class EmailVerificationResponder extends BaseResponder
{
    /**
     * email verification resource を受け取る。
     */
    public function __construct(
        private readonly EmailVerificationResources $emailVerificationResources,
    ) {}

    /**
     * email verification 系の success response を返す。
     */
    public function success(HttpResponseCode $code, string $message): SymfonyResponse
    {
        if ($code === HttpResponseCode::NO_CONTENT) {
            return response()->noContent();
        }

        $responseData = $this->emailVerificationResources->makeResponse($message);

        return $this->jsonResponse($code, $responseData);
    }

    /**
     * email verification 系の error response を返す。
     */
    public function error(HttpResponseCode $code, string $message): JsonResponse
    {
        $responseData = $this->emailVerificationResources->makeResponse($message);

        return $this->jsonResponse($code, $responseData);
    }
}
