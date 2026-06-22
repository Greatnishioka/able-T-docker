<?php

namespace App\Http\Actions\CustomTables;

use App\Application\CustomTables\UseCase\ListCustomColumnTypesUseCase;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\CustomTables\IndexCustomColumnTypesRequest;
use App\Http\Responders\CustomTables\IndexCustomColumnTypesResponder;
use Illuminate\Http\JsonResponse;

final class IndexCustomColumnTypesAction
{
    public function __construct(
        private readonly ListCustomColumnTypesUseCase $useCase,
        private readonly IndexCustomColumnTypesResponder $responder,
    ) {}

    public function __invoke(IndexCustomColumnTypesRequest $request): JsonResponse
    {
        return $this->responder->success(HttpResponseCode::OK, 'Custom column types retrieved.', ($this->useCase)());
    }
}
