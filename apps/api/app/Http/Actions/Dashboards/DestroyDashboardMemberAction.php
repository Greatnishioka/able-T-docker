<?php

namespace App\Http\Actions\Dashboards;

use App\Application\Dashboards\UseCase\DeleteDashboardMemberUseCase;
use App\Domain\Dashboards\ValueObject\DashboardMemberUserUuid;
use App\Domain\Dashboards\ValueObject\DashboardUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\Dashboards\DestroyDashboardMemberRequest;
use App\Http\Responders\Dashboards\DashboardMembersResponder;
use Illuminate\Http\JsonResponse;

final class DestroyDashboardMemberAction
{
    public function __construct(
        private readonly DeleteDashboardMemberUseCase $useCase,
        private readonly DashboardMembersResponder $responder,
    ) {}

    public function __invoke(DestroyDashboardMemberRequest $request, string $dashboardUuid, string $userUuid): JsonResponse
    {
        ($this->useCase)(new DashboardUuid($dashboardUuid), new DashboardMemberUserUuid($userUuid));

        return $this->responder->empty(HttpResponseCode::NO_CONTENT, 'Dashboard member removed.');
    }
}
