<?php

namespace App\Application\CustomTables\Service;

use App\Application\CustomTables\Dto\SearchCustomRowFilterInputDto;
use App\Domain\CustomTables\Exception\CustomTableValidationException;
use App\Domain\CustomTables\Service\SearchOperatorCompatibility;
use App\Domain\CustomTables\ValueObject\ColumnTypeCode;
use App\Domain\CustomTables\ValueObject\CustomColumnId;
use App\Domain\CustomTables\ValueObject\CustomColumnOptionId;
use App\Domain\CustomTables\ValueObject\CustomColumnOptionUuid;
use App\Domain\CustomTables\ValueObject\SearchCondition\BooleanIsFalseCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\BooleanIsTrueCondition;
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
use App\Domain\CustomTables\ValueObject\SearchValues\DateRangeSearchValue;
use App\Domain\CustomTables\ValueObject\SearchValues\DateSearchValue;
use App\Domain\CustomTables\ValueObject\SearchValues\NumberRangeSearchValue;
use App\Domain\CustomTables\ValueObject\SearchValues\NumberSearchValue;
use App\Domain\CustomTables\ValueObject\SearchValues\SelectOptionUuidListSearchValue;
use App\Domain\CustomTables\ValueObject\SearchValues\SelectOptionUuidSearchValue;
use App\Domain\CustomTables\ValueObject\SearchValues\TextSearchValue;
use Closure;
use InvalidArgumentException;
use LogicException;

/**
 * column の type / id と filter input から typed search condition を生成する。
 * Eloquent や DB 非依存で、Domain の operator-type 互換性と SearchValues VO 群を組み合わせる。
 */
final class CustomRowSearchFilterCompiler
{
    /**
     * search input compile の依存を注入する。
     */
    public function __construct(
        private readonly SearchOperatorCompatibility $operatorCompatibility = new SearchOperatorCompatibility,
    ) {}

    /**
     * filter input を typed search condition に compile する。
     * select operator の場合、optionLookup callback で uuid → 内部 id を解決する。
     *
     * @param  Closure(CustomColumnOptionUuid): ?CustomColumnOptionId  $optionLookup  select 専用
     *
     * @throws CustomTableValidationException
     */
    public function compile(
        ColumnTypeCode $type,
        CustomColumnId $columnId,
        SearchCustomRowFilterInputDto $filter,
        int $index,
        Closure $optionLookup,
    ): CustomRowSearchCondition {
        $operator = $filter->operator->getValue();
        $field = "filters.$index.value";

        if (! $this->operatorCompatibility->allows($type, $filter->operator)) {
            throw CustomTableValidationException::unsupportedSearchOperator("filters.$index.operator");
        }

        if (in_array($operator, ['is_empty', 'is_not_empty'], true)) {
            $this->assertRawValueIsMissing($filter, $field);

            return $operator === 'is_empty'
                ? new IsEmptyCondition($columnId, $type)
                : new IsNotEmptyCondition($columnId, $type);
        }

        return match ($type->getValue()) {
            'text' => $this->compileTextFilter($columnId, $operator, $filter, $field),
            'number' => $this->compileNumberFilter($columnId, $operator, $filter, $field),
            'boolean' => $this->compileBooleanFilter($columnId, $operator, $filter, $field),
            'date' => $this->compileDateFilter($columnId, $operator, $filter, $field),
            'select' => $this->compileSelectFilter($columnId, $operator, $filter, $field, $optionLookup),
            default => throw CustomTableValidationException::unsupportedSearchOperator("filters.$index.operator"),
        };
    }

    /**
     * raw value が未指定であることを Domain validation 例外に変換する。
     */
    private function assertRawValueIsMissing(SearchCustomRowFilterInputDto $filter, string $field): void
    {
        try {
            $filter->value->assertMissing($field);
        } catch (InvalidArgumentException) {
            throw CustomTableValidationException::searchValueNotAllowed($field);
        }
    }

    /**
     * raw value が指定済みであることを Domain validation 例外に変換する。
     */
    private function assertRawValueIsProvided(SearchCustomRowFilterInputDto $filter, string $field): void
    {
        try {
            $filter->value->assertProvided($field);
        } catch (InvalidArgumentException) {
            throw CustomTableValidationException::searchValueRequired($field);
        }
    }

