<?php

namespace App\Http\Responders\CustomTables;

use App\Domain\CustomTables\Entity\CustomColumnTypeEntity;
use App\Http\Enums\HttpResponseCode;
use App\Http\Resources\CustomTables\IndexCustomColumnTypesResources;
use App\Http\Responders\BaseResponder;
use Illuminate\Http\JsonResponse;

final class IndexCustomColumnTypesResponder extends BaseResponder
{
    /**
     * Custom column types 一覧 response の生成に使用する resource を注入する。
     */
    public function __construct(private readonly IndexCustomColumnTypesResources $resources) {}

    /**
     * Custom column types 一覧の success response を生成する。
     *
     * @param  list<CustomColumnTypeEntity>  $types
     */
    public function success(HttpResponseCode $code, string $message, array $types): JsonResponse
    {
        return $this->jsonResponse($code, $this->resources->makeResponse($message, $types));
    }

    /**
     * Custom column types 一覧取得の error response を生成する。
     */
    public function error(HttpResponseCode $code, string $message): JsonResponse
    {
        return $this->jsonResponse($code, ['message' => $message, 'data' => []]);
    }
}
