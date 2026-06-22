<?php

namespace App\Http\Actions\CustomTables;

use App\Application\CustomTables\UseCase\CreateCustomTableUseCase;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\CustomTables\StoreCustomTableRequest;
use App\Http\Responders\CustomTables\StoreCustomTableResponder;
use Illuminate\Http\JsonResponse;

final class StoreCustomTableAction
{
    public function __construct(
        private readonly CreateCustomTableUseCase $useCase,
        private readonly StoreCustomTableResponder $responder,
    ) {}

    public function __invoke(StoreCustomTableRequest $request): JsonResponse
    {
        return $this->responder->success(HttpResponseCode::CREATED, 'Custom table created.', ($this->useCase)($request->inputData()));
    }
}
