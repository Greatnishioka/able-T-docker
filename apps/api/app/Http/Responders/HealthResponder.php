<?php

namespace App\Http\Responders;

use App\Http\Enums\HttpResponseCode;
use App\Http\Resources\HealthResources;
use Illuminate\Http\JsonResponse;

final class HealthResponder extends BaseResponder
{
    /**
     * Health response の生成に使用する resource を注入する。
     */
    public function __construct(private readonly HealthResources $resources) {}

    /**
     * Health check の success response を生成する。
     */
    public function success(HttpResponseCode $code, string $message): JsonResponse
    {
        return $this->jsonResponse($code, $this->resources->makeResponse($message));
    }

    /**
     * Health check の error response を生成する。
     */
    public function error(HttpResponseCode $code, string $message): JsonResponse
    {
        return $this->jsonResponse($code, ['message' => $message, 'data' => []]);
    }
}
