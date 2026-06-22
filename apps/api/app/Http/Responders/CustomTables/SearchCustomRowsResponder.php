<?php

namespace App\Http\Responders\CustomTables;

use App\Domain\CustomTables\Entity\CustomRowSearchResultEntity;
use App\Http\Enums\HttpResponseCode;
use App\Http\Resources\CustomTables\SearchCustomRowsResources;
use App\Http\Responders\BaseResponder;
use Illuminate\Http\JsonResponse;

final class SearchCustomRowsResponder extends BaseResponder
{
    /**
     * Custom rows search response の生成に使用する resource を注入する。
     */
    public function __construct(
        private readonly SearchCustomRowsResources $resources,
    ) {}

    /**
     * Custom rows search の success response を生成する。
     */
    public function success(HttpResponseCode $code, string $message, CustomRowSearchResultEntity $result): JsonResponse
    {
        return $this->jsonResponse($code, $this->resources->makeResponse($message, $result));
    }

    /**
     * Custom rows search の error response を生成する。
     */
    public function error(HttpResponseCode $code, string $message): JsonResponse
    {
        return $this->jsonResponse($code, ['message' => $message, 'data' => []]);
    }
}
