<?php

namespace App\Http\Actions\CustomTables;

use App\Application\CustomTables\UseCase\ListCustomRowsUseCase;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\CustomTables\IndexCustomRowsRequest;
use App\Http\Responders\CustomTables\IndexCustomRowsResponder;
use Illuminate\Http\JsonResponse;

final class IndexCustomRowsAction
{
    public function __construct(
        private readonly ListCustomRowsUseCase $useCase,
        private readonly IndexCustomRowsResponder $responder,
    ) {}

    public function __invoke(IndexCustomRowsRequest $request, string $tableUuid): JsonResponse
    {
        return $this->responder->success(HttpResponseCode::OK, 'Custom rows retrieved.', ($this->useCase)(new CustomTableUuid($tableUuid)));
    }
}
