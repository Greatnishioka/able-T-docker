<?php

namespace App\Http\Actions\Dashboards;

use App\Application\Dashboards\UseCase\ListWidgetsUseCase;
use App\Domain\Dashboards\ValueObject\DashboardUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\Dashboards\IndexWidgetsRequest;
use App\Http\Responders\Dashboards\WidgetsResponder;
use Illuminate\Http\JsonResponse;

final class IndexWidgetsAction
{
    public function __construct(
        private readonly ListWidgetsUseCase $useCase,
        private readonly WidgetsResponder $responder,
    ) {}

    public function __invoke(IndexWidgetsRequest $request, string $dashboardUuid): JsonResponse
    {
        return $this->responder->list(HttpResponseCode::OK, 'Widgets retrieved.', ($this->useCase)(new DashboardUuid($dashboardUuid)));
    }
}