    /**
     * text filter を typed condition に compile する。
     */
    private function compileTextFilter(CustomColumnId $columnId, string $operator, SearchCustomRowFilterInputDto $filter, string $field): CustomRowSearchCondition
    {
        $this->assertRawValueIsProvided($filter, $field);
        $value = new TextSearchValue($this->rawString($filter, $field));

        return match ($operator) {
            'equals' => new TextEqualsCondition($columnId, $value),
            'contains' => new TextContainsCondition($columnId, $value),
            'starts_with' => new TextStartsWithCondition($columnId, $value),
            default => throw new LogicException('Unsupported search operator.'),
        };
    }

    /**
     * number filter を typed condition に compile する。
     */
    private function compileNumberFilter(CustomColumnId $columnId, string $operator, SearchCustomRowFilterInputDto $filter, string $field): CustomRowSearchCondition
    {
        $this->assertRawValueIsProvided($filter, $field);

        if ($operator === 'between') {
            $range = $this->rawNumberRange($filter, $field);

            return new NumberBetweenCondition($columnId, $this->typedValue($field, static fn () => new NumberRangeSearchValue($range['from'], $range['to'])));
        }

        $value = new NumberSearchValue($this->rawNumber($filter, $field));

        return match ($operator) {
            'equals' => new NumberEqualsCondition($columnId, $value),
            'greater_than' => new NumberGreaterThanCondition($columnId, $value),
            'greater_than_or_equal' => new NumberGreaterThanOrEqualCondition($columnId, $value),
            'less_than' => new NumberLessThanCondition($columnId, $value),
            'less_than_or_equal' => new NumberLessThanOrEqualCondition($columnId, $value),
            default => throw new LogicException('Unsupported search operator.'),
        };
    }

    /**
     * boolean filter を typed condition に compile する。
     */
    private function compileBooleanFilter(CustomColumnId $columnId, string $operator, SearchCustomRowFilterInputDto $filter, string $field): CustomRowSearchCondition
    {
        $this->assertRawValueIsMissing($filter, $field);

        return match ($operator) {
            'is_true' => new BooleanIsTrueCondition($columnId),
            'is_false' => new BooleanIsFalseCondition($columnId),
            default => throw new LogicException('Unsupported search operator.'),
        };
    }

    /**
     * date filter を typed condition に compile する。
     */
    private function compileDateFilter(CustomColumnId $columnId, string $operator, SearchCustomRowFilterInputDto $filter, string $field): CustomRowSearchCondition
    {
        $this->assertRawValueIsProvided($filter, $field);

        if ($operator === 'between') {
            $range = $this->rawDateRange($filter, $field);

            return new DateBetweenCondition($columnId, $this->typedValue($field, static fn () => new DateRangeSearchValue($range['from'], $range['to'])));
        }

        $value = $this->typedValue($field, fn () => new DateSearchValue($this->rawString($filter, $field)));

        return match ($operator) {
            'equals' => new DateEqualsCondition($columnId, $value),
            'before' => new DateBeforeCondition($columnId, $value),
            'after' => new DateAfterCondition($columnId, $value),
            default => throw new LogicException('Unsupported search operator.'),
        };
    }

    /**
     * select filter を typed condition に compile する。
     *
     * @param  Closure(CustomColumnOptionUuid): ?CustomColumnOptionId  $optionLookup
     */
    private function compileSelectFilter(CustomColumnId $columnId, string $operator, SearchCustomRowFilterInputDto $filter, string $field, Closure $optionLookup): CustomRowSearchCondition
    {
        $this->assertRawValueIsProvided($filter, $field);

        if ($operator === 'equals') {
            $optionUuid = $this->typedValue($field, fn () => new SelectOptionUuidSearchValue(new CustomColumnOptionUuid($this->rawString($filter, $field))));

            return new SelectEqualsCondition($columnId, $optionUuid, $this->resolveOptionId($optionLookup, $optionUuid->optionUuid, $field));
        }

        if ($operator !== 'in') {
            throw new LogicException('Unsupported search operator.');
        }

        $optionUuids = $this->typedValue($field, fn () => new SelectOptionUuidListSearchValue(array_map(
            static fn (string $optionUuid): CustomColumnOptionUuid => new CustomColumnOptionUuid($optionUuid),
            $this->rawStringList($filter, $field),
        )));

        return new SelectInCondition($columnId, $optionUuids, array_map(
            fn (CustomColumnOptionUuid $optionUuid): CustomColumnOptionId => $this->resolveOptionId($optionLookup, $optionUuid, $field),
            $optionUuids->optionUuids,
        ));
    }

