<?php

namespace Tests\Unit\Application\CustomTables;

use App\Application\CustomTables\Dto\SearchCustomRowFilterInputDto;
use App\Application\CustomTables\Service\CustomRowSearchFilterCompiler;
use App\Domain\CustomTables\Exception\CustomTableValidationException;
use App\Domain\CustomTables\ValueObject\ColumnTypeCode;
use App\Domain\CustomTables\ValueObject\CustomColumnId;
use App\Domain\CustomTables\ValueObject\CustomColumnOptionId;
use App\Domain\CustomTables\ValueObject\CustomColumnOptionUuid;
use App\Domain\CustomTables\ValueObject\SearchCondition\BooleanIsFalseCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\BooleanIsTrueCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\DateBetweenCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\IsEmptyCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\IsNotEmptyCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\NumberBetweenCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\SelectEqualsCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\SelectInCondition;
use App\Domain\CustomTables\ValueObject\SearchCondition\TextContainsCondition;
use App\Domain\CustomTables\ValueObject\SearchValues\DateRangeSearchValue;
use App\Domain\CustomTables\ValueObject\SearchValues\NumberRangeSearchValue;
use Closure;
use PHPUnit\Framework\TestCase;

final class CustomRowSearchFilterCompilerTest extends TestCase
{
    /**
     * 任意 option uuid を 1 に解決する optionLookup を返す。
     */
    private function alwaysFoundOptionLookup(): Closure
    {
        return static fn (CustomColumnOptionUuid $uuid): CustomColumnOptionId => new CustomColumnOptionId(1);
    }

    /**
     * 全 option uuid を not-found として返す optionLookup を返す。
     */
    private function alwaysMissingOptionLookup(): Closure
    {
        return static fn (CustomColumnOptionUuid $uuid): ?CustomColumnOptionId => null;
    }

    /**
     * column type に対応しない operator を Domain validation 例外に変換する仕様を確認する。
     * Application 層が Domain の SearchOperatorCompatibility を利用して
     * 早期 reject する regression を検知する。
     */
    public function test_compile_rejects_operator_that_does_not_match_column_type(): void
    {
        $compiler = new CustomRowSearchFilterCompiler;
        $filter = SearchCustomRowFilterInputDto::fromValidated([
            'column_uuid' => '00000000-0000-0000-0000-000000000001',
            'operator' => 'between',
            'value' => ['from' => 'a', 'to' => 'z'],
        ]);

        try {
            $compiler->compile(new ColumnTypeCode('text'), new CustomColumnId(1), $filter, 0, $this->alwaysFoundOptionLookup());
            $this->fail('Expected CustomTableValidationException was not thrown.');
        } catch (CustomTableValidationException $e) {
            $this->assertSame('filters.0.operator', $e->field);
        }
    }

    /**
     * is_empty / is_not_empty を column type 非依存に解釈する仕様を確認する。
     */
    public function test_compile_returns_is_empty_or_is_not_empty_conditions(): void
    {
        $compiler = new CustomRowSearchFilterCompiler;
        $columnId = new CustomColumnId(42);
        $columnType = new ColumnTypeCode('text');

        $empty = $compiler->compile(
            $columnType,
            $columnId,
            SearchCustomRowFilterInputDto::fromValidated([
                'column_uuid' => '00000000-0000-0000-0000-000000000001',
                'operator' => 'is_empty',
            ]),
            0,
            $this->alwaysFoundOptionLookup(),
        );

        $notEmpty = $compiler->compile(
            $columnType,
            $columnId,
            SearchCustomRowFilterInputDto::fromValidated([
                'column_uuid' => '00000000-0000-0000-0000-000000000001',
                'operator' => 'is_not_empty',
            ]),
            0,
            $this->alwaysFoundOptionLookup(),
        );

        $this->assertInstanceOf(IsEmptyCondition::class, $empty);
        $this->assertInstanceOf(IsNotEmptyCondition::class, $notEmpty);
    }

    /**
     * is_empty に value が指定された場合は searchValueNotAllowed 例外を投げる仕様を確認する。
     */
    public function test_compile_rejects_value_for_is_empty_operator(): void
    {
        $compiler = new CustomRowSearchFilterCompiler;
        $filter = SearchCustomRowFilterInputDto::fromValidated([
            'column_uuid' => '00000000-0000-0000-0000-000000000001',
            'operator' => 'is_empty',
            'value' => 'forbidden',
        ]);

        try {
            $compiler->compile(new ColumnTypeCode('text'), new CustomColumnId(1), $filter, 0, $this->alwaysFoundOptionLookup());
            $this->fail('Expected CustomTableValidationException was not thrown.');
        } catch (CustomTableValidationException $e) {
            $this->assertSame('filters.0.value', $e->field);
        }
    }

