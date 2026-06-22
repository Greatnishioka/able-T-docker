<?php

namespace App\Infrastructure\CustomTables;

use App\Domain\CustomTables\ValueObject\CustomColumnId;
use App\Domain\CustomTables\ValueObject\CustomColumnOptionId;
use App\Domain\CustomTables\ValueObject\SearchCondition\BooleanIsFalseCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\BooleanIsTrueCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\CompiledCustomRowsSort;
use App\Domain\CustomTables\ValueObject\SearchCondition\CustomRowSearchCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\DateAfterCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\DateBeforeCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\DateBetweenCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\DateEqualsCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\IsEmptyCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\IsNotEmptyCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\NumberBetweenCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\NumberEqualsCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\NumberGreaterThanCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\NumberGreaterThanOrEqualCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\NumberLessThanCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\NumberLessThanOrEqualCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\SelectEqualsCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\SelectInCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\TextContainsCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\TextEqualsCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\TextStartsWithCondition;
use App\Models\CustomRow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\JoinClause;
use LogicException;

final class EloquentCustomRowSearchQueryApplier
{
    /**
     * typed condition を query に適用する。
     *
     * @param  Builder<CustomRow>  $query
     */
    public function applyCondition(Builder $query, CustomRowSearchCondition $condition): void
    {
        match (true) {
            $condition instanceof TextEqualsCondition => $this->whereValue($query, 'textValues', $condition->columnId, static function (Builder $valueQuery) use ($condition): void {
                $valueQuery->where('value', $condition->value->value);
            }),
            $condition instanceof TextContainsCondition => $this->whereValue($query, 'textValues', $condition->columnId, function (Builder $valueQuery) use ($condition): void {
                $valueQuery->where('value', 'like', '%'.$this->escapedLikeValue($condition->value->value).'%');
            }),
            $condition instanceof TextStartsWithCondition => $this->whereValue($query, 'textValues', $condition->columnId, function (Builder $valueQuery) use ($condition): void {
                $valueQuery->where('value', 'like', $this->escapedLikeValue($condition->value->value).'%');
            }),
            $condition instanceof NumberEqualsCondition => $this->whereNumber($query, $condition->columnId, '=', $condition->value->value),
            $condition instanceof NumberGreaterThanCondition => $this->whereNumber($query, $condition->columnId, '>', $condition->value->value),
            $condition instanceof NumberGreaterThanOrEqualCondition => $this->whereNumber($query, $condition->columnId, '>=', $condition->value->value),
            $condition instanceof NumberLessThanCondition => $this->whereNumber($query, $condition->columnId, '<', $condition->value->value),
            $condition instanceof NumberLessThanOrEqualCondition => $this->whereNumber($query, $condition->columnId, '<=', $condition->value->value),
            $condition instanceof NumberBetweenCondition => $this->whereNumberBetween($query, $condition->columnId, $condition->value->from, $condition->value->to),
            $condition instanceof BooleanIsTrueCondition => $this->whereValue($query, 'booleanValues', $condition->columnId, static function (Builder $valueQuery): void {
                $valueQuery->where('value', true);
            }),
            $condition instanceof BooleanIsFalseCondition => $this->whereValue($query, 'booleanValues', $condition->columnId, static function (Builder $valueQuery): void {
                $valueQuery->where('value', false);
            }),
            $condition instanceof DateEqualsCondition => $this->whereValue($query, 'dateValues', $condition->columnId, static function (Builder $valueQuery) use ($condition): void {
                $valueQuery->where('value', $condition->value->value);
            }),
            $condition instanceof DateBeforeCondition => $this->whereValue($query, 'dateValues', $condition->columnId, static function (Builder $valueQuery) use ($condition): void {
                $valueQuery->where('value', '<', $condition->value->value);
            }),
            $condition instanceof DateAfterCondition => $this->whereValue($query, 'dateValues', $condition->columnId, static function (Builder $valueQuery) use ($condition): void {
                $valueQuery->where('value', '>', $condition->value->value);
            }),
            $condition instanceof DateBetweenCondition => $this->whereValue($query, 'dateValues', $condition->columnId, static function (Builder $valueQuery) use ($condition): void {
                $valueQuery->whereBetween('value', [$condition->value->from, $condition->value->to]);
            }),
            $condition instanceof SelectEqualsCondition => $this->whereValue($query, 'selectValues', $condition->columnId, static function (Builder $valueQuery) use ($condition): void {
                $valueQuery->where('selected_option_id', $condition->optionId->getValue());
            }),
            $condition instanceof SelectInCondition => $this->whereValue($query, 'selectValues', $condition->columnId, static function (Builder $valueQuery) use ($condition): void {
                $valueQuery->whereIn('selected_option_id', array_map(static fn (CustomColumnOptionId $optionId): int => $optionId->getValue(), $condition->optionIds));
            }),
            $condition instanceof IsEmptyCondition => $this->whereEmpty($query, $condition),
            $condition instanceof IsNotEmptyCondition => $this->whereNotEmpty($query, $condition),
            default => throw new LogicException('Unsupported search condition.'),
        };
    }