    /**
     * typed value VO factory の例外を Domain validation 例外に変換する。
     *
     * @template TValue of object
     *
     * @param  callable(): TValue  $factory
     * @return TValue
     */
    private function typedValue(string $field, callable $factory): object
    {
        try {
            return $factory();
        } catch (InvalidArgumentException) {
            throw CustomTableValidationException::searchValueInvalid($field);
        }
    }

    /**
     * raw value を string として取り出す。
     */
    private function rawString(SearchCustomRowFilterInputDto $filter, string $field): string
    {
        $value = $filter->value->raw();

        if (! is_string($value)) {
            throw CustomTableValidationException::searchValueInvalid($field);
        }

        return $value;
    }

    /**
     * raw value を number として取り出す。
     */
    private function rawNumber(SearchCustomRowFilterInputDto $filter, string $field): float
    {
        $value = $filter->value->raw();

        if (! is_int($value) && ! is_float($value) && ! (is_string($value) && is_numeric($value))) {
            throw CustomTableValidationException::searchValueInvalid($field);
        }

        return (float) $value;
    }

    /**
     * raw value を number range として取り出す。
     *
     * @return array{from:float,to:float}
     */
    private function rawNumberRange(SearchCustomRowFilterInputDto $filter, string $field): array
    {
        $value = $filter->value->raw();

        if (! is_array($value) || ! $this->isRawNumber($value['from'] ?? null) || ! $this->isRawNumber($value['to'] ?? null)) {
            throw CustomTableValidationException::searchValueInvalid($field);
        }

        return [
            'from' => (float) $value['from'],
            'to' => (float) $value['to'],
        ];
    }

    /**
     * raw value を date range として取り出す。
     *
     * @return array{from:string,to:string}
     */
    private function rawDateRange(SearchCustomRowFilterInputDto $filter, string $field): array
    {
        $value = $filter->value->raw();

        if (! is_array($value) || ! is_string($value['from'] ?? null) || ! is_string($value['to'] ?? null)) {
            throw CustomTableValidationException::searchValueInvalid($field);
        }

        return [
            'from' => $value['from'],
            'to' => $value['to'],
        ];
    }

    /**
     * raw value を string list として取り出す。
     *
     * @return list<string>
     */
    private function rawStringList(SearchCustomRowFilterInputDto $filter, string $field): array
    {
        $value = $filter->value->raw();

        if (! is_array($value) || ! array_is_list($value) || $value === []) {
            throw CustomTableValidationException::searchValueInvalid($field);
        }

        foreach ($value as $item) {
            if (! is_string($item)) {
                throw CustomTableValidationException::searchValueInvalid($field);
            }
        }

        return $value;
    }

    /**
     * raw value が number として扱えるかを判定する。
     */
    private function isRawNumber(string|int|float|bool|null $value): bool
    {
        return is_int($value) || is_float($value) || (is_string($value) && is_numeric($value));
    }

    /**
     * optionLookup callback で option uuid を内部 id に解決する。
     *
     * @param  Closure(CustomColumnOptionUuid): ?CustomColumnOptionId  $optionLookup
     */
    private function resolveOptionId(Closure $optionLookup, CustomColumnOptionUuid $optionUuid, string $field): CustomColumnOptionId
    {
        $optionId = $optionLookup($optionUuid);

        if (! $optionId instanceof CustomColumnOptionId) {
            throw CustomTableValidationException::invalidSearchOption($field);
        }

        return $optionId;
    }
}