    /**
     * text contains を TextContainsCondition に compile する仕様を確認する。
     */
    public function test_compile_text_contains_condition(): void
    {
        $compiler = new CustomRowSearchFilterCompiler;
        $filter = SearchCustomRowFilterInputDto::fromValidated([
            'column_uuid' => '00000000-0000-0000-0000-000000000001',
            'operator' => 'contains',
            'value' => 'foo',
        ]);

        $condition = $compiler->compile(new ColumnTypeCode('text'), new CustomColumnId(7), $filter, 0, $this->alwaysFoundOptionLookup());

        $this->assertInstanceOf(TextContainsCondition::class, $condition);
        $this->assertSame(7, $condition->columnId->getValue());
        $this->assertSame('foo', $condition->value->value);
    }

    /**
     * number between を NumberBetweenCondition に compile し、raw を NumberRangeSearchValue へ narrow する仕様を確認する。
     */
    public function test_compile_number_between_condition(): void
    {
        $compiler = new CustomRowSearchFilterCompiler;
        $filter = SearchCustomRowFilterInputDto::fromValidated([
            'column_uuid' => '00000000-0000-0000-0000-000000000001',
            'operator' => 'between',
            'value' => ['from' => '10', 'to' => 20],
        ]);

        $condition = $compiler->compile(new ColumnTypeCode('number'), new CustomColumnId(3), $filter, 0, $this->alwaysFoundOptionLookup());

        $this->assertInstanceOf(NumberBetweenCondition::class, $condition);
        $this->assertInstanceOf(NumberRangeSearchValue::class, $condition->value);
        $this->assertSame(10.0, $condition->value->from);
        $this->assertSame(20.0, $condition->value->to);
    }

    /**
     * boolean is_true / is_false を column type で許可する仕様を確認する。
     */
    public function test_compile_boolean_is_true_and_is_false_conditions(): void
    {
        $compiler = new CustomRowSearchFilterCompiler;
        $columnId = new CustomColumnId(11);
        $columnType = new ColumnTypeCode('boolean');

        $isTrue = $compiler->compile(
            $columnType,
            $columnId,
            SearchCustomRowFilterInputDto::fromValidated([
                'column_uuid' => '00000000-0000-0000-0000-000000000001',
                'operator' => 'is_true',
            ]),
            0,
            $this->alwaysFoundOptionLookup(),
        );

        $isFalse = $compiler->compile(
            $columnType,
            $columnId,
            SearchCustomRowFilterInputDto::fromValidated([
                'column_uuid' => '00000000-0000-0000-0000-000000000001',
                'operator' => 'is_false',
            ]),
            0,
            $this->alwaysFoundOptionLookup(),
        );

        $this->assertInstanceOf(BooleanIsTrueCondition::class, $isTrue);
        $this->assertInstanceOf(BooleanIsFalseCondition::class, $isFalse);
    }

    /**
     * date between を DateBetweenCondition + DateRangeSearchValue に compile する仕様を確認する。
     */
    public function test_compile_date_between_condition(): void
    {
        $compiler = new CustomRowSearchFilterCompiler;
        $filter = SearchCustomRowFilterInputDto::fromValidated([
            'column_uuid' => '00000000-0000-0000-0000-000000000001',
            'operator' => 'between',
            'value' => ['from' => '2026-05-01', 'to' => '2026-05-31'],
        ]);

        $condition = $compiler->compile(new ColumnTypeCode('date'), new CustomColumnId(5), $filter, 0, $this->alwaysFoundOptionLookup());

        $this->assertInstanceOf(DateBetweenCondition::class, $condition);
        $this->assertInstanceOf(DateRangeSearchValue::class, $condition->value);
        $this->assertSame('2026-05-01', $condition->value->from);
        $this->assertSame('2026-05-31', $condition->value->to);
    }

