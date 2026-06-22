<?php

namespace App\Http\Actions\CustomTables;

use App\Application\CustomTables\UseCase\CreateCustomRowUseCase;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\CustomTables\StoreCustomRowRequest;
use App\Http\Responders\CustomTables\StoreCustomRowResponder;
use Illuminate\Http\JsonResponse;

final class StoreCustomRowAction
{
    public function __construct(
        private readonly CreateCustomRowUseCase $useCase,
        private readonly StoreCustomRowResponder $responder,
    ) {}

    public function __invoke(StoreCustomRowRequest $request, string $tableUuid): JsonResponse
    {
        return $this->responder->success(HttpResponseCode::CREATED, 'Custom row created.', ($this->useCase)(new CustomTableUuid($tableUuid), $request->inputData()));
    }
}
