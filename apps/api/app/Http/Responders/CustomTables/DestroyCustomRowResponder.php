<?php

namespace App\Http\Responders\CustomTables;

use App\Http\Enums\HttpResponseCode;
use App\Http\Resources\CustomTables\DestroyCustomRowResources;
use App\Http\Responders\BaseResponder;
use Illuminate\Http\JsonResponse;

final class DestroyCustomRowResponder extends BaseResponder
{
    /**
     * Custom row 削除 response の生成に使用する resource を注入する。
     */
    public function __construct(private readonly DestroyCustomRowResources $resources) {}

    /**
     * Custom row 削除の success response を生成する。NO_CONTENT の場合は body が空となる。
     */
    public function success(HttpResponseCode $code, string $message): JsonResponse
    {
        return $this->jsonResponse($code, $this->resources->makeResponse($message));
    }

    /**
     * Custom row 削除の error response を生成する。
     */
    public function error(HttpResponseCode $code, string $message): JsonResponse
    {
        return $this->jsonResponse($code, ['message' => $message, 'data' => []]);
    }
}
