<?php

namespace App\Http\Actions\Dashboards;

use App\Application\Dashboards\UseCase\DeleteWidgetUseCase;
use App\Domain\Dashboards\ValueObject\DashboardUuid;
use App\Domain\Dashboards\ValueObject\WidgetUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\Dashboards\DestroyWidgetRequest;
use App\Http\Responders\Dashboards\WidgetsResponder;
use Illuminate\Http\JsonResponse;

final class DestroyWidgetAction
{
    public function __construct(
        private readonly DeleteWidgetUseCase $useCase,
        private readonly WidgetsResponder $responder,
    ) {}

    public function __invoke(DestroyWidgetRequest $request, string $dashboardUuid, string $widgetUuid): JsonResponse
    {
        ($this->useCase)(new DashboardUuid($dashboardUuid), new WidgetUuid($widgetUuid));

        return $this->responder->empty(HttpResponseCode::NO_CONTENT, 'Widget deleted.');
    }
}
