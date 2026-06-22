<?php

namespace App\Http\Actions\Dashboards;

use App\Application\Dashboards\UseCase\ComputePublicDashboardUseCase;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\Dashboards\PublicDashboardRequest;
use App\Http\Responders\Dashboards\DashboardDataResponder;
use Illuminate\Http\JsonResponse;

final class PublicDashboardDataAction
{
    public function __construct(
        private readonly ComputePublicDashboardUseCase $useCase,
        private readonly DashboardDataResponder $responder,
    ) {}

    public function __invoke(PublicDashboardRequest $request): JsonResponse
    {
        return $this->responder->success(HttpResponseCode::OK, 'Dashboard data computed.', ($this->useCase)($request->shareToken()));
    }
}
