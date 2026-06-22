<?php

namespace App\Http\Actions\Dashboards;

use App\Application\Dashboards\UseCase\CreateWidgetUseCase;
use App\Domain\Dashboards\ValueObject\DashboardUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\Dashboards\StoreWidgetRequest;
use App\Http\Responders\Dashboards\WidgetsResponder;
use Illuminate\Http\JsonResponse;

final class StoreWidgetAction
{
    public function __construct(
        private readonly CreateWidgetUseCase $useCase,
        private readonly WidgetsResponder $responder,
    ) {}

    public function __invoke(StoreWidgetRequest $request, string $dashboardUuid): JsonResponse
    {
        return $this->responder->success(HttpResponseCode::CREATED, 'Widget created.', ($this->useCase)(new DashboardUuid($dashboardUuid), $request->inputData()));
    }
}
