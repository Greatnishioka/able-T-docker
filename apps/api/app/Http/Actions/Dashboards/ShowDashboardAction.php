<?php

namespace App\Http\Actions\Dashboards;

use App\Application\Dashboards\UseCase\GetDashboardUseCase;
use App\Domain\Dashboards\ValueObject\DashboardUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\Dashboards\ShowDashboardRequest;
use App\Http\Responders\Dashboards\DashboardResponder;
use Illuminate\Http\JsonResponse;

final class ShowDashboardAction
{
    public function __construct(
        private readonly GetDashboardUseCase $useCase,
        private readonly DashboardResponder $responder,
    ) {}

    public function __invoke(ShowDashboardRequest $request, string $dashboardUuid): JsonResponse
    {
        return $this->responder->success(HttpResponseCode::OK, 'Dashboard retrieved.', ($this->useCase)(new DashboardUuid($dashboardUuid)));
    }
}
