<?php

namespace App\Http\Actions\Dashboards;

use App\Application\Dashboards\UseCase\ComputeDashboardUseCase;
use App\Domain\Dashboards\ValueObject\DashboardUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\Dashboards\DashboardDataRequest;
use App\Http\Responders\Dashboards\DashboardDataResponder;
use Illuminate\Http\JsonResponse;

final class ShowDashboardDataAction
{
    public function __construct(
        private readonly ComputeDashboardUseCase $useCase,
        private readonly DashboardDataResponder $responder,
    ) {}

    public function __invoke(DashboardDataRequest $request, string $dashboardUuid): JsonResponse
    {
        return $this->responder->success(HttpResponseCode::OK, 'Dashboard data computed.', ($this->useCase)(new DashboardUuid($dashboardUuid)));
    }
}
