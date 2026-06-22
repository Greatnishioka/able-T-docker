<?php

namespace App\Http\Responders\CustomTables;

use App\Domain\CustomTables\Entity\CustomRowEntity;
use App\Http\Enums\HttpResponseCode;
use App\Http\Resources\CustomTables\IndexCustomRowsResources;
use App\Http\Responders\BaseResponder;
use Illuminate\Http\JsonResponse;

final class IndexCustomRowsResponder extends BaseResponder
{
    /**
     * Custom rows 一覧 response の生成に使用する resource を注入する。
     */
    public function __construct(private readonly IndexCustomRowsResources $resources) {}

    /**
     * Custom rows 一覧の success response を生成する。
     *
     * @param  list<CustomRowEntity>  $rows
     */
    public function success(HttpResponseCode $code, string $message, array $rows): JsonResponse
    {
        return $this->jsonResponse($code, $this->resources->makeResponse($message, $rows));
    }

    /**
     * Custom rows 一覧取得の error response を生成する。
     */
    public function error(HttpResponseCode $code, string $message): JsonResponse
    {
        return $this->jsonResponse($code, ['message' => $message, 'data' => []]);
    }
}
