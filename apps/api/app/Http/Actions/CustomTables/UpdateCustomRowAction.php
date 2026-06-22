<?php

namespace App\Http\Actions\CustomTables;

use App\Application\CustomTables\UseCase\UpdateCustomRowUseCase;
use App\Domain\CustomTables\ValueObject\CustomRowUuid;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\CustomTables\UpdateCustomRowRequest;
use App\Http\Responders\CustomTables\UpdateCustomRowResponder;
use Illuminate\Http\JsonResponse;

final class UpdateCustomRowAction
{
    public function __construct(
        private readonly UpdateCustomRowUseCase $useCase,
        private readonly UpdateCustomRowResponder $responder,
    ) {}

    public function __invoke(UpdateCustomRowRequest $request, string $tableUuid, string $rowUuid): JsonResponse
    {
        return $this->responder->success(
            HttpResponseCode::OK,
            'Custom row updated.',
            ($this->useCase)(
                new CustomTableUuid($tableUuid),
                new CustomRowUuid($rowUuid),
                $request->inputData()
            )
        );
    }
}
