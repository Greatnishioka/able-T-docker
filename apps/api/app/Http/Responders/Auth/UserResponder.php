<?php

namespace App\Http\Responders\Auth;

use App\Domain\Auth\Entity\AuthenticatedUserEntity;
use App\Http\Enums\HttpResponseCode;
use App\Http\Resources\Auth\UserResources;
use App\Http\Responders\BaseResponder;
use Illuminate\Http\JsonResponse;

final class UserResponder extends BaseResponder
{
    /**
     * user resource を受け取る。
     */
    public function __construct(
        private readonly UserResources $userResources,
    ) {}

    /**
     * 認証済み user 情報の JSON response を返す。
     */
    public function success(HttpResponseCode $code, string $message, AuthenticatedUserEntity $entity): JsonResponse
    {

        $responseData = $this->userResources->makeResponse($message, $entity);

        return $this->jsonResponse($code, $responseData);
    }

    /**
     * 認証済み user 情報の error JSON response を返す。
     */
    public function error(HttpResponseCode $code, string $message, AuthenticatedUserEntity $entity): JsonResponse
    {

        $responseData = $this->userResources->makeResponse($message, $entity);

        return $this->jsonResponse($code, $responseData);
    }
}
