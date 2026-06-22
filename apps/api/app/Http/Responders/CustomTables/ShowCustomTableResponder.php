<?php

namespace App\Http\Responders\CustomTables;

use App\Domain\CustomTables\Entity\CustomTableEntity;
use App\Http\Enums\HttpResponseCode;
use App\Http\Resources\CustomTables\ShowCustomTableResources;
use App\Http\Responders\BaseResponder;
use Illuminate\Http\JsonResponse;

final class ShowCustomTableResponder extends BaseResponder
{
    /**
     * Custom table 詳細 response の生成に使用する resource を注入する。
     */
    public function __construct(private readonly ShowCustomTableResources $resources) {}

    /**
     * Custom table 詳細の success response を生成する。
     */
    public function success(HttpResponseCode $code, string $message, CustomTableEntity $table): JsonResponse
    {
        return $this->jsonResponse($code, $this->resources->makeResponse($message, $table));
    }

    /**
     * Custom table 詳細取得の error response を生成する。
     */
    public function error(HttpResponseCode $code, string $message): JsonResponse
    {
        return $this->jsonResponse($code, ['message' => $message, 'data' => []]);
    }
}
