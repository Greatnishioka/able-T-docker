<?php

namespace App\Http\Actions\Dashboards;

use App\Application\Dashboards\UseCase\ListDashboardMembersUseCase;
use App\Domain\Dashboards\ValueObject\DashboardUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\Dashboards\IndexDashboardMembersRequest;
use App\Http\Responders\Dashboards\DashboardMembersResponder;
use Illuminate\Http\JsonResponse;

final class IndexDashboardMembersAction
{
    public function __construct(
        private readonly ListDashboardMembersUseCase $useCase,
        private readonly DashboardMembersResponder $responder,
    ) {}

    public function __invoke(IndexDashboardMembersRequest $request, string $dashboardUuid): JsonResponse
    {
        return $this->responder->list(HttpResponseCode::OK, 'Dashboard members retrieved.', ($this->useCase)(new DashboardUuid($dashboardUuid)));
    }
}
