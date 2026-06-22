<?php

namespace App\Http\Actions\CustomTables;

use App\Application\CustomTables\UseCase\GetCustomTableUseCase;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\CustomTables\ShowCustomTableRequest;
use App\Http\Responders\CustomTables\ShowCustomTableResponder;
use Illuminate\Http\JsonResponse;

final class ShowCustomTableAction
{
    public function __construct(
        private readonly GetCustomTableUseCase $useCase,
        private readonly ShowCustomTableResponder $responder,
    ) {}

    public function __invoke(ShowCustomTableRequest $request, string $tableUuid): JsonResponse
    {
        return $this->responder->success(HttpResponseCode::OK, 'Custom table retrieved.', ($this->useCase)(new CustomTableUuid($tableUuid)));
    }
}
