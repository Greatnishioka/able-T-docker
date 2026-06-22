<?php

namespace Tests\Unit\Application\CustomTables;

use App\Application\CustomTables\Dto\CustomColumnConstraintInputDto;
use App\Application\CustomTables\Service\CustomColumnConstraintValidator;
use App\Domain\CustomTables\Exception\CustomTableValidationException;
use App\Domain\CustomTables\ValueObject\Cell\DateCellValue;
use App\Domain\CustomTables\ValueObject\Cell\NumberCellValue;
use App\Domain\CustomTables\ValueObject\Cell\TextCellValue;
use App\Domain\CustomTables\ValueObject\ColumnTypeCode;
use PHPUnit\Framework\TestCase;

final class CustomColumnConstraintValidatorTest extends TestCase
{
    /**
     * 何をテストしているか: column type ごとに許可された constraint definition が validation を通過することを確認する。
     * どの仕様をテストしているか: number/text/date/select の constraint type と parameters の正常系を固定し、master type 追加時の互換性 regression を検知する。
     */
    public function test_validate_definitions_accepts_supported_constraints(): void
    {
        $validator = new CustomColumnConstraintValidator;

        $validator->validateDefinitions(new ColumnTypeCode('number'), [
            new CustomColumnConstraintInputDto('min', ['value' => 1]),
            new CustomColumnConstraintInputDto('max', ['value' => '10']),
            new CustomColumnConstraintInputDto('integer', null),
        ]);
        $validator->validateDefinitions(new ColumnTypeCode('text'), [
            new CustomColumnConstraintInputDto('min_length', ['value' => 1]),
            new CustomColumnConstraintInputDto('contains', ['text' => 'OK']),
            new CustomColumnConstraintInputDto('regex', ['pattern' => '/^OK/']),
        ]);
        $validator->validateDefinitions(new ColumnTypeCode('date'), [
            new CustomColumnConstraintInputDto('after', ['value' => '2026-01-01']),
            new CustomColumnConstraintInputDto('before', ['value' => '2026-12-31']),
        ]);
        $validator->validateDefinitions(new ColumnTypeCode('select'), [
            new CustomColumnConstraintInputDto('in_options', null),
        ]);

        $this->expectNotToPerformAssertions();
    }

    /**
     * 何をテストしているか: column type に対応しない constraint definition が拒否されることを確認する。
     * どの仕様をテストしているか: type と constraint の組み合わせ不変条件を Application service で保証する regression を検知する。
     */
    public function test_validate_definitions_rejects_unsupported_constraint_for_type(): void
    {
        try {
            (new CustomColumnConstraintValidator)->validateDefinitions(new ColumnTypeCode('text'), [
                new CustomColumnConstraintInputDto('min', ['value' => 1]),
            ]);
            $this->fail('Expected CustomTableValidationException was not thrown.');
        } catch (CustomTableValidationException $e) {
            $this->assertSame('constraints.0.code', $e->field);
        }
    }

    /**
     * 何をテストしているか: constraint parameters が constraint type の要求形式に合わない場合に拒否されることを確認する。
     * どの仕様をテストしているか: invalid regex などの parameters 異常系を field path 付き validation error に変換する regression を検知する。
     */
    public function test_validate_definitions_rejects_invalid_parameters(): void
    {
        try {
            (new CustomColumnConstraintValidator)->validateDefinitions(new ColumnTypeCode('text'), [
                new CustomColumnConstraintInputDto('regex', ['pattern' => '[invalid']),
            ]);
            $this->fail('Expected CustomTableValidationException was not thrown.');
        } catch (CustomTableValidationException $e) {
            $this->assertSame('constraints.0.parameters', $e->field);
        }
    }

