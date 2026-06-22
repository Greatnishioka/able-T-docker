<?php

namespace App\Infrastructure\CustomTables;

use App\Application\CustomTables\Dto\SearchCustomRowFilterInputDto;
use App\Application\CustomTables\Dto\SearchCustomRowsSortInputDto;
use App\Application\CustomTables\Service\CustomRowSearchFilterCompiler;
use App\Domain\CustomTables\Exception\CustomTableValidationException;
use App\Domain\CustomTables\ValueObject\ColumnTypeCode;
use App\Domain\CustomTables\ValueObject\CustomColumnId;
use App\Domain\CustomTables\ValueObject\CustomColumnOptionId;
use App\Domain\CustomTables\ValueObject\CustomColumnOptionUuid;
use App\Domain\CustomTables\ValueObject\CustomColumnUuid;
use App\Domain\CustomTables\ValueObject\SearchCondition\CompiledCustomRowsSort;
use App\Domain\CustomTables\ValueObject\SearchCondition\CustomRowSearchCondition;
use App\Models\CustomColumn;
use App\Models\CustomColumnOption;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/**
 * Eloquent CustomColumn collection を入力として Application 層の filter compiler を呼ぶ thin adapter。
 * raw value → typed VO 変換は Application 層の CustomRowSearchFilterCompiler が担当する。
 */
final class EloquentCustomRowSearchCompiler
{
    /**
     * compile の依存を注入する。
     */
    public function __construct(
        private readonly CustomRowSearchFilterCompiler $filterCompiler = new CustomRowSearchFilterCompiler,
    ) {}

    /**
     * filter input を typed condition に compile する。Eloquent の column metadata と option lookup を提供する。
     *
     * @param  EloquentCollection<array-key, CustomColumn>  $columnsByUuid
     */
    public function compileFilter(EloquentCollection $columnsByUuid, SearchCustomRowFilterInputDto $filter, int $index): CustomRowSearchCondition
    {
        $column = $this->searchColumn($columnsByUuid, $filter->columnUuid, "filters.$index.column_uuid");

        return $this->filterCompiler->compile(
            type: new ColumnTypeCode((string) $column->detail?->type?->code),
            columnId: new CustomColumnId($column->id),
            filter: $filter,
            index: $index,
            optionLookup: static function (CustomColumnOptionUuid $optionUuid) use ($column): ?CustomColumnOptionId {
                $option = $column->options->firstWhere('option_uuid', $optionUuid->getValue());

                return $option instanceof CustomColumnOption
                    ? new CustomColumnOptionId($option->id)
                    : null;
            },
        );
    }

    /**
     * sort input を compile 済み sort 条件に変換する。
     *
     * @param  EloquentCollection<array-key, CustomColumn>  $columnsByUuid
     */
    public function compileSort(EloquentCollection $columnsByUuid, SearchCustomRowsSortInputDto $sort): CompiledCustomRowsSort
    {
        $column = $this->searchColumn($columnsByUuid, $sort->columnUuid, 'sort.column_uuid');

        return new CompiledCustomRowsSort(
            columnId: new CustomColumnId($column->id),
            columnType: new ColumnTypeCode((string) $column->detail?->type?->code),
            direction: $sort->direction,
            empty: $sort->empty,
        );
    }

    /**
     * 検索対象 column が対象 table に所属していることを検証する。
     *
     * @param  EloquentCollection<array-key, CustomColumn>  $columnsByUuid
     */
    private function searchColumn(EloquentCollection $columnsByUuid, CustomColumnUuid $columnUuid, string $field): CustomColumn
    {
        $column = $columnsByUuid->get($columnUuid->getValue());

        if (! $column instanceof CustomColumn) {
            throw CustomTableValidationException::invalidSearchColumn($field);
        }

        return $column;
    }
}
