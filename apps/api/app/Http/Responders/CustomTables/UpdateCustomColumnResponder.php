<?php

namespace App\Http\Responders\CustomTables;

use App\Domain\CustomTables\Entity\CustomColumnEntity;
use App\Http\Enums\HttpResponseCode;
use App\Http\Resources\CustomTables\UpdateCustomColumnResources;
use App\Http\Responders\BaseResponder;
use Illuminate\Http\JsonResponse;

final class UpdateCustomColumnResponder extends BaseResponder
{
    /**
     * Custom column 更新 response の生成に使用する resource を注入する。
     */
    public function __construct(private readonly UpdateCustomColumnResources $resources) {}

    /**
     * Custom column 更新の success response を生成する。
     */
    public function success(HttpResponseCode $code, string $message, CustomColumnEntity $column): JsonResponse
    {
        return $this->jsonResponse($code, $this->resources->makeResponse($message, $column));
    }

    /**
     * Custom column 更新の error response を生成する。
     */
    public function error(HttpResponseCode $code, string $message): JsonResponse
    {
        return $this->jsonResponse($code, ['message' => $message, 'data' => []]);
    }
}
