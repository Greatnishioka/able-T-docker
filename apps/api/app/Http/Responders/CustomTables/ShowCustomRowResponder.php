<?php

namespace App\Http\Responders\CustomTables;

use App\Domain\CustomTables\Entity\CustomRowEntity;
use App\Http\Enums\HttpResponseCode;
use App\Http\Resources\CustomTables\ShowCustomRowResources;
use App\Http\Responders\BaseResponder;
use Illuminate\Http\JsonResponse;

final class ShowCustomRowResponder extends BaseResponder
{
    /**
     * Custom row 詳細 response の生成に使用する resource を注入する。
     */
    public function __construct(private readonly ShowCustomRowResources $resources) {}

    /**
     * Custom row 詳細の success response を生成する。
     */
    public function success(HttpResponseCode $code, string $message, CustomRowEntity $row): JsonResponse
    {
        return $this->jsonResponse($code, $this->resources->makeResponse($message, $row));
    }

    /**
     * Custom row 詳細取得の error response を生成する。
     */
    public function error(HttpResponseCode $code, string $message): JsonResponse
    {
        return $this->jsonResponse($code, ['message' => $message, 'data' => []]);
    }
}
