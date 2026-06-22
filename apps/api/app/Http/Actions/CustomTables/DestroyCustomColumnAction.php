<?php

namespace App\Http\Actions\CustomTables;

use App\Application\CustomTables\UseCase\DeleteCustomColumnUseCase;
use App\Domain\CustomTables\ValueObject\CustomColumnUuid;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\CustomTables\DestroyCustomColumnRequest;
use App\Http\Responders\CustomTables\DestroyCustomColumnResponder;
use Illuminate\Http\JsonResponse;

final class DestroyCustomColumnAction
{
    public function __construct(
        private readonly DeleteCustomColumnUseCase $useCase,
        private readonly DestroyCustomColumnResponder $responder,
    ) {}

    public function __invoke(DestroyCustomColumnRequest $request, string $tableUuid, string $columnUuid): JsonResponse
    {
        ($this->useCase)(new CustomTableUuid($tableUuid), new CustomColumnUuid($columnUuid));

        return $this->responder->success(HttpResponseCode::NO_CONTENT, 'Custom column deleted.');
    }
}
