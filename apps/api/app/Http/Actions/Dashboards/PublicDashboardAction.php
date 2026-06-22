<?php

namespace App\Http\Actions\Dashboards;

use App\Application\Dashboards\UseCase\GetPublicDashboardUseCase;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\Dashboards\PublicDashboardRequest;
use App\Http\Responders\Dashboards\DashboardResponder;
use Illuminate\Http\JsonResponse;

final class PublicDashboardAction
{
    public function __construct(
        private readonly GetPublicDashboardUseCase $useCase,
        private readonly DashboardResponder $responder,
    ) {}

    public function __invoke(PublicDashboardRequest $request): JsonResponse
    {
        return $this->responder->success(HttpResponseCode::OK, 'Dashboard retrieved.', ($this->useCase)($request->shareToken()));
    }
}
