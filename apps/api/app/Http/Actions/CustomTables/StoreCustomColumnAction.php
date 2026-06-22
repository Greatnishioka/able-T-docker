<?php

namespace App\Http\Actions\CustomTables;

use App\Application\CustomTables\UseCase\CreateCustomColumnUseCase;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\CustomTables\StoreCustomColumnRequest;
use App\Http\Responders\CustomTables\StoreCustomColumnResponder;
use Illuminate\Http\JsonResponse;

final class StoreCustomColumnAction
{
    public function __construct(
        private readonly CreateCustomColumnUseCase $useCase,
        private readonly StoreCustomColumnResponder $responder,
    ) {}

    public function __invoke(StoreCustomColumnRequest $request, string $tableUuid): JsonResponse
    {
        return $this->responder->success(HttpResponseCode::CREATED, 'Custom column created.', ($this->useCase)(new CustomTableUuid($tableUuid), $request->inputData()));
    }
}
