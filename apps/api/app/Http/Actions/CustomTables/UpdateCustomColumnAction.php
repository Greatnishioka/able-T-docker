<?php

namespace App\Http\Actions\CustomTables;

use App\Application\CustomTables\UseCase\UpdateCustomColumnUseCase;
use App\Domain\CustomTables\ValueObject\CustomColumnUuid;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\CustomTables\UpdateCustomColumnRequest;
use App\Http\Responders\CustomTables\UpdateCustomColumnResponder;
use Illuminate\Http\JsonResponse;

final class UpdateCustomColumnAction
{
    public function __construct(
        private readonly UpdateCustomColumnUseCase $useCase,
        private readonly UpdateCustomColumnResponder $responder,
    ) {}

    public function __invoke(UpdateCustomColumnRequest $request, string $tableUuid, string $columnUuid): JsonResponse
    {
        return $this->responder->success(HttpResponseCode::OK, 'Custom column updated.', ($this->useCase)(new CustomTableUuid($tableUuid), new CustomColumnUuid($columnUuid), $request->inputData()));
    }
}
