<?php

namespace App\Http\Actions\Dashboards;

use App\Application\Dashboards\UseCase\ListDashboardsUseCase;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\Dashboards\IndexDashboardsRequest;
use App\Http\Responders\Dashboards\DashboardResponder;
use Illuminate\Http\JsonResponse;

final class IndexDashboardsAction
{
    public function __construct(
        private readonly ListDashboardsUseCase $useCase,
        private readonly DashboardResponder $responder,
    ) {}

    public function __invoke(IndexDashboardsRequest $request): JsonResponse
    {
        return $this->responder->list(HttpResponseCode::OK, 'Dashboards retrieved.', ($this->useCase)());
    }
}
