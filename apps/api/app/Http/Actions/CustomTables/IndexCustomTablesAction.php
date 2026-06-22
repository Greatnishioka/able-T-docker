<?php

namespace App\Http\Actions\CustomTables;

use App\Application\CustomTables\UseCase\ListCustomTablesUseCase;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\CustomTables\IndexCustomTablesRequest;
use App\Http\Responders\CustomTables\IndexCustomTablesResponder;
use Illuminate\Http\JsonResponse;

final class IndexCustomTablesAction
{
    public function __construct(
        private readonly ListCustomTablesUseCase $useCase,
        private readonly IndexCustomTablesResponder $responder,
    ) {}

    public function __invoke(IndexCustomTablesRequest $request): JsonResponse
    {
        return $this->responder->success(HttpResponseCode::OK, 'Custom tables retrieved.', ($this->useCase)());
    }
}
