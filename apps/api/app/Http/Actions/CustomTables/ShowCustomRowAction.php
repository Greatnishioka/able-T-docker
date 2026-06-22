<?php

namespace App\Http\Actions\CustomTables;

use App\Application\CustomTables\UseCase\GetCustomRowUseCase;
use App\Domain\CustomTables\ValueObject\CustomRowUuid;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\CustomTables\ShowCustomRowRequest;
use App\Http\Responders\CustomTables\ShowCustomRowResponder;
use Illuminate\Http\JsonResponse;

final class ShowCustomRowAction
{
    public function __construct(
        private readonly GetCustomRowUseCase $useCase,
        private readonly ShowCustomRowResponder $responder,
    ) {}

    public function __invoke(ShowCustomRowRequest $request, string $tableUuid, string $rowUuid): JsonResponse
    {
        return $this->responder->success(HttpResponseCode::OK, 'Custom row retrieved.', ($this->useCase)(new CustomTableUuid($tableUuid), new CustomRowUuid($rowUuid)));
    }
}
