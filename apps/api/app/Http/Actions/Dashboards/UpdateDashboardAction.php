<?php

namespace App\Http\Actions\Dashboards;

use App\Application\Dashboards\UseCase\UpdateDashboardUseCase;
use App\Domain\Dashboards\ValueObject\DashboardUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\Dashboards\UpdateDashboardRequest;
use App\Http\Responders\Dashboards\DashboardResponder;
use Illuminate\Http\JsonResponse;

final class UpdateDashboardAction
{
    public function __construct(
        private readonly UpdateDashboardUseCase $useCase,
        private readonly DashboardResponder $responder,
    ) {}

    public function __invoke(UpdateDashboardRequest $request, string $dashboardUuid): JsonResponse
    {
        return $this->responder->success(HttpResponseCode::OK, 'Dashboard updated.', ($this->useCase)(new DashboardUuid($dashboardUuid), $request->inputData()));
    }
}
