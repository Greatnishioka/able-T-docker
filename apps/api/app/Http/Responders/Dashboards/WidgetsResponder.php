<?php

namespace App\Http\Responders\Dashboards;

use App\Domain\Dashboards\Entity\WidgetEntity;
use App\Http\Enums\HttpResponseCode;
use App\Http\Resources\Dashboards\WidgetResources;
use App\Http\Responders\BaseResponder;
use Illuminate\Http\JsonResponse;

final class WidgetsResponder extends BaseResponder
{
    public function __construct(private readonly WidgetResources $resources) {}

    public function success(HttpResponseCode $code, string $message, WidgetEntity $widget): JsonResponse
    {
        return $this->jsonResponse($code, $this->resources->makeResponse($message, $widget));
    }

    /**
     * @param  list<WidgetEntity>  $widgets
     */
    public function list(HttpResponseCode $code, string $message, array $widgets): JsonResponse
    {
        return $this->jsonResponse($code, $this->resources->makeListResponse($message, $widgets));
    }

    public function empty(HttpResponseCode $code, string $message): JsonResponse
    {
        return $this->jsonResponse($code, $this->resources->makeEmptyResponse($message));
    }

    public function error(HttpResponseCode $code, string $message): JsonResponse
    {
        return $this->jsonResponse($code, ['message' => $message, 'data' => []]);
    }
}
