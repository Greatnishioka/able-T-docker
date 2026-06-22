<?php

namespace App\Http\Actions\CustomTables;

use App\Application\CustomTables\UseCase\ListCustomColumnsUseCase;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\CustomTables\IndexCustomColumnsRequest;
use App\Http\Responders\CustomTables\IndexCustomColumnsResponder;
use Illuminate\Http\JsonResponse;

final class IndexCustomColumnsAction
{
    public function __construct(
        private readonly ListCustomColumnsUseCase $useCase,
        private readonly IndexCustomColumnsResponder $responder,
    ) {}

    public function __invoke(IndexCustomColumnsRequest $request, string $tableUuid): JsonResponse
    {
        return $this->responder->success(HttpResponseCode::OK, 'Custom columns retrieved.', ($this->useCase)(new CustomTableUuid($tableUuid)));
    }
}
