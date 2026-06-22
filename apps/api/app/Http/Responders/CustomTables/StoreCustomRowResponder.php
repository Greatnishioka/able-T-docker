<?php

namespace App\Http\Responders\CustomTables;

use App\Domain\CustomTables\Entity\CustomRowEntity;
use App\Http\Enums\HttpResponseCode;
use App\Http\Resources\CustomTables\StoreCustomRowResources;
use App\Http\Responders\BaseResponder;
use Illuminate\Http\JsonResponse;

final class StoreCustomRowResponder extends BaseResponder
{
    /**
     * Custom row 作成 response の生成に使用する resource を注入する。
     */
    public function __construct(private readonly StoreCustomRowResources $resources) {}

    /**
     * Custom row 作成の success response を生成する。
     */
    public function success(HttpResponseCode $code, string $message, CustomRowEntity $row): JsonResponse
    {
        return $this->jsonResponse($code, $this->resources->makeResponse($message, $row));
    }

    /**
     * Custom row 作成の error response を生成する。
     */
    public function error(HttpResponseCode $code, string $message): JsonResponse
    {
        return $this->jsonResponse($code, ['message' => $message, 'data' => []]);
    }
}
