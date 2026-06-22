<?php

namespace App\Http\Actions\Dashboards;

use App\Application\Dashboards\UseCase\UpsertDashboardMemberUseCase;
use App\Domain\Dashboards\ValueObject\DashboardUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\Dashboards\UpsertDashboardMemberRequest;
use App\Http\Responders\Dashboards\DashboardMembersResponder;
use Illuminate\Http\JsonResponse;

final class UpsertDashboardMemberAction
{
    public function __construct(
        private readonly UpsertDashboardMemberUseCase $useCase,
        private readonly DashboardMembersResponder $responder,
    ) {}

    public function __invoke(UpsertDashboardMemberRequest $request, string $dashboardUuid): JsonResponse
    {
        return $this->responder->member(HttpResponseCode::OK, 'Dashboard member saved.', ($this->useCase)(new DashboardUuid($dashboardUuid), $request->inputData()));
    }
}
