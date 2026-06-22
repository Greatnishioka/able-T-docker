<?php

namespace App\Http\Actions\CustomTables;

use App\Application\CustomTables\Dto\SearchCustomRowsInputDto;
use App\Application\CustomTables\UseCase\SearchCustomRowsUseCase;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\CustomTables\SearchCustomRowsRequest;
use App\Http\Responders\CustomTables\SearchCustomRowsResponder;
use Illuminate\Http\JsonResponse;

final class SearchCustomRowsAction
{
    /**
     * row search action の依存を注入する。
     */
    public function __construct(
        private readonly SearchCustomRowsUseCase $useCase,
        private readonly SearchCustomRowsResponder $responder,
    ) {}

    /**
     * row search request を UseCase に渡し、検索結果 response を返す。
     */
    public function __invoke(SearchCustomRowsRequest $request, string $tableUuid): JsonResponse
    {
        return $this->responder->success(HttpResponseCode::OK, 'Custom rows searched.', ($this->useCase)(
            new CustomTableUuid($tableUuid),
            SearchCustomRowsInputDto::fromValidated($request->validated()),
        ));
    }
}
