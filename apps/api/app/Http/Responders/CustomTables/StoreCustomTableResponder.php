<?php

namespace App\Http\Responders\CustomTables;

use App\Domain\CustomTables\Entity\CustomTableEntity;
use App\Http\Enums\HttpResponseCode;
use App\Http\Resources\CustomTables\StoreCustomTableResources;
use App\Http\Responders\BaseResponder;
use Illuminate\Http\JsonResponse;

final class StoreCustomTableResponder extends BaseResponder
{
    /**
     * Custom table 作成 response の生成に使用する resource を注入する。
     */
    public function __construct(private readonly StoreCustomTableResources $resources) {}

    /**
     * Custom table 作成の success response を生成する。
     */
    public function success(HttpResponseCode $code, string $message, CustomTableEntity $table): JsonResponse
    {
        return $this->jsonResponse($code, $this->resources->makeResponse($message, $table));
    }

    /**
     * Custom table 作成の error response を生成する。
     */
    public function error(HttpResponseCode $code, string $message): JsonResponse
    {
        return $this->jsonResponse($code, ['message' => $message, 'data' => []]);
    }
}
