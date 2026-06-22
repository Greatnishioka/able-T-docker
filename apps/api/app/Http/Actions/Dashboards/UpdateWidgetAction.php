<?php

namespace App\Http\Actions\Dashboards;

use App\Application\Dashboards\UseCase\UpdateWidgetUseCase;
use App\Domain\Dashboards\ValueObject\DashboardUuid;
use App\Domain\Dashboards\ValueObject\WidgetUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\Dashboards\UpdateWidgetRequest;
use App\Http\Responders\Dashboards\WidgetsResponder;
use Illuminate\Http\JsonResponse;

final class UpdateWidgetAction
{
    public function __construct(
        private readonly UpdateWidgetUseCase $useCase,
        private readonly WidgetsResponder $responder,
    ) {}

    public function __invoke(UpdateWidgetRequest $request, string $dashboardUuid, string $widgetUuid): JsonResponse
    {
        return $this->responder->success(HttpResponseCode::OK, 'Widget updated.', ($this->useCase)(new DashboardUuid($dashboardUuid), new WidgetUuid($widgetUuid), $request->inputData()));
    }
}
