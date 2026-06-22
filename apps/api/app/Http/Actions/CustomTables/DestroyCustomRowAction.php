<?php

namespace App\Http\Actions\CustomTables;

use App\Application\CustomTables\UseCase\DeleteCustomRowUseCase;
use App\Domain\CustomTables\ValueObject\CustomRowUuid;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\CustomTables\DestroyCustomRowRequest;
use App\Http\Responders\CustomTables\DestroyCustomRowResponder;
use Illuminate\Http\JsonResponse;

final class DestroyCustomRowAction
{
    public function __construct(
        private readonly DeleteCustomRowUseCase $useCase,
        private readonly DestroyCustomRowResponder $responder,
    ) {}

    public function __invoke(DestroyCustomRowRequest $request, string $tableUuid, string $rowUuid): JsonResponse
    {
        ($this->useCase)(new CustomTableUuid($tableUuid), new CustomRowUuid($rowUuid));

        return $this->responder->success(HttpResponseCode::NO_CONTENT, 'Custom row deleted.');
    }
}
