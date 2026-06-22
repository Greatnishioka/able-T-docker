<?php

namespace App\Http\Responders\CustomTables;

use App\Domain\CustomTables\Entity\CustomColumnEntity;
use App\Http\Enums\HttpResponseCode;
use App\Http\Resources\CustomTables\IndexCustomColumnsResources;
use App\Http\Responders\BaseResponder;
use Illuminate\Http\JsonResponse;

final class IndexCustomColumnsResponder extends BaseResponder
{
    /**
     * Custom columns 一覧 response の生成に使用する resource を注入する。
     */
    public function __construct(private readonly IndexCustomColumnsResources $resources) {}

    /**
     * Custom columns 一覧の success response を生成する。
     *
     * @param  list<CustomColumnEntity>  $columns
     */
    public function success(HttpResponseCode $code, string $message, array $columns): JsonResponse
    {
        return $this->jsonResponse($code, $this->resources->makeResponse($message, $columns));
    }

    /**
     * Custom columns 一覧取得の error response を生成する。
     */
    public function error(HttpResponseCode $code, string $message): JsonResponse
    {
        return $this->jsonResponse($code, ['message' => $message, 'data' => []]);
    }
}
