<?php

namespace App\Http\Actions\CustomTables;

use App\Application\CustomTables\UseCase\DeleteCustomTableUseCase;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\CustomTables\DestroyCustomTableRequest;
use App\Http\Responders\CustomTables\DestroyCustomTableResponder;
use Illuminate\Http\JsonResponse;

final class DestroyCustomTableAction
{
    public function __construct(
        private readonly DeleteCustomTableUseCase $useCase,
        private readonly DestroyCustomTableResponder $responder,
    ) {}

    public function __invoke(DestroyCustomTableRequest $request, string $tableUuid): JsonResponse
    {
        ($this->useCase)(new CustomTableUuid($tableUuid));

        return $this->responder->success(HttpResponseCode::NO_CONTENT, 'Custom table deleted.');
    }
}
