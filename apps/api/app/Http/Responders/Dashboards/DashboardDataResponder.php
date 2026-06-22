<?php

namespace App\Http\Responders\Dashboards;

use App\Domain\Dashboards\Entity\WidgetResultEntity;
use App\Http\Enums\HttpResponseCode;
use App\Http\Resources\Dashboards\DashboardDataResources;
use App\Http\Responders\BaseResponder;
use Illuminate\Http\JsonResponse;

final class DashboardDataResponder extends BaseResponder
{
    public function __construct(private readonly DashboardDataResources $resources) {}

    /**
     * @param  list<WidgetResultEntity>  $results
     */
    public function success(HttpResponseCode $code, string $message, array $results): JsonResponse
    {
        return $this->jsonResponse($code, $this->resources->makeResponse($message, $results));
    }

    public function error(HttpResponseCode $code, string $message): JsonResponse
    {
        return $this->jsonResponse($code, ['message' => $message, 'data' => []]);
    }
}
