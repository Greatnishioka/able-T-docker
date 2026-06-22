<?php

namespace App\Http\Responders\CustomTables;

use App\Domain\CustomTables\Entity\CustomTableOverviewEntity;
use App\Http\Enums\HttpResponseCode;
use App\Http\Resources\CustomTables\IndexCustomTablesResources;
use App\Http\Responders\BaseResponder;
use Illuminate\Http\JsonResponse;

final class IndexCustomTablesResponder extends BaseResponder
{
    /**
     * Custom tables 一覧 response の生成に使用する resource を注入する。
     */
    public function __construct(private readonly IndexCustomTablesResources $resources) {}

    /**
     * Custom tables 一覧の success response を生成する。
     *
     * @param  list<CustomTableOverviewEntity>  $tables
     */
    public function success(HttpResponseCode $code, string $message, array $tables): JsonResponse
    {
        return $this->jsonResponse($code, $this->resources->makeResponse($message, $tables));
    }

    /**
     * Custom tables 一覧取得の error response を生成する。
     */
    public function error(HttpResponseCode $code, string $message): JsonResponse
    {
        return $this->jsonResponse($code, ['message' => $message, 'data' => []]);
    }
}
