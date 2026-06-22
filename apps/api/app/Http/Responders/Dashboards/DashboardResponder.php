<?php

namespace App\Http\Responders\Dashboards;

use App\Domain\Dashboards\Entity\DashboardEntity;
use App\Domain\Dashboards\Entity\DashboardOverviewEntity;
use App\Http\Enums\HttpResponseCode;
use App\Http\Resources\Dashboards\DashboardResources;
use App\Http\Responders\BaseResponder;
use Illuminate\Http\JsonResponse;

final class DashboardResponder extends BaseResponder
{
    public function __construct(private readonly DashboardResources $resources) {}

    public function success(HttpResponseCode $code, string $message, DashboardEntity $dashboard): JsonResponse
    {
        return $this->jsonResponse($code, $this->resources->makeResponse($message, $dashboard));
    }

    /**
     * @param  list<DashboardOverviewEntity>  $dashboards
     */
    public function list(HttpResponseCode $code, string $message, array $dashboards): JsonResponse
    {
        return $this->jsonResponse($code, $this->resources->makeListResponse($message, $dashboards));
    }

    /**
     * NO_CONTENT の場合は body が空となる。
     */
    public function empty(HttpResponseCode $code, string $message): JsonResponse
    {
        return $this->jsonResponse($code, $this->resources->makeEmptyResponse($message));
    }

    public function error(HttpResponseCode $code, string $message): JsonResponse
    {
        return $this->jsonResponse($code, ['message' => $message, 'data' => []]);
    }
}
