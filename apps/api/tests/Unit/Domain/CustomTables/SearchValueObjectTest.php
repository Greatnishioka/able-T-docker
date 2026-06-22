<?php

namespace Tests\Unit\Domain\CustomTables;

use App\Domain\CustomTables\ValueObject\CustomColumnOptionUuid;
use App\Domain\CustomTables\ValueObject\SearchFilterRawValue;
use App\Domain\CustomTables\ValueObject\SearchValues\DateRangeSearchValue;
use App\Domain\CustomTables\ValueObject\SearchValues\NumberRangeSearchValue;
use App\Domain\CustomTables\ValueObject\SearchValues\NumberSearchValue;
use App\Domain\CustomTables\ValueObject\SearchValues\SelectOptionUuidListSearchValue;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class SearchValueObjectTest extends TestCase
{
    /**
     * SearchFilterRawValue が column 定義確認前の value 指定有無だけを保持する仕様をテストする。
     * value 不要 operator に value が指定された場合の regression を検知する。
     */
    public function test_raw_value_tracks_missing_and_rejects_unexpected_value(): void
    {
        $this->assertFalse(SearchFilterRawValue::missing()->isProvided());
        $this->assertTrue(SearchFilterRawValue::provided('foo')->isProvided());

        $this->expectException(InvalidArgumentException::class);

        SearchFilterRawValue::provided('foo')->assertMissing('filters.0.value');
    }

    /**
     * NumberSearchValue と NumberRangeSearchValue が narrow 済み数値を保持する仕様をテストする。
     * between の from <= to 境界の regression を検知する。
     */
    public function test_number_search_values_validate_and_narrow_raw_values(): void
    {
        $this->assertSame(10.5, (new NumberSearchValue(10.5))->value);

        $range = new NumberRangeSearchValue(1.0, 2.0);

        $this->assertSame(1.0, $range->from);
        $this->assertSame(2.0, $range->to);

        $this->expectException(InvalidArgumentException::class);

        new NumberRangeSearchValue(3.0, 2.0);
    }

    /**
     * DateRangeSearchValue が日付形式と実在日、from <= to を検証する仕様をテストする。
     * 不正日付や逆転範囲を query builder に渡さない regression を検知する。
     */
    public function test_date_range_search_value_validates_date_range(): void
    {
        $range = new DateRangeSearchValue('2026-05-01', '2026-05-31');

        $this->assertSame('2026-05-01', $range->from);
        $this->assertSame('2026-05-31', $range->to);

        $this->expectException(InvalidArgumentException::class);

        new DateRangeSearchValue('2026-06-01', '2026-05-31');
    }

    /**
     * SelectOptionUuidListSearchValue が空配列と不正 UUID を拒否する仕様をテストする。
     * select in の raw list を UUID VO list に narrow する regression を検知する。
     */
    public function test_select_option_uuid_list_search_value_validates_uuid_list(): void
    {
        $value = new SelectOptionUuidListSearchValue([new CustomColumnOptionUuid('00000000-0000-0000-0000-000000000000')]);

        $this->assertSame('00000000-0000-0000-0000-000000000000', $value->optionUuids[0]->getValue());

        $this->expectException(InvalidArgumentException::class);

        new SelectOptionUuidListSearchValue([]);
    }
}
