<?php

namespace Tests\Unit\Domain\CustomTables\Exception;

use App\Domain\CustomTables\Exception\CustomColumnNotFoundException;
use App\Domain\CustomTables\Exception\CustomRowNotFoundException;
use App\Domain\CustomTables\Exception\CustomTableNotFoundException;
use App\Domain\CustomTables\ValueObject\CustomColumnUuid;
use App\Domain\CustomTables\ValueObject\CustomRowUuid;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;
use PHPUnit\Framework\TestCase;

final class CustomTableNotFoundExceptionTest extends TestCase
{
    /**
     * CustomTableNotFoundException が table uuid を message に含める仕様を確認する。
     */
    public function test_for_uuid_factory_includes_table_uuid_in_message(): void
    {
        $exception = CustomTableNotFoundException::forUuid(new CustomTableUuid('00000000-0000-0000-0000-000000000001'));

        $this->assertStringContainsString('00000000-0000-0000-0000-000000000001', $exception->getMessage());
    }

    /**
     * CustomColumnNotFoundException が column uuid を message に含める仕様を確認する。
     */
    public function test_column_for_uuid_factory_includes_column_uuid_in_message(): void
    {
        $exception = CustomColumnNotFoundException::forUuid(new CustomColumnUuid('00000000-0000-0000-0000-000000000002'));

        $this->assertStringContainsString('00000000-0000-0000-0000-000000000002', $exception->getMessage());
    }

    /**
     * CustomRowNotFoundException が row uuid を message に含める仕様を確認する。
     */
    public function test_row_for_uuid_factory_includes_row_uuid_in_message(): void
    {
        $exception = CustomRowNotFoundException::forUuid(new CustomRowUuid('00000000-0000-0000-0000-000000000003'));

        $this->assertStringContainsString('00000000-0000-0000-0000-000000000003', $exception->getMessage());
    }
}
