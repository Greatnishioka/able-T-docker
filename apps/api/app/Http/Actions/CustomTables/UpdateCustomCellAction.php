<?php

namespace App\Http\Actions\CustomTables;

use App\Application\CustomTables\UseCase\UpdateCustomCellUseCase;
use App\Domain\CustomTables\ValueObject\CustomColumnUuid;
use App\Domain\CustomTables\ValueObject\CustomRowUuid;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\CustomTables\UpdateCustomCellRequest;
use App\Http\Responders\CustomTables\UpdateCustomCellResponder;
use Illuminate\Http\JsonResponse;

final class UpdateCustomCellAction
{
    public function __construct(
        private readonly UpdateCustomCellUseCase $useCase,
        private readonly UpdateCustomCellResponder $responder,
    ) {}

    public function __invoke(
        UpdateCustomCellRequest $request,
        string $tableUuid,
        string $rowUuid,
        string $columnUuid,
    ): JsonResponse {
        ($this->useCase)(
            new CustomTableUuid($tableUuid),
            new CustomRowUuid($rowUuid),
            new CustomColumnUuid($columnUuid),
            $request->inputData(),
        );

        return $this->responder->success(HttpResponseCode::NO_CONTENT, 'Custom cell updated.');
    }
}
