<?php

namespace App\Http\Actions\Dashboards;

use App\Application\Dashboards\UseCase\DeleteDashboardUseCase;
use App\Domain\Dashboards\ValueObject\DashboardUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\Dashboards\DestroyDashboardRequest;
use App\Http\Responders\Dashboards\DashboardResponder;
use Illuminate\Http\JsonResponse;

final class DestroyDashboardAction
{
    public function __construct(
        private readonly DeleteDashboardUseCase $useCase,
        private readonly DashboardResponder $responder,
    ) {}

    public function __invoke(DestroyDashboardRequest $request, string $dashboardUuid): JsonResponse
    {
        ($this->useCase)(new DashboardUuid($dashboardUuid));

        return $this->responder->empty(HttpResponseCode::NO_CONTENT, 'Dashboard deleted.');
    }
}