    /**
     * date filter で逆転 range は searchValueInvalid 例外に変換される仕様を確認する。
     */
    public function test_compile_rejects_reversed_date_range(): void
    {
        $compiler = new CustomRowSearchFilterCompiler;
        $filter = SearchCustomRowFilterInputDto::fromValidated([
            'column_uuid' => '00000000-0000-0000-0000-000000000001',
            'operator' => 'between',
            'value' => ['from' => '2026-06-01', 'to' => '2026-05-31'],
        ]);

        try {
            $compiler->compile(new ColumnTypeCode('date'), new CustomColumnId(5), $filter, 0, $this->alwaysFoundOptionLookup());
            $this->fail('Expected CustomTableValidationException was not thrown.');
        } catch (CustomTableValidationException $e) {
            $this->assertSame('filters.0.value', $e->field);
        }
    }

    /**
     * select equals を SelectEqualsCondition に compile し、optionLookup を呼び出す仕様を確認する。
     */
    public function test_compile_select_equals_invokes_option_lookup(): void
    {
        $compiler = new CustomRowSearchFilterCompiler;
        $observed = null;
        $optionLookup = static function (CustomColumnOptionUuid $uuid) use (&$observed): CustomColumnOptionId {
            $observed = $uuid->getValue();

            return new CustomColumnOptionId(99);
        };

        $filter = SearchCustomRowFilterInputDto::fromValidated([
            'column_uuid' => '00000000-0000-0000-0000-000000000001',
            'operator' => 'equals',
            'value' => '00000000-0000-0000-0000-0000000000aa',
        ]);

        $condition = $compiler->compile(new ColumnTypeCode('select'), new CustomColumnId(1), $filter, 0, $optionLookup);

        $this->assertInstanceOf(SelectEqualsCondition::class, $condition);
        $this->assertSame('00000000-0000-0000-0000-0000000000aa', $observed);
        $this->assertSame(99, $condition->optionId->getValue());
    }

    /**
     * select equals で optionLookup が null を返す場合は invalidSearchOption 例外に変換される仕様を確認する。
     */
    public function test_compile_rejects_select_equals_when_option_not_found(): void
    {
        $compiler = new CustomRowSearchFilterCompiler;
        $filter = SearchCustomRowFilterInputDto::fromValidated([
            'column_uuid' => '00000000-0000-0000-0000-000000000001',
            'operator' => 'equals',
            'value' => '00000000-0000-0000-0000-0000000000aa',
        ]);

        try {
            $compiler->compile(new ColumnTypeCode('select'), new CustomColumnId(1), $filter, 0, $this->alwaysMissingOptionLookup());
            $this->fail('Expected CustomTableValidationException was not thrown.');
        } catch (CustomTableValidationException $e) {
            $this->assertSame('filters.0.value', $e->field);
        }
    }

    /**
     * select in を SelectInCondition に compile し、各 option uuid を optionLookup で解決する仕様を確認する。
     */
    public function test_compile_select_in_resolves_each_option(): void
    {
        $compiler = new CustomRowSearchFilterCompiler;
        $callCount = 0;
        $optionLookup = static function (CustomColumnOptionUuid $uuid) use (&$callCount): CustomColumnOptionId {
            $callCount++;

            return new CustomColumnOptionId($callCount);
        };

        $filter = SearchCustomRowFilterInputDto::fromValidated([
            'column_uuid' => '00000000-0000-0000-0000-000000000001',
            'operator' => 'in',
            'value' => [
                '00000000-0000-0000-0000-0000000000aa',
                '00000000-0000-0000-0000-0000000000bb',
            ],
        ]);

        $condition = $compiler->compile(new ColumnTypeCode('select'), new CustomColumnId(1), $filter, 0, $optionLookup);

        $this->assertInstanceOf(SelectInCondition::class, $condition);
        $this->assertSame(2, $callCount);
        $this->assertSame([1, 2], array_map(static fn (CustomColumnOptionId $id): int => $id->getValue(), $condition->optionIds));
    }

    /**
     * required value が空の場合 searchValueRequired 例外を投げる仕様を確認する。
     */
    public function test_compile_rejects_missing_required_value(): void
    {
        $compiler = new CustomRowSearchFilterCompiler;
        $filter = SearchCustomRowFilterInputDto::fromValidated([
            'column_uuid' => '00000000-0000-0000-0000-000000000001',
            'operator' => 'contains',
        ]);

        try {
            $compiler->compile(new ColumnTypeCode('text'), new CustomColumnId(1), $filter, 0, $this->alwaysFoundOptionLookup());
            $this->fail('Expected CustomTableValidationException was not thrown.');
        } catch (CustomTableValidationException $e) {
            $this->assertSame('filters.0.value', $e->field);
        }
    }
}
