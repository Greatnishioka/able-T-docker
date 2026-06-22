<?php

namespace App\Http\Actions\CustomTables;

use App\Application\CustomTables\UseCase\GetCustomColumnUseCase;
use App\Domain\CustomTables\ValueObject\CustomColumnUuid;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\CustomTables\ShowCustomColumnRequest;
use App\Http\Responders\CustomTables\ShowCustomColumnResponder;
use Illuminate\Http\JsonResponse;

final class ShowCustomColumnAction
{
    public function __construct(
        private readonly GetCustomColumnUseCase $useCase,
        private readonly ShowCustomColumnResponder $responder,
    ) {}

    public function __invoke(ShowCustomColumnRequest $request, string $tableUuid, string $columnUuid): JsonResponse
    {
        return $this->responder->success(HttpResponseCode::OK, 'Custom column retrieved.', ($this->useCase)(new CustomTableUuid($tableUuid), new CustomColumnUuid($columnUuid)));
    }
}
