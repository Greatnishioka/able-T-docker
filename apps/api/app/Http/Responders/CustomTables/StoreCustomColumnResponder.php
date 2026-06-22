<?php

namespace App\Http\Responders\CustomTables;

use App\Domain\CustomTables\Entity\CustomColumnEntity;
use App\Http\Enums\HttpResponseCode;
use App\Http\Resources\CustomTables\StoreCustomColumnResources;
use App\Http\Responders\BaseResponder;
use Illuminate\Http\JsonResponse;

final class StoreCustomColumnResponder extends BaseResponder
{
    /**
     * Custom column 作成 response の生成に使用する resource を注入する。
     */
    public function __construct(private readonly StoreCustomColumnResources $resources) {}

    /**
     * Custom column 作成の success response を生成する。
     */
    public function success(HttpResponseCode $code, string $message, CustomColumnEntity $column): JsonResponse
    {
        return $this->jsonResponse($code, $this->resources->makeResponse($message, $column));
    }

    /**
     * Custom column 作成の error response を生成する。
     */
    public function error(HttpResponseCode $code, string $message): JsonResponse
    {
        return $this->jsonResponse($code, ['message' => $message, 'data' => []]);
    }
}