    /**
     * 何をテストしているか: validateDefinitions の fieldPrefix が validation error の field path に反映されることを確認する。
     * どの仕様をテストしているか: nested DTO や将来の API で field path を差し替えても error location が失われない regression を検知する。
     */
    public function test_validate_definitions_uses_custom_field_prefix(): void
    {
        try {
            (new CustomColumnConstraintValidator)->validateDefinitions(
                new ColumnTypeCode('text'),
                [new CustomColumnConstraintInputDto('min', ['value' => 1])],
                'columns.2.constraints',
            );
            $this->fail('Expected CustomTableValidationException was not thrown.');
        } catch (CustomTableValidationException $e) {
            $this->assertSame('columns.2.constraints.0.code', $e->field);
        }
    }

    /**
     * 何をテストしているか: number/text/date の typed cell value が constraints を満たす場合に validation を通過することを確認する。
     * どの仕様をテストしているか: raw request value ではなく typed cell value に対して constraint validation を行う regression を検知する。
     */
    public function test_validate_cell_value_enforces_number_text_and_date_constraints(): void
    {
        $validator = new CustomColumnConstraintValidator;

        $validator->validateCellValue('00000000-0000-0000-0000-000000000001', new NumberCellValue(10), [
            new CustomColumnConstraintInputDto('min', ['value' => 10]),
            new CustomColumnConstraintInputDto('integer', null),
        ]);
        $validator->validateCellValue('00000000-0000-0000-0000-000000000001', new TextCellValue('OK-value'), [
            new CustomColumnConstraintInputDto('contains', ['text' => 'OK']),
            new CustomColumnConstraintInputDto('regex', ['pattern' => '/^OK-/']),
        ]);
        $validator->validateCellValue('00000000-0000-0000-0000-000000000001', new DateCellValue('2026-06-01'), [
            new CustomColumnConstraintInputDto('after', ['value' => '2026-01-01']),
            new CustomColumnConstraintInputDto('before', ['value' => '2026-12-31']),
        ]);

        $this->expectNotToPerformAssertions();
    }

    /**
     * 何をテストしているか: typed cell value が constraint に違反する場合に value field の validation exception が発生することを確認する。
     * どの仕様をテストしているか: constraint 違反時は対象 column uuid に紐づく cell value error として返す regression を検知する。
     */
    public function test_validate_cell_value_rejects_number_violations(): void
    {
        try {
            (new CustomColumnConstraintValidator)->validateCellValue('00000000-0000-0000-0000-000000000001', new NumberCellValue('10.5'), [
                new CustomColumnConstraintInputDto('integer', null),
            ]);
            $this->fail('Expected CustomTableValidationException was not thrown.');
        } catch (CustomTableValidationException $e) {
            $this->assertSame('values.00000000-0000-0000-0000-000000000001', $e->field);
        }
    }

    /**
     * 何をテストしているか: text constraint 違反が validation exception に変換されることを確認する。
     * どの仕様をテストしているか: contains / regex などの text 制約が保存前に評価される regression を検知する。
     */
    public function test_validate_cell_value_rejects_text_violations(): void
    {
        try {
            (new CustomColumnConstraintValidator)->validateCellValue('00000000-0000-0000-0000-000000000002', new TextCellValue('NG-value'), [
                new CustomColumnConstraintInputDto('contains', ['text' => 'OK']),
            ]);
            $this->fail('Expected CustomTableValidationException was not thrown.');
        } catch (CustomTableValidationException $e) {
            $this->assertSame('values.00000000-0000-0000-0000-000000000002', $e->field);
        }
    }

    /**
     * 何をテストしているか: date constraint 違反が validation exception に変換されることを確認する。
     * どの仕様をテストしているか: before / after の範囲外日付を保存前に拒否する regression を検知する。
     */
    public function test_validate_cell_value_rejects_date_violations(): void
    {
        try {
            (new CustomColumnConstraintValidator)->validateCellValue('00000000-0000-0000-0000-000000000003', new DateCellValue('2026-01-01'), [
                new CustomColumnConstraintInputDto('after', ['value' => '2026-01-01']),
            ]);
            $this->fail('Expected CustomTableValidationException was not thrown.');
        } catch (CustomTableValidationException $e) {
            $this->assertSame('values.00000000-0000-0000-0000-000000000003', $e->field);
        }
    }
}
