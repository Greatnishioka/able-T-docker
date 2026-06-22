<?php

namespace App\Http\Actions\CustomTables;

use App\Application\CustomTables\UseCase\UpdateCustomTableUseCase;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\CustomTables\UpdateCustomTableRequest;
use App\Http\Responders\CustomTables\UpdateCustomTableResponder;
use Illuminate\Http\JsonResponse;

final class UpdateCustomTableAction
{
    public function __construct(
        private readonly UpdateCustomTableUseCase $useCase,
        private readonly UpdateCustomTableResponder $responder,
    ) {}

    public function __invoke(UpdateCustomTableRequest $request, string $tableUuid): JsonResponse
    {
        return $this->responder->success(HttpResponseCode::OK, 'Custom table updated.', ($this->useCase)(new CustomTableUuid($tableUuid), $request->inputData()));
    }
}
