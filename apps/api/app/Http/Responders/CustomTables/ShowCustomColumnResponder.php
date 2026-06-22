<?php

namespace App\Http\Responders\CustomTables;

use App\Domain\CustomTables\Entity\CustomColumnEntity;
use App\Http\Enums\HttpResponseCode;
use App\Http\Resources\CustomTables\ShowCustomColumnResources;
use App\Http\Responders\BaseResponder;
use Illuminate\Http\JsonResponse;

final class ShowCustomColumnResponder extends BaseResponder
{
    /**
     * Custom column 詳細 response の生成に使用する resource を注入する。
     */
    public function __construct(private readonly ShowCustomColumnResources $resources) {}

    /**
     * Custom column 詳細の success response を生成する。
     */
    public function success(HttpResponseCode $code, string $message, CustomColumnEntity $column): JsonResponse
    {
        return $this->jsonResponse($code, $this->resources->makeResponse($message, $column));
    }

    /**
     * Custom column 詳細取得の error response を生成する。
     */
    public function error(HttpResponseCode $code, string $message): JsonResponse
    {
        return $this->jsonResponse($code, ['message' => $message, 'data' => []]);
    }
}
