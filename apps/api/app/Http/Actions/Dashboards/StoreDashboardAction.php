<?php

namespace App\Http\Actions\Dashboards;

use App\Application\Dashboards\UseCase\CreateDashboardUseCase;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\Dashboards\StoreDashboardRequest;
use App\Http\Responders\Dashboards\DashboardResponder;
use Illuminate\Http\JsonResponse;

final class StoreDashboardAction
{
    public function __construct(
        private readonly CreateDashboardUseCase $useCase,
        private readonly DashboardResponder $responder,
    ) {}

    public function __invoke(StoreDashboardRequest $request): JsonResponse
    {
        return $this->responder->success(HttpResponseCode::CREATED, 'Dashboard created.', ($this->useCase)($request->inputData()));
    }
}