    /**
     * column 指定 sort を query に適用する。
     *
     * @param  Builder<CustomRow>  $query
     */
    public function applySort(Builder $query, CompiledCustomRowsSort $sort): void
    {
        $type = $sort->columnType->getValue();
        $table = $this->valueTableForType($type);
        $sortColumn = $type === 'select' ? 'selected_option_id' : 'value';

        $query->leftJoin($table.' as sort_values', static function (JoinClause $join) use ($sort): void {
            $join->on('sort_values.row_id', '=', 'custom_rows.id')
                ->where('sort_values.column_id', '=', $sort->columnId->getValue());
        });
        $query->orderByRaw('case when sort_values.id is null then '.($sort->empty->getValue() === 'first' ? '0' : '1').' else '.($sort->empty->getValue() === 'first' ? '1' : '0').' end');
        if ($type === 'number') {
            $query->orderByRaw('cast(sort_values.value as real) '.($sort->direction->getValue() === 'desc' ? 'desc' : 'asc'));
        } else {
            $query->orderBy('sort_values.'.$sortColumn, $sort->direction->getValue() === 'desc' ? 'desc' : 'asc');
        }
        $query->orderBy('custom_rows.id');
    }

    /**
     * value relation に対する exists 条件を追加する。
     *
     * @param  Builder<CustomRow>  $query
     * @param  callable(Builder<Model>): void  $callback
     */
    private function whereValue(Builder $query, string $relation, CustomColumnId $columnId, callable $callback): void
    {
        $query->whereHas($relation, static function (Builder $valueQuery) use ($columnId, $callback): void {
            $valueQuery->where('column_id', $columnId->getValue());
            $callback($valueQuery);
        });
    }

    /**
     * number value の比較条件を追加する。
     *
     * @param  Builder<CustomRow>  $query
     */
    private function whereNumber(Builder $query, CustomColumnId $columnId, string $operator, float $value): void
    {
        $this->whereValue($query, 'numberValues', $columnId, static function (Builder $valueQuery) use ($operator, $value): void {
            $valueQuery->whereRaw('cast(value as real) '.$operator.' ?', [$value]);
        });
    }

    /**
     * number value の between 条件を追加する。
     *
     * @param  Builder<CustomRow>  $query
     */
    private function whereNumberBetween(Builder $query, CustomColumnId $columnId, float $from, float $to): void
    {
        $this->whereValue($query, 'numberValues', $columnId, static function (Builder $valueQuery) use ($from, $to): void {
            $valueQuery->whereRaw('cast(value as real) between ? and ?', [$from, $to]);
        });
    }

    /**
     * 空セル条件を追加する。
     *
     * @param  Builder<CustomRow>  $query
     */
    private function whereEmpty(Builder $query, IsEmptyCondition $condition): void
    {
        $relation = $this->valueRelationForType($condition->columnType->getValue());
        $query->whereDoesntHave($relation, static fn (Builder $valueQuery) => $valueQuery->where('column_id', $condition->columnId->getValue()));
    }

    /**
     * 非空セル条件を追加する。
     *
     * @param  Builder<CustomRow>  $query
     */
    private function whereNotEmpty(Builder $query, IsNotEmptyCondition $condition): void
    {
        $relation = $this->valueRelationForType($condition->columnType->getValue());
        $this->whereValue($query, $relation, $condition->columnId, static function (): void {});
    }

    /**
     * LIKE 検索用に wildcard を escape する。
     */
    private function escapedLikeValue(string $value): string
    {
        return addcslashes($value, '\\%_');
    }

    /**
     * column type に対応する Eloquent relation 名を返す。
     */
    private function valueRelationForType(string $type): string
    {
        return match ($type) {
            'text' => 'textValues',
            'number' => 'numberValues',
            'boolean' => 'booleanValues',
            'date' => 'dateValues',
            'select' => 'selectValues',
            default => throw new LogicException('Unsupported column type for value relation.'),
        };
    }

    /**
     * column type に対応する value table 名を返す。
     */
    private function valueTableForType(string $type): string
    {
        return match ($type) {
            'text' => 'custom_text_values',
            'number' => 'custom_number_values',
            'boolean' => 'custom_boolean_values',
            'date' => 'custom_date_values',
            'select' => 'custom_select_values',
            default => throw new LogicException('Unsupported column type for value table.'),
        };
    }
}
